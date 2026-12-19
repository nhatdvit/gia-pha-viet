<?php

namespace Tests\Feature;

use App\Enums\EventType;
use App\Models\Event;
use App\Models\User;
use App\Services\HolidayService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function names(string $date): array
    {
        return collect(app(HolidayService::class)->on(CarbonImmutable::parse($date)))->pluck('kind', 'name')->all();
    }

    public function test_solar_official_and_traditional_holidays(): void
    {
        $this->assertSame(['Tết Dương lịch' => 'official'], $this->names('2026-01-01'));
        $this->assertSame(['Ngày Giải phóng miền Nam' => 'official'], $this->names('2026-04-30'));
        $this->assertSame(['Quốc khánh' => 'official'], $this->names('2026-09-02'));
        $this->assertSame(['Ngày Nhà giáo Việt Nam' => 'traditional'], $this->names('2026-11-20'));
        $this->assertSame([], $this->names('2026-11-21'));
    }

    public function test_lunar_holidays_including_tet_and_hung_kings(): void
    {
        // Tết Đinh Mùi 2027: mùng 1 = 6/2/2027, giao thừa = 5/2/2027.
        $this->assertSame(['Giao thừa (30 Tết)' => 'official'], $this->names('2027-02-05'));
        $this->assertSame(['Mùng 1 Tết Nguyên đán' => 'official'], $this->names('2027-02-06'));
        $this->assertSame(['Mùng 4 Tết' => 'official'], $this->names('2027-02-09'));
        $this->assertSame([], $this->names('2027-02-10'));
        // Giỗ Tổ Hùng Vương 10/3 âm lịch = 26/4/2026.
        $this->assertSame(['Giỗ Tổ Hùng Vương' => 'official'], $this->names('2026-04-26'));
        $this->assertSame(['Tết Trung thu' => 'traditional'], $this->names('2026-09-25'));
    }

    public function test_every_event_type_has_its_own_color(): void
    {
        $colors = array_map(fn (EventType $t) => $t->color(), EventType::cases());
        $this->assertSame($colors, array_unique($colors));
        $this->assertNotContains('#c62828', $colors); // màu đỏ dành cho ngày nghỉ lễ
    }

    public function test_calendar_page_shows_holidays_colored_events_and_popup_data(): void
    {
        Event::create(['type' => 'meeting', 'title' => 'Họp <b>họ</b>', 'starts_at' => '2026-12-10 09:00:00', 'recurrence' => 'none', 'location' => 'Nhà thờ', 'description' => 'Bàn việc']);
        Event::create(['type' => 'longevity', 'title' => 'Mừng thọ', 'starts_at' => '2026-12-10 18:00:00', 'recurrence' => 'none']);

        $res = $this->actingAs(User::factory()->create())->get('/events/calendar?month=2027-01')->assertOk()
            ->assertSee('Tết Dương lịch')->assertSee('is-holiday-official', false)->assertSee('nh-popup', false)->assertSee('nh-legend', false);

        $res = $this->get('/events/calendar?month=2026-12')->assertOk()
            ->assertSee('Lễ Giáng sinh')
            ->assertSee('--c: '.EventType::Meeting->color(), false)
            ->assertSee('--c: '.EventType::Longevity->color(), false)
            ->assertDontSee('<b>họ</b>', false);

        $card = collect($res->viewData('cardMap'))->firstWhere('title', 'Họp <b>họ</b>');
        $this->assertSame('Nhà thờ', $card['location']);
        $this->assertSame(EventType::Meeting->color(), $card['color']);
        $this->assertNotNull($card['url']);
    }

    public function test_guest_cannot_see_calendar(): void
    {
        $this->get('/events/calendar')->assertRedirect('/login');
    }
}
