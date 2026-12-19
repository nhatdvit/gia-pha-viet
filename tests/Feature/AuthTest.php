<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_every_protected_page(): void
    {
        foreach (['/', '/profile', '/users', '/audit-logs'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_login_page_is_public_and_health_check_works(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/up')->assertOk();
    }

    public function test_user_can_login_and_login_is_logged(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com', 'password' => 'Secret123']);

        $this->post('/login', ['email' => 'a@example.com', 'password' => 'Secret123'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => 'Secret123']);

        $this->from('/login')->post('/login', ['email' => 'a@example.com', 'password' => 'bad'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_disabled_user_cannot_login(): void
    {
        User::factory()->disabled()->create(['email' => 'd@example.com', 'password' => 'Secret123']);

        $this->post('/login', ['email' => 'd@example.com', 'password' => 'Secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_disabled_user_with_live_session_is_kicked_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk();

        $user->forceFill(['status' => 'disabled'])->save();

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'x@example.com', 'password' => 'bad']);
        }

        $this->post('/login', ['email' => 'x@example.com', 'password' => 'bad'])->assertStatus(429);
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_password_reset_flow_for_active_user(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'r@example.com']);

        $this->post('/forgot-password', ['email' => 'r@example.com'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post('/reset-password', [
            'token' => $token, 'email' => 'r@example.com',
            'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertRedirect('/login');

        $this->post('/login', ['email' => 'r@example.com', 'password' => 'NewPass123'])->assertRedirect('/');
        $this->assertSame(1, ActivityLog::where('event', 'auth.password_reset')->count());
    }

    public function test_reset_link_is_not_sent_for_unknown_or_disabled_users_and_response_is_identical(): void
    {
        Notification::fake();
        User::factory()->disabled()->create(['email' => 'off@example.com']);

        $a = $this->post('/forgot-password', ['email' => 'off@example.com']);
        $b = $this->post('/forgot-password', ['email' => 'nobody@example.com']);

        Notification::assertNothingSent();
        $this->assertSame(session('status'), $a->getSession()->get('status'));
        $this->assertSame($a->getSession()->get('status'), $b->getSession()->get('status'));
    }

    public function test_password_reset_rejects_bad_token(): void
    {
        User::factory()->create(['email' => 'r@example.com']);

        $this->post('/reset-password', [
            'token' => 'wrong', 'email' => 'r@example.com',
            'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertSessionHasErrors('email');
    }
}
