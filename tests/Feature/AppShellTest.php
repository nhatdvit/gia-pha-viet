<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_shell_has_tab_bar_more_sheet_and_pwa_meta(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('nh-bottom-bar', false)
            ->assertSee('id="moreSheet"', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('Đăng xuất');
    }

    public function test_manifest_and_icons_exist_and_are_valid(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_member_list_renders_app_style_rows_and_filter_sheet(): void
    {
        Member::factory()->create(['full_name' => 'Nguyễn Văn Mẫu']);

        $this->actingAs(User::factory()->create())->get('/members')
            ->assertOk()
            ->assertSee('nh-list__row', false)
            ->assertSee('id="memberFilters"', false)
            ->assertSee('Nguyễn Văn Mẫu');
    }

    public function test_segmented_tabs_mark_the_active_section(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/fund/transactions')
            ->assertOk()->assertSee('nh-segment', false);
        $this->get('/events')->assertOk()->assertSee('nh-segment', false);
    }

    public function test_calendar_weeks_start_on_monday_and_have_seven_days(): void
    {
        $res = $this->actingAs(User::factory()->create())->get('/events/calendar?month=2026-12')->assertOk();
        $weeks = $res->viewData('weeks');

        $this->assertCount(5, $weeks);
        foreach ($weeks as $week) {
            $this->assertCount(7, $week);
            $this->assertSame(1, $week[0]['date']->dayOfWeek); // thứ hai
        }
        $this->assertSame('2026-11-30', $weeks[0][0]['date']->format('Y-m-d'));
        $res->assertSee('nh-mcal', false);
    }
}
