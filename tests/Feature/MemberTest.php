<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $override = []): array
    {
        return array_merge([
            'full_name' => 'Nguyễn Văn An', 'gender' => 'male', 'generation' => 3, 'status' => 'living',
            'birth_year' => 1980, 'privacy_level' => 'private',
        ], $override);
    }

    public function test_guest_is_redirected_from_all_member_routes(): void
    {
        $m = Member::factory()->create();

        foreach (['/members', '/members/create', "/members/{$m->uuid}", "/members/{$m->uuid}/edit", "/members/{$m->uuid}/avatar", "/members/{$m->uuid}/history"] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
        $this->post('/members', $this->valid())->assertRedirect('/login');
        $this->delete("/members/{$m->uuid}")->assertRedirect('/login');
    }

    public function test_member_role_can_view_but_not_manage(): void
    {
        $user = User::factory()->create();
        $m = Member::factory()->create(['full_name' => 'Trần Thị Bình']);
        $this->actingAs($user);

        $this->get('/members')->assertOk()->assertSee('Trần Thị Bình');
        $this->get("/members/{$m->uuid}")->assertOk();
        $this->get('/members/create')->assertForbidden();
        $this->post('/members', $this->valid())->assertForbidden();
        $this->get("/members/{$m->uuid}/edit")->assertForbidden();
        $this->put("/members/{$m->uuid}", $this->valid())->assertForbidden();
        $this->delete("/members/{$m->uuid}")->assertForbidden();
        $this->get("/members/{$m->uuid}/history")->assertForbidden();
        $this->post("/members/{$m->uuid}/link-user", ['user_id' => $user->id])->assertForbidden();
        $this->assertSame(1, Member::count());
    }

    public function test_admin_can_create_update_and_delete_with_audit_trail(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post('/members', $this->valid(['phone' => '0912 345 678']))->assertSessionHasNoErrors();
        $m = Member::firstOrFail();
        $this->assertSame('nguyen van an', $m->search_name);
        $this->assertSame($admin->id, $m->created_by);
        $this->assertDatabaseHas('activity_logs', ['event' => 'member.created', 'subject_id' => $m->id]);

        $this->put("/members/{$m->uuid}", $this->valid(['full_name' => 'Nguyễn Văn Bình', 'phone' => '0999 999 999']))->assertSessionHasNoErrors();
        $this->assertSame('Nguyễn Văn Bình', $m->fresh()->full_name);
        $this->assertSame('nguyen van binh', $m->fresh()->search_name);

        $log = ActivityLog::where('event', 'member.updated')->firstOrFail();
        $this->assertSame('(đã thay đổi)', $log->new_values['phone']);
        $this->assertSame('Nguyễn Văn Bình', $log->new_values['full_name']);

        $this->delete("/members/{$m->uuid}")->assertRedirect('/members');
        $this->assertSoftDeleted($m);
        $this->get("/members/{$m->uuid}")->assertNotFound();
        $this->assertDatabaseHas('activity_logs', ['event' => 'member.deleted']);
    }

    public function test_validation_rules(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/members', $this->valid(['full_name' => '']))->assertSessionHasErrors('full_name');
        $this->post('/members', $this->valid(['gender' => 'robot']))->assertSessionHasErrors('gender');
        $this->post('/members', $this->valid(['generation' => 150]))->assertSessionHasErrors('generation');
        $this->post('/members', $this->valid(['phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->post('/members', $this->valid(['email' => 'nope']))->assertSessionHasErrors('email');
        $this->post('/members', $this->valid(['birth_day' => 30, 'birth_month' => 2, 'birth_year' => 1990]))->assertSessionHasErrors('birth_year');
        $this->post('/members', $this->valid(['birth_month' => 5, 'birth_year' => null]))->assertSessionHasErrors('birth_year');
        $this->post('/members', $this->valid(['birth_year' => 2999]))->assertSessionHasErrors('birth_year');
        $this->assertSame(0, Member::count());
    }

    public function test_death_info_rules(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/members', $this->valid(['status' => 'living', 'death_year' => 2000]))->assertSessionHasErrors('status');
        $this->post('/members', $this->valid(['status' => 'deceased', 'birth_year' => 1990, 'death_year' => 1980]))->assertSessionHasErrors('death_year');
        $this->post('/members', $this->valid(['status' => 'deceased', 'birth_year' => 1930, 'death_year' => 1999, 'death_lunar_day' => 15, 'death_lunar_month' => 7]))
            ->assertSessionHasNoErrors();

        $m = Member::firstOrFail();
        $this->assertSame('deceased', $m->status->value);
        $this->assertSame('1999', $m->deathLabel());
        $this->assertSame(15, $m->death_lunar_day);
    }

    public function test_partial_birth_dates_are_stored_with_precision(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/members', $this->valid(['full_name' => 'A', 'birth_year' => 1950]));
        $this->post('/members', $this->valid(['full_name' => 'B', 'birth_year' => 1950, 'birth_month' => 3]));
        $this->post('/members', $this->valid(['full_name' => 'C', 'birth_year' => 1950, 'birth_month' => 3, 'birth_day' => 7]));
        $this->post('/members', $this->valid(['full_name' => 'D', 'birth_year' => null]));

        $this->assertSame(['1950', '03/1950', '07/03/1950', '—'], Member::orderBy('id')->get()->map->birthLabel()->all());
    }

    public function test_changing_status_away_from_deceased_clears_death_data(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $m = Member::factory()->deceased(1999)->create(['death_lunar_day' => 1, 'death_lunar_month' => 1]);

        $this->put("/members/{$m->uuid}", $this->valid(['status' => 'unknown']))->assertSessionHasNoErrors();

        $m->refresh();
        $this->assertNull($m->death_date);
        $this->assertNull($m->death_lunar_day);
    }

    public function test_search_ignores_accents_case_and_matches_all_words(): void
    {
        Member::factory()->create(['full_name' => 'Nguyễn Đức Thắng']);
        Member::factory()->create(['full_name' => 'Đặng Thị Hồng']);
        Member::factory()->create(['full_name' => 'Lê Văn Tám']);
        $this->actingAs(User::factory()->create());

        $this->get('/members?q=nguyen')->assertSee('Nguyễn Đức Thắng')->assertDontSee('Đặng Thị Hồng');
        $this->get('/members?q=DANG hong')->assertSee('Đặng Thị Hồng')->assertDontSee('Lê Văn Tám');
        $this->get('/members?q=duc thang')->assertSee('Nguyễn Đức Thắng');
        $this->get('/members?q=Đức')->assertSee('Nguyễn Đức Thắng');
        $this->get('/members?q=%25')->assertDontSee('Nguyễn Đức Thắng'); // % không phải ký tự đại diện
        $this->get('/members?q=khongco')->assertSee('Không tìm thấy thành viên');
    }

    public function test_filters_and_pagination(): void
    {
        Member::factory()->count(25)->create(['generation' => 2, 'status' => 'living']);
        Member::factory()->count(3)->deceased()->create(['generation' => 1]);
        $this->actingAs(User::factory()->create());

        $this->get('/members')->assertOk()->assertSee('28 thành viên');
        $this->get('/members?status=deceased')->assertSee('3 thành viên');
        $this->get('/members?generation=2')->assertSee('25 thành viên');
        $this->get('/members?generation=2&page=2')->assertOk();
        $this->get('/members?status=hacker')->assertOk()->assertSee('28 thành viên');
    }

    public function test_list_has_no_n_plus_one_queries(): void
    {
        $this->actingAs(User::factory()->create());

        Member::factory()->count(3)->create();
        DB::enableQueryLog();
        $this->get('/members');
        $few = count(DB::getQueryLog());

        Member::factory()->count(17)->create();
        DB::flushQueryLog();
        $this->get('/members');
        $many = count(DB::getQueryLog());

        $this->assertSame($few, $many);
    }

    public function test_responsive_markup_is_present(): void
    {
        Member::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/members')->assertSee('nh-list__row', false)->assertSee('nh-fab', false);
        $this->get('/members/create')->assertSee('nh-form-actions', false)->assertSee('inputmode="tel"', false);
    }

    public function test_member_can_edit_only_their_own_allowed_fields(): void
    {
        $m = Member::factory()->create(['full_name' => 'Gốc', 'generation' => 4, 'status' => 'living']);
        $other = Member::factory()->create();
        $user = User::factory()->create(['member_id' => $m->id]);
        $this->actingAs($user);

        $this->get("/members/{$m->uuid}/edit")->assertOk();
        $this->get("/members/{$other->uuid}/edit")->assertForbidden();
        $this->put("/members/{$other->uuid}", ['privacy_level' => 'clan'])->assertForbidden();

        $this->put("/members/{$m->uuid}", [
            'phone' => '0911222333', 'hometown' => 'Hà Nam', 'privacy_level' => 'clan',
            // cố tình gửi các trường chỉ quản trị được sửa
            'full_name' => 'Hacker', 'generation' => 1, 'status' => 'deceased', 'is_in_law' => 1,
        ])->assertSessionHasNoErrors();

        $m->refresh();
        $this->assertSame('0911222333', $m->phone);
        $this->assertSame('Hà Nam', $m->hometown);
        $this->assertSame('Gốc', $m->full_name);
        $this->assertSame(4, $m->generation);
        $this->assertSame('living', $m->status->value);
        $this->assertFalse($m->is_in_law);
    }

    public function test_avatar_upload_is_reencoded_stored_privately_and_served_only_to_users(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post('/members', $this->valid() + ['avatar' => UploadedFile::fake()->image('a.png', 900, 600)])->assertSessionHasNoErrors();
        $m = Member::firstOrFail();

        $this->assertNotNull($m->avatar_path);
        $this->assertStringStartsWith('avatars/', $m->avatar_path);
        Storage::disk('local')->assertExists($m->avatar_path);
        [$w, $h, $type] = getimagesizefromstring(Storage::disk('local')->get($m->avatar_path));
        $this->assertSame(IMAGETYPE_JPEG, $type);
        $this->assertLessThanOrEqual(512, max($w, $h));

        $this->get("/members/{$m->uuid}/avatar")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        auth()->logout();
        $this->get("/members/{$m->uuid}/avatar")->assertRedirect('/login');
    }

    public function test_avatar_rejects_non_images_and_fake_extensions(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/members', $this->valid() + ['avatar' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('avatar');
        $this->post('/members', $this->valid() + ['avatar' => UploadedFile::fake()->createWithContent('a.png', '<?php echo 1;')])->assertSessionHasErrors('avatar');
        $this->post('/members', $this->valid() + ['avatar' => UploadedFile::fake()->image('a.gif')])->assertSessionHasErrors('avatar');
        $this->assertSame(0, Member::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_avatar_can_be_removed_and_file_deleted(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/members', $this->valid() + ['avatar' => UploadedFile::fake()->image('a.jpg')]);
        $m = Member::firstOrFail();
        $path = $m->avatar_path;

        $this->put("/members/{$m->uuid}", $this->valid(['remove_avatar' => 1]))->assertSessionHasNoErrors();

        $this->assertNull($m->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_history_is_visible_to_admin_only(): void
    {
        $admin = User::factory()->admin()->create();
        $m = Member::factory()->create();
        $this->actingAs($admin)->put("/members/{$m->uuid}", $this->valid(['full_name' => 'Tên Mới', 'generation' => $m->generation]));

        $this->get("/members/{$m->uuid}/history")->assertOk()->assertSee('Sửa thành viên')->assertSee('Tên Mới');
    }

    public function test_link_and_unlink_user_rules(): void
    {
        $admin = User::factory()->admin()->create();
        $m = Member::factory()->create();
        $m2 = Member::factory()->create();
        $u = User::factory()->create();
        $this->actingAs($admin);

        $this->post("/members/{$m->uuid}/link-user", ['user_id' => $u->id])->assertSessionHasNoErrors();
        $this->assertSame($m->id, $u->fresh()->member_id);

        // tài khoản đã liên kết không thể liên kết tiếp; hồ sơ đã có tài khoản không nhận thêm
        $this->post("/members/{$m2->uuid}/link-user", ['user_id' => $u->id])->assertSessionHasErrors('user_id');
        $u2 = User::factory()->create();
        $this->post("/members/{$m->uuid}/link-user", ['user_id' => $u2->id])->assertSessionHasErrors('user_id');

        $this->delete("/members/{$m->uuid}/link-user")->assertSessionHasNoErrors();
        $this->assertNull($u->fresh()->member_id);
    }

    public function test_deleting_a_member_unlinks_its_account(): void
    {
        $m = Member::factory()->create();
        $u = User::factory()->create(['member_id' => $m->id]);
        $this->actingAs(User::factory()->admin()->create())->delete("/members/{$m->uuid}");

        $this->assertNull($u->fresh()->member_id);
    }

    public function test_html_in_names_and_biography_is_escaped(): void
    {
        $m = Member::factory()->create(['full_name' => '<script>alert(1)</script>', 'biography' => '<img src=x onerror=alert(2)>']);
        $this->actingAs(User::factory()->create());

        $this->get("/members/{$m->uuid}")->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false);
        $this->get('/members')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_numeric_ids_cannot_be_used_in_urls(): void
    {
        $m = Member::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get("/members/{$m->id}")->assertNotFound();
    }

    public function test_title_is_admin_only_validated_and_shown_in_tree_and_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/members', $this->valid(['title' => 'Viên tử']))->assertSessionHasNoErrors();
        $m = Member::where('full_name', 'Nguyễn Văn An')->firstOrFail();
        $this->assertSame('Viên tử', $m->title);
        $this->get("/members/{$m->uuid}")->assertSee('Viên tử');
        $this->get("/members/{$m->uuid}/edit")->assertSee('name="title"', false);
        $this->post('/members', $this->valid(['full_name' => 'Quá dài', 'title' => str_repeat('a', 101)]))->assertSessionHasErrors('title');
        $this->get("/tree/data?root={$m->uuid}&depth=1")->assertJsonPath('root.title', 'Viên tử');

        // Thành viên tự sửa hồ sơ mình không được đổi danh hiệu.
        $user = User::factory()->create(['member_id' => $m->id]);
        $this->actingAs($user)->put("/members/{$m->uuid}", ['privacy_level' => 'clan', 'title' => 'Tự phong'])->assertSessionHasNoErrors();
        $this->assertSame('Viên tử', $m->fresh()->title);
    }
}
