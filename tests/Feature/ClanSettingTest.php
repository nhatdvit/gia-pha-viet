<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ClanProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClanSettingTest extends TestCase
{
    use RefreshDatabase;

    private array $data = [
        'surname' => 'Đỗ', 'branch' => 'Chi II', 'sub_branch' => 'Cành Trưởng', 'place' => 'Thôn Đoài',
        'motto' => 'Uống nước nhớ nguồn', 'couplet_right' => 'Tổ tông công đức', 'couplet_left' => 'Tử hiếu tôn hiền',
    ];

    public function test_guest_and_member_cannot_configure(): void
    {
        $this->get('/settings/clan')->assertRedirect('/login');
        $this->put('/settings/clan', $this->data)->assertRedirect('/login');

        $member = User::factory()->create();
        $this->actingAs($member)->get('/settings/clan')->assertForbidden();
        $this->actingAs($member)->put('/settings/clan', $this->data)->assertForbidden();
        $this->assertFalse(ClanProfile::current()->isConfigured());
    }

    public function test_admin_saves_profile_and_it_is_logged(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/settings/clan')->assertOk()->assertSee('Cài đặt dòng họ');
        $this->actingAs($admin)->from('/settings/clan')->put('/settings/clan', $this->data)->assertRedirect('/settings/clan');

        $this->assertSame('Gia Phả Dòng Họ Đỗ – Chi II – Cành Trưởng', ClanProfile::current()->fullTitle());
        $this->assertDatabaseHas('activity_logs', ['event' => 'settings.clan_updated', 'user_id' => $admin->id]);

        $this->get('/')->assertOk()->assertSee('Gia Phả Dòng Họ Đỗ')->assertSee('Chi II · Cành Trưởng')->assertSee('Uống nước nhớ nguồn')
            ->assertSee('Câu đối: Tử hiếu tôn hiền')->assertDontSee('Cài đặt ngay');
    }

    public function test_surname_is_required_and_values_are_escaped(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put('/settings/clan', ['surname' => ''])->assertSessionHasErrors('surname');
        $this->actingAs($admin)->put('/settings/clan', ['surname' => str_repeat('a', 31)])->assertSessionHasErrors('surname');

        $this->actingAs($admin)->put('/settings/clan', ['surname' => 'Đỗ', 'branch' => '<script>x</script>'])->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('<script>x</script>', false)->assertSee('<script>x</script>');
    }

    public function test_login_page_shows_configured_title_and_prompt_when_unconfigured(): void
    {
        $this->get('/login')->assertOk()->assertSee('Gia Phả Dòng Họ');
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertSee('Cài đặt ngay');
        $this->put('/settings/clan', $this->data);
        auth()->logout();
        $this->get('/login')->assertSee('Gia Phả Dòng Họ Đỗ')->assertSee('Chi II · Cành Trưởng');
    }
}
