<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_audit_log_member_does_not(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLogger::log('user.invited', $admin, [], ['email' => 'x@example.com'], $admin->id);

        $this->actingAs($admin)->get('/audit-logs')->assertOk()->assertSee('Mời người dùng')->assertSee('x@example.com');
        $this->actingAs(User::factory()->create())->get('/audit-logs')->assertForbidden();
    }

    public function test_audit_log_can_be_filtered_by_event(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLogger::log('user.invited', $admin, [], ['email' => 'zzz@example.com'], $admin->id);
        ActivityLogger::log('auth.password_changed', $admin, [], [], $admin->id);

        $this->actingAs($admin)->get('/audit-logs?event=auth.password_changed')
            ->assertDontSee('zzz@example.com');
    }

    public function test_sensitive_values_are_never_stored(): void
    {
        $log = ActivityLogger::log('profile.updated', null, ['password' => 'x', 'name' => 'a'], ['token_hash' => 'y', 'name' => 'b']);

        $this->assertSame(['name' => 'a'], $log->old_values);
        $this->assertSame(['name' => 'b'], $log->new_values);
    }

    public function test_audit_log_records_cannot_be_updated_through_model(): void
    {
        $log = ActivityLogger::log('auth.login');

        $this->assertNull(ActivityLog::UPDATED_AT);
        $this->assertNull($log->updated_at);
    }

    public function test_profile_name_and_password_update(): void
    {
        $user = User::factory()->create(['password' => 'OldPass123']);
        $this->actingAs($user);

        $this->put('/profile', ['name' => 'Tên Mới'])->assertSessionHasNoErrors();
        $this->assertSame('Tên Mới', $user->fresh()->name);

        $this->put('/profile/password', ['current_password' => 'wrong', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])
            ->assertSessionHasErrors('current_password');

        $this->put('/profile/password', ['current_password' => 'OldPass123', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.password_changed', 'user_id' => $user->id]);
    }

    public function test_profile_cannot_change_role_or_email_by_mass_assignment(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);

        $this->actingAs($user)->put('/profile', ['name' => 'X', 'role' => 'admin', 'email' => 'evil@example.com']);

        $user->refresh();
        $this->assertSame('member', $user->role->value);
        $this->assertSame('me@example.com', $user->email);
    }

    public function test_dashboard_renders_for_each_role(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('Tổng quan')->assertDontSee('Nhật ký hoạt động');
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()->assertSee('Nhật ký hoạt động');
    }
}
