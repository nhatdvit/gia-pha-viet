<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Member;
use App\Models\User;
use App\Services\EventCalendarService;
use App\Services\EventService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::create(2026, 4, 1, 9, 0, 0));
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function solar(array $o = []): array
    {
        return array_merge(['type' => 'meeting', 'title' => 'Họp họ cuối năm', 'date_mode' => 'solar', 'date' => '2026-12-20', 'time' => '09:00', 'recurrence' => 'none'], $o);
    }

    private function make(array $o = []): Event
    {
        return Event::create(array_merge([
            'type' => 'meeting', 'title' => 'Họp', 'starts_at' => '2026-12-20 09:00:00', 'recurrence' => 'none',
        ], $o));
    }

    private function ymds($collection): array
    {
        return $collection->map(fn ($o) => $o['date']->format('Y-m-d').' '.$o['title'])->all();
    }

    // ---------------------------------------------------------------- Quyền

    public function test_guest_member_admin_permissions(): void
    {
        $e = $this->make();
        foreach (['/events', '/events/calendar', "/events/{$e->uuid}", '/events/create'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        $member = User::factory()->create();
        $this->actingAs($member);
        $this->get('/events')->assertOk();
        $this->get('/events/calendar')->assertOk();
        $this->get("/events/{$e->uuid}")->assertOk()->assertDontSee('Sửa');
        $this->get('/events/create')->assertForbidden();
        $this->get("/events/{$e->uuid}/edit")->assertForbidden();
        $this->post('/events', $this->solar())->assertForbidden();
        $this->put("/events/{$e->uuid}", $this->solar())->assertForbidden();
        $this->delete("/events/{$e->uuid}")->assertForbidden();
        $this->assertSame(1, Event::count());

        $this->actingAs($this->admin())->get('/events/create')->assertOk();
    }

    public function test_urls_use_uuid(): void
    {
        $e = $this->make();
        $this->actingAs(User::factory()->create())->get("/events/{$e->id}")->assertNotFound();
    }

    // ---------------------------------------------------------------- CRUD

    public function test_admin_creates_updates_and_deletes_solar_event_with_audit_log(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/events', $this->solar(['location' => 'Nhà thờ họ', 'end_time' => '11:30']))->assertSessionHasNoErrors();

        $e = Event::firstOrFail();
        $this->assertSame('2026-12-20 09:00', $e->starts_at->format('Y-m-d H:i'));
        $this->assertSame('11:30', $e->ends_at->format('H:i'));
        $this->assertFalse($e->is_lunar);
        $this->assertDatabaseHas('activity_logs', ['event' => 'event.created', 'user_id' => $admin->id]);

        $this->put("/events/{$e->uuid}", $this->solar(['title' => 'Họp họ (đổi)', 'date' => '2026-12-27']))->assertSessionHasNoErrors();
        $this->assertSame('Họp họ (đổi)', $e->fresh()->title);
        $this->assertDatabaseHas('activity_logs', ['event' => 'event.updated']);

        $this->delete("/events/{$e->uuid}")->assertRedirect('/events');
        $this->assertSoftDeleted('events', ['id' => $e->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'event.deleted']);
    }

    public function test_lunar_event_is_yearly_and_forces_no_registration(): void
    {
        $this->actingAs($this->admin())->post('/events', [
            'type' => 'ancestor_memorial', 'title' => 'Giỗ Tổ', 'date_mode' => 'lunar', 'lunar_day' => 10, 'lunar_month' => 3, 'time' => '08:00',
            'registration_required' => 1, 'capacity' => 10,
        ])->assertSessionHasNoErrors();

        $e = Event::firstOrFail();
        $this->assertTrue($e->is_lunar);
        $this->assertSame('yearly_lunar', $e->recurrence->value);
        $this->assertFalse($e->registration_required);
        $this->assertNull($e->capacity);
        $this->assertSame('2026-04-26', $e->starts_at->format('Y-m-d'));   // Giỗ Tổ Hùng Vương 2026
        $this->assertSame('10/3 âm lịch', $e->lunarLabel());
    }

    public function test_validation_errors(): void
    {
        $this->actingAs($this->admin());
        $this->post('/events', [])->assertSessionHasErrors(['title', 'type', 'date_mode']);
        $this->post('/events', $this->solar(['date' => null]))->assertSessionHasErrors('date');
        $this->post('/events', $this->solar(['date' => '20/12/2026']))->assertSessionHasErrors('date');
        $this->post('/events', $this->solar(['time' => '09:00', 'end_time' => '08:00']))->assertSessionHasErrors('end_time');
        $this->post('/events', $this->solar(['type' => 'party']))->assertSessionHasErrors('type');
        $this->post('/events', ['type' => 'meeting', 'title' => 'x', 'date_mode' => 'lunar'])->assertSessionHasErrors(['lunar_day', 'lunar_month']);
        $this->post('/events', ['type' => 'meeting', 'title' => 'x', 'date_mode' => 'lunar', 'lunar_day' => 31, 'lunar_month' => 13])->assertSessionHasErrors(['lunar_day', 'lunar_month']);
        $this->post('/events', $this->solar(['registration_required' => 1, 'registration_deadline' => '2027-01-01']))->assertSessionHasErrors('registration_deadline');
        $this->post('/events', $this->solar(['title' => str_repeat('a', 161)]))->assertSessionHasErrors('title');
        $this->post('/events', $this->solar(['related_member_uuid' => (string) Str::uuid()]))->assertSessionHasErrors('related_member_uuid');
        $this->assertSame(0, Event::count());
    }

    public function test_related_member_can_be_set_and_cleared(): void
    {
        $m = Member::factory()->create();
        $this->actingAs($this->admin());
        $this->post('/events', $this->solar(['related_member_uuid' => $m->uuid]));
        $e = Event::firstOrFail();
        $this->assertSame($m->id, $e->related_member_id);

        $this->put("/events/{$e->uuid}", $this->solar());                      // không gửi gì: giữ nguyên
        $this->assertSame($m->id, $e->fresh()->related_member_id);
        $this->put("/events/{$e->uuid}", $this->solar(['clear_related' => 1]));
        $this->assertNull($e->fresh()->related_member_id);
    }

    public function test_user_text_is_escaped(): void
    {
        $e = $this->make(['title' => '<script>alert(1)</script>', 'description' => '<img src=x onerror=alert(1)>', 'location' => '<b>x</b>']);
        $this->actingAs(User::factory()->create());
        foreach (['/events', '/events/calendar?month=2026-12', "/events/{$e->uuid}", '/'] as $url) {
            $this->get($url)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false);
        }
    }

    // ---------------------------------------------------------------- Lần diễn ra

    public function test_occurrences_of_one_time_yearly_solar_and_yearly_lunar_events(): void
    {
        $this->make(['title' => 'Một lần', 'starts_at' => '2026-05-10 08:00:00']);
        $this->make(['title' => 'Hằng năm DL', 'recurrence' => 'yearly_solar', 'starts_at' => '2024-05-01 08:00:00']);
        $this->make(['title' => 'Hằng năm ÂL', 'recurrence' => 'yearly_lunar', 'is_lunar' => true, 'lunar_day' => 10, 'lunar_month' => 3, 'starts_at' => '2026-04-26 08:00:00']);
        $this->make(['title' => 'Ngoài khoảng', 'starts_at' => '2026-09-10 08:00:00']);
        $svc = app(EventCalendarService::class);

        $list = $this->ymds($svc->occurrences(CarbonImmutable::create(2026, 4, 1), CarbonImmutable::create(2026, 5, 31)));
        $this->assertSame(['2026-04-26 Hằng năm ÂL', '2026-05-01 Hằng năm DL', '2026-05-10 Một lần'], $list);

        $next = $this->ymds($svc->occurrences(CarbonImmutable::create(2027, 4, 1), CarbonImmutable::create(2027, 5, 31)));
        $this->assertContains('2027-05-01 Hằng năm DL', $next);
        $this->assertNotContains('2027-05-10 Một lần', $next);
    }

    public function test_solar_yearly_event_never_appears_before_its_first_year_and_handles_feb_29(): void
    {
        $this->make(['title' => 'Nhuận', 'recurrence' => 'yearly_solar', 'starts_at' => '2028-02-29 08:00:00']);
        $svc = app(EventCalendarService::class);

        $this->assertSame([], $svc->occurrences(CarbonImmutable::create(2026, 2, 1), CarbonImmutable::create(2027, 3, 1))->all());
        $this->assertSame(['2029-02-28 Nhuận'], $this->ymds($svc->occurrences(CarbonImmutable::create(2029, 2, 1), CarbonImmutable::create(2029, 3, 1))));
        $this->assertSame(['2032-02-29 Nhuận'], $this->ymds($svc->occurrences(CarbonImmutable::create(2032, 2, 1), CarbonImmutable::create(2032, 3, 1))));
    }

    // ---------------------------------------------------------------- Giỗ tự sinh

    public function test_memorial_is_generated_from_lunar_death_date_but_not_in_the_death_year(): void
    {
        $this->travelTo(CarbonImmutable::create(2027, 9, 1));
        Member::factory()->deceased(2025)->create(['full_name' => 'Cụ Giỗ', 'death_lunar_day' => 15, 'death_lunar_month' => 8, 'death_date' => '2025-09-20', 'death_precision' => 'day']);
        $svc = app(EventCalendarService::class);

        $this->assertSame(['2027-09-15 Giỗ Cụ Giỗ'], $this->ymds($svc->occurrences(CarbonImmutable::create(2027, 9, 1), CarbonImmutable::create(2027, 9, 30))));
        // Ngày mất 20/9/2025 (âm 29/8): giỗ đầu tiên là năm sau, không phải 2025
        $this->assertSame([], $svc->occurrences(CarbonImmutable::create(2025, 9, 1), CarbonImmutable::create(2025, 9, 30))->all());
    }

    public function test_memorial_is_derived_from_full_solar_death_date_when_lunar_is_missing(): void
    {
        // 10/02/2024 = mùng 1 Tết Giáp Thìn → giỗ là 1/1 âm lịch: 17/02/2026 sau đó 06/02/2027
        $m = Member::factory()->create(['full_name' => 'Cụ Mùng Một', 'status' => 'deceased', 'death_date' => '2024-02-10', 'death_precision' => 'day']);
        $svc = app(EventCalendarService::class);

        $this->assertSame([1, 1, false], $svc->memorialLunar($m));
        $this->assertSame('2027-02-06', $svc->nextMemorial($m->fresh())->format('Y-m-d'));  // sau ngày hôm nay (1/4/2026)
    }

    public function test_no_memorial_without_lunar_info_or_for_living_members(): void
    {
        Member::factory()->create(['status' => 'living', 'death_lunar_day' => 1, 'death_lunar_month' => 1]);
        Member::factory()->create(['full_name' => 'Chỉ có năm', 'status' => 'deceased', 'death_date' => '1990-01-01', 'death_precision' => 'year']);
        $svc = app(EventCalendarService::class);

        $this->assertSame([], $svc->occurrences(CarbonImmutable::create(2026, 1, 1), CarbonImmutable::create(2027, 12, 31))->all());
    }

    public function test_memorial_on_day_30_of_a_short_month_moves_to_the_last_day(): void
    {
        // Tháng 2 âm lịch 2025 chỉ có 29 ngày
        $this->travelTo(CarbonImmutable::create(2025, 3, 1));
        Member::factory()->deceased(2000)->create(['full_name' => 'Cụ Ba Mươi', 'death_lunar_day' => 30, 'death_lunar_month' => 2, 'death_date' => null, 'death_precision' => 'unknown']);

        $list = $this->ymds(app(EventCalendarService::class)->occurrences(CarbonImmutable::create(2025, 3, 1), CarbonImmutable::create(2025, 3, 31)));
        $this->assertSame(['2025-03-28 Giỗ Cụ Ba Mươi'], $list);
    }

    public function test_memorial_in_leap_month_follows_leap_rule(): void
    {
        // Mất tháng 4 nhuận: 2020 có nhuận 4 (23/5/2020 là mùng 1) → giỗ mùng 10 nhuận = 1/6/2020; 2021 làm ở tháng 4 thường
        Member::factory()->deceased(2000)->create(['full_name' => 'Cụ Nhuận', 'death_lunar_day' => 10, 'death_lunar_month' => 4, 'death_lunar_leap' => true, 'death_date' => null, 'death_precision' => 'unknown']);
        $svc = app(EventCalendarService::class);

        $y2020 = $this->ymds($svc->occurrences(CarbonImmutable::create(2020, 5, 1), CarbonImmutable::create(2020, 6, 30)));
        $this->assertSame(['2020-06-01 Giỗ Cụ Nhuận'], $y2020);
        $y2021 = $svc->occurrences(CarbonImmutable::create(2021, 4, 1), CarbonImmutable::create(2021, 6, 30));
        $this->assertCount(1, $y2021);
        $this->assertSame('2021-05-21', $y2021[0]['date']->format('Y-m-d'));
    }

    public function test_dedicated_memorial_event_replaces_the_auto_generated_one(): void
    {
        $m = Member::factory()->deceased(2000)->create(['full_name' => 'Cụ Có Sự Kiện', 'death_lunar_day' => 10, 'death_lunar_month' => 3, 'death_date' => null, 'death_precision' => 'unknown']);
        $this->make(['title' => 'Giỗ cụ (tổ chức riêng)', 'type' => 'member_memorial', 'related_member_id' => $m->id, 'recurrence' => 'yearly_lunar', 'is_lunar' => true, 'lunar_day' => 10, 'lunar_month' => 3, 'starts_at' => '2026-04-26 07:00:00']);

        $list = $this->ymds(app(EventCalendarService::class)->occurrences(CarbonImmutable::create(2026, 4, 1), CarbonImmutable::create(2026, 4, 30)));
        $this->assertSame(['2026-04-26 Giỗ cụ (tổ chức riêng)'], $list);
    }

    public function test_deleted_members_and_events_do_not_appear(): void
    {
        $m = Member::factory()->deceased(2000)->create(['death_lunar_day' => 10, 'death_lunar_month' => 3, 'death_date' => null, 'death_precision' => 'unknown']);
        $e = $this->make(['starts_at' => '2026-04-10 08:00:00']);
        $m->delete();
        $e->delete();

        $this->assertSame([], app(EventCalendarService::class)->occurrences(CarbonImmutable::create(2026, 4, 1), CarbonImmutable::create(2026, 4, 30))->all());
    }

    public function test_member_profile_shows_next_memorial_date(): void
    {
        $m = Member::factory()->deceased(2000)->create(['death_lunar_day' => 10, 'death_lunar_month' => 3, 'death_date' => null, 'death_precision' => 'unknown']);
        $this->actingAs(User::factory()->create())->get("/members/{$m->uuid}")->assertOk()->assertSee('Giỗ tới')->assertSee('26/04/2026');
    }

    // ---------------------------------------------------------------- Trang

    public function test_list_page_groups_by_month_and_shows_memorials(): void
    {
        $this->make(['title' => 'Họp tháng 5', 'starts_at' => '2026-05-10 08:00:00']);
        Member::factory()->deceased(2000)->create(['full_name' => 'Cụ Giỗ Tổ', 'death_lunar_day' => 10, 'death_lunar_month' => 3, 'death_date' => null, 'death_precision' => 'unknown']);

        $this->actingAs(User::factory()->create())->get('/events')->assertOk()
            ->assertSee('Tháng 4 2026')->assertSee('Tháng 5 2026')->assertSee('Giỗ Cụ Giỗ Tổ')->assertSee('Họp tháng 5')->assertSee('10/3 âm lịch');
    }

    public function test_calendar_page_renders_grid_and_agenda_for_a_month(): void
    {
        $this->make(['title' => 'Họp tháng 5', 'starts_at' => '2026-05-10 08:00:00']);
        $res = $this->actingAs(User::factory()->create())->get('/events/calendar?month=2026-05')->assertOk();

        $res->assertSee('Tháng 5/2026')->assertSee('Họp tháng 5')->assertSee('nh-cal', false)->assertSee('d-md-none', false);
        $res->assertSee('month=2026-04', false)->assertSee('month=2026-06', false);
        $this->get('/events/calendar')->assertOk()->assertSee('Tháng 4/2026');
        $this->get('/events/calendar?month=abc')->assertSessionHasErrors('month');
        $this->get('/events/calendar?month=1500-01')->assertNotFound();
    }

    public function test_calendar_shows_lunar_day_one_marker(): void
    {
        // Mùng 1 Tết Bính Ngọ = 17/02/2026
        $this->actingAs(User::factory()->create())->get('/events/calendar?month=2026-02')->assertSee('1/1', false);
    }

    // ---------------------------------------------------------------- Đăng ký

    private function reg(array $o = []): Event
    {
        return $this->make(array_merge(['registration_required' => true, 'starts_at' => '2026-06-20 09:00:00', 'capacity' => 5, 'registration_deadline' => '2026-06-15 23:59:59'], $o));
    }

    public function test_member_can_register_update_and_cancel(): void
    {
        $e = $this->reg();
        $u = User::factory()->create();
        $this->actingAs($u);

        $this->post("/events/{$e->uuid}/register", ['status' => 'going', 'guests_count' => 2, 'note' => 'Đi 3 người'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('event_participants', ['event_id' => $e->id, 'user_id' => $u->id, 'status' => 'going', 'guests_count' => 2]);
        $this->get("/events/{$e->uuid}")->assertSee('Đã giữ 3/5 chỗ')->assertSee('Sẽ tham gia');

        $this->post("/events/{$e->uuid}/register", ['status' => 'declined', 'guests_count' => 2])->assertSessionHasNoErrors();
        $this->assertSame(1, EventParticipant::count());
        $this->assertDatabaseHas('event_participants', ['status' => 'declined', 'guests_count' => 0]);

        $this->delete("/events/{$e->uuid}/register")->assertSessionHasNoErrors();
        $this->assertSame(0, EventParticipant::count());
    }

    public function test_capacity_counts_guests_and_is_enforced(): void
    {
        $e = $this->reg(['capacity' => 4]);
        [$a, $b, $c] = User::factory()->count(3)->create();

        $this->actingAs($a)->post("/events/{$e->uuid}/register", ['status' => 'going', 'guests_count' => 2])->assertSessionHasNoErrors(); // 3 chỗ
        $this->actingAs($b)->post("/events/{$e->uuid}/register", ['status' => 'going', 'guests_count' => 1])->assertSessionHasErrors('registration'); // cần 2, còn 1
        $this->actingAs($b)->post("/events/{$e->uuid}/register", ['status' => 'going', 'guests_count' => 0])->assertSessionHasNoErrors();      // vừa đủ
        $this->actingAs($c)->post("/events/{$e->uuid}/register", ['status' => 'going'])->assertSessionHasErrors('registration');                 // hết chỗ
        $this->actingAs($c)->post("/events/{$e->uuid}/register", ['status' => 'maybe'])->assertSessionHasNoErrors();                          // "có thể" không chiếm chỗ

        // Người đã đăng ký đổi số khách không bị tính trùng chỗ của chính mình
        $this->actingAs($a)->post("/events/{$e->uuid}/register", ['status' => 'going', 'guests_count' => 2])->assertSessionHasNoErrors();
        $this->assertSame(4, app(EventService::class)->seatsTaken($e));
    }

    public function test_registration_closed_after_deadline_or_start_or_when_not_required(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u);

        $late = $this->reg(['registration_deadline' => '2026-03-31 23:59:59']);
        $this->post("/events/{$late->uuid}/register", ['status' => 'going'])->assertSessionHasErrors('registration');

        $started = $this->reg(['starts_at' => '2026-03-01 09:00:00', 'registration_deadline' => null]);
        $this->post("/events/{$started->uuid}/register", ['status' => 'going'])->assertSessionHasErrors('registration');

        $none = $this->make(['registration_required' => false]);
        $this->post("/events/{$none->uuid}/register", ['status' => 'going'])->assertSessionHasErrors('registration');

        $recurring = $this->reg(['recurrence' => 'yearly_solar']);
        $this->post("/events/{$recurring->uuid}/register", ['status' => 'going'])->assertSessionHasErrors('registration');
        $this->assertSame(0, EventParticipant::count());
    }

    public function test_registration_validation_and_guest_access(): void
    {
        $e = $this->reg();
        $this->post("/events/{$e->uuid}/register", ['status' => 'going'])->assertRedirect('/login');

        $this->actingAs(User::factory()->create());
        $this->post("/events/{$e->uuid}/register", ['status' => 'nope'])->assertSessionHasErrors('status');
        $this->post("/events/{$e->uuid}/register", ['status' => 'going', 'guests_count' => 99])->assertSessionHasErrors('guests_count');
        $this->post("/events/{$e->uuid}/register", ['status' => 'going', 'guests_count' => -1])->assertSessionHasErrors('guests_count');
        $this->post("/events/{$e->uuid}/register", ['status' => 'going', 'note' => str_repeat('a', 256)])->assertSessionHasErrors('note');
    }

    public function test_only_admin_sees_participant_list_and_users_cannot_cancel_others(): void
    {
        $e = $this->reg();
        $a = User::factory()->create(['name' => 'Người Đăng Ký']);
        $b = User::factory()->create();
        $this->actingAs($a)->post("/events/{$e->uuid}/register", ['status' => 'going']);

        $this->actingAs($b)->get("/events/{$e->uuid}")->assertDontSee('Danh sách đăng ký')->assertDontSee('Người Đăng Ký');
        $this->delete("/events/{$e->uuid}/register"); // chỉ xóa đăng ký của chính b (không có)
        $this->assertSame(1, EventParticipant::count());

        $this->actingAs($this->admin())->get("/events/{$e->uuid}")->assertSee('Danh sách đăng ký (1)')->assertSee('Người Đăng Ký');
    }

    // ---------------------------------------------------------------- Dashboard

    public function test_dashboard_numbers_and_cache_invalidation(): void
    {
        Member::factory()->count(3)->create(['gender' => 'male', 'status' => 'living', 'generation' => 1]);
        Member::factory()->count(2)->create(['gender' => 'female', 'status' => 'living', 'generation' => 2]);
        Member::factory()->deceased(1990)->create(['gender' => 'male', 'generation' => 1, 'is_in_law' => true]);
        $this->actingAs(User::factory()->create());

        $res = $this->get('/')->assertOk();
        $res->assertSeeInOrder(['6', 'Thành viên'])->assertSee('Đời 1')->assertSee('Đời 2')->assertSee('Nam: 4')->assertSee('Nữ: 2')->assertSee('Con dâu/rể: 1');

        Member::factory()->create(['generation' => 3]);        // đệm phải mất hiệu lực
        $this->get('/')->assertSee('Đời 3');
        Member::query()->where('generation', 3)->first()->delete();
        $this->get('/')->assertDontSee('Đời 3');
    }

    public function test_dashboard_lists_upcoming_within_30_days_only(): void
    {
        $this->make(['title' => 'Sắp diễn ra', 'starts_at' => '2026-04-20 08:00:00']);
        $this->make(['title' => 'Còn xa', 'starts_at' => '2026-08-20 08:00:00']);
        $this->make(['title' => 'Đã qua', 'starts_at' => '2026-03-20 08:00:00']);

        $this->actingAs(User::factory()->create())->get('/')->assertSee('Sắp diễn ra')->assertDontSee('Còn xa')->assertDontSee('Đã qua');
    }

    public function test_dashboard_activity_only_for_admin_and_exposes_no_private_data(): void
    {
        Member::factory()->create(['full_name' => 'Người Riêng Tư', 'phone' => '0911000111', 'email' => 'secret@example.com', 'address' => 'Phố Bí Mật']);
        $this->actingAs($this->admin())->get('/')->assertSee('Hoạt động gần đây');

        $res = $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertDontSee('Hoạt động gần đây');
        foreach (['0911000111', 'secret@example.com', 'Phố Bí Mật'] as $leak) {
            $res->assertDontSee($leak);
        }
    }

    public function test_dashboard_has_constant_query_count(): void
    {
        $this->actingAs($this->admin());
        Member::factory()->count(2)->create();
        $this->get('/');
        DB::enableQueryLog();
        $this->get('/');
        $few = count(DB::getQueryLog());

        Member::factory()->count(30)->deceased(1990)->create(['death_lunar_day' => 5, 'death_lunar_month' => 5, 'death_date' => null, 'death_precision' => 'unknown']);
        foreach (range(1, 10) as $i) {
            $this->make(['title' => "SK $i", 'starts_at' => '2026-04-'.(10 + $i).' 08:00:00']);
        }
        $this->get('/'); // làm nóng đệm số liệu
        DB::flushQueryLog();
        $this->get('/');
        $many = count(DB::getQueryLog());

        $this->assertSame($few, $many);
    }

    public function test_navigation_contains_events_for_members(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertSee('Sự kiện')->assertSee(route('events.index'), false);
    }

    public function test_app_timezone_is_vietnam(): void
    {
        $this->assertSame('Asia/Ho_Chi_Minh', config('app.timezone'));
    }
}
