<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_expanded_by_default_with_toggle_button(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()->assertSee('data-sidebar-toggle', false)->assertSee('Thu gọn menu')
            ->assertDontSee('nh-collapsed', false);
    }

    public function test_collapsed_state_is_rendered_server_side_from_plain_cookie(): void
    {
        $this->actingAs(User::factory()->create())->withUnencryptedCookie('nh_sidebar', '1')->get('/')
            ->assertOk()->assertSee('nh-shell nh-collapsed', false)->assertSee('Mở rộng menu')->assertSee('aria-expanded="false"', false);
    }

    public function test_nav_links_keep_tooltips_for_collapsed_mode(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertSee('title="Cây gia phả"', false);
    }
}
