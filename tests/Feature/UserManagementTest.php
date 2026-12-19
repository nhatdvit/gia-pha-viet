<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_another_users_role_and_it_is_logged(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($admin)->patch("/users/{$member->id}/role", ['role' => 'admin'])->assertSessionHasNoErrors();

        $this->assertTrue($member->fresh()->isAdmin());
        $this->assertDatabaseHas('activity_logs', ['event' => 'user.role_changed', 'subject_id' => $member->id, 'user_id' => $admin->id]);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin)->patch("/users/{$admin->id}/role", ['role' => 'member'])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_can_demote_another_admin_while_one_remains(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->admin()->create();

        $this->actingAs($actor)->patch("/users/{$target->id}/role", ['role' => 'member'])->assertSessionHasNoErrors();
        $this->assertSame('member', $target->fresh()->role->value);
    }

    public function test_the_last_active_admin_cannot_be_demoted_or_disabled(): void
    {
        $service = app(UserManagementService::class);
        $lastAdmin = User::factory()->admin()->create();
        // Người thao tác không phải quản trị hoạt động nào khác (ví dụ quản trị đã bị vô hiệu).
        $ghost = User::factory()->admin()->disabled()->create();

        foreach ([
            fn () => $service->changeRole($ghost, $lastAdmin, UserRole::Member),
            fn () => $service->disable($ghost, $lastAdmin),
        ] as $action) {
            try {
                $action();
                $this->fail('Phải chặn việc làm mất quản trị cuối cùng.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('user', $e->errors());
            }
        }

        $lastAdmin->refresh();
        $this->assertTrue($lastAdmin->isAdmin() && $lastAdmin->isActive());
    }

    public function test_admin_can_disable_and_enable_a_user_but_not_self(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($admin)->post("/users/{$member->id}/disable")->assertSessionHasNoErrors();
        $this->assertFalse($member->fresh()->isActive());

        $this->post("/users/{$member->id}/enable");
        $this->assertTrue($member->fresh()->isActive());

        $this->post("/users/{$admin->id}/disable")->assertSessionHasErrors('user');
        $this->assertTrue($admin->fresh()->isActive());
    }

    public function test_member_cannot_manage_users(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($member);
        $this->get('/users')->assertForbidden();
        $this->patch("/users/{$other->id}/role", ['role' => 'admin'])->assertForbidden();
        $this->post("/users/{$other->id}/disable")->assertForbidden();
        $this->post("/users/{$member->id}/enable")->assertForbidden();
        $this->assertFalse($member->fresh()->isAdmin());
    }

    public function test_users_page_lists_accounts(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Trưởng họ']);
        User::factory()->create(['name' => 'Cháu Bé']);

        $this->actingAs($admin)->get('/users')->assertOk()->assertSee('Trưởng họ')->assertSee('Cháu Bé');
    }
}
