<?php

namespace Tests\Feature;

use App\Mail\InvitationMail;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function invite(User $admin, string $email = 'new@example.com', string $role = 'member'): string
    {
        Mail::fake();
        $this->actingAs($admin)->post('/users/invite', ['email' => $email, 'role' => $role])->assertSessionHasNoErrors();

        $token = null;
        Mail::assertSent(InvitationMail::class, function (InvitationMail $m) use (&$token) {
            $token = $m->token;

            return true;
        });
        auth()->logout();

        return $token;
    }

    public function test_admin_can_invite_and_token_is_stored_hashed(): void
    {
        $token = $this->invite(User::factory()->admin()->create());

        $invitation = Invitation::firstOrFail();
        $this->assertSame('new@example.com', $invitation->email);
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertDatabaseHas('activity_logs', ['event' => 'user.invited']);
        $this->assertStringNotContainsString($token, json_encode(ActivityLog::all()));
    }

    public function test_member_cannot_invite(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create())
            ->post('/users/invite', ['email' => 'x@example.com', 'role' => 'admin'])->assertForbidden();

        $this->assertSame(0, Invitation::count());
        Mail::assertNothingSent();
    }

    public function test_cannot_invite_existing_user_or_invalid_role(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'exists@example.com']);

        $this->actingAs($admin)->post('/users/invite', ['email' => 'exists@example.com', 'role' => 'member'])
            ->assertSessionHasErrors('email');
        $this->post('/users/invite', ['email' => 'ok@example.com', 'role' => 'superman'])
            ->assertSessionHasErrors('role');
    }

    public function test_reinviting_replaces_the_previous_pending_invitation(): void
    {
        $admin = User::factory()->admin()->create();
        $first = $this->invite($admin);
        $second = $this->invite($admin);

        $this->assertSame(1, Invitation::count());
        $this->get("/invitations/{$first}")->assertSee('Lời mời không hợp lệ');
        $this->get("/invitations/{$second}")->assertSee('Nhận lời mời');
    }

    public function test_invited_person_can_accept_once_and_is_logged_in(): void
    {
        $token = $this->invite(User::factory()->admin()->create(), 'new@example.com', 'admin');

        $this->post("/invitations/{$token}", [
            'name' => 'Nguyễn Văn A', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect('/');

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isAdmin());
        $this->assertNotNull(Invitation::first()->accepted_at);

        auth()->logout();
        $this->get("/invitations/{$token}")->assertSee('Lời mời không hợp lệ');
        $this->post("/invitations/{$token}", [
            'name' => 'Kẻ trùng', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertSee('Lời mời không hợp lệ');
        $this->assertSame(1, User::where('email', 'new@example.com')->count());
    }

    public function test_expired_invitation_is_rejected(): void
    {
        $token = $this->invite(User::factory()->admin()->create());
        Invitation::query()->update(['expires_at' => now()->subMinute()]);

        $this->get("/invitations/{$token}")->assertSee('Lời mời không hợp lệ');
        $this->post("/invitations/{$token}", [
            'name' => 'A', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertSee('Lời mời không hợp lệ');
        $this->assertSame(0, User::where('email', 'new@example.com')->count());
    }

    public function test_unknown_token_is_rejected(): void
    {
        $this->get('/invitations/'.str_repeat('a', 64))->assertSee('Lời mời không hợp lệ');
    }

    public function test_weak_password_is_rejected(): void
    {
        $token = $this->invite(User::factory()->admin()->create());

        $this->post("/invitations/{$token}", [
            'name' => 'A', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');
        $this->assertSame(0, User::where('email', 'new@example.com')->count());
    }

    public function test_admin_can_revoke_invitation(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $this->invite($admin);

        $this->actingAs($admin)->delete('/invitations/'.Invitation::first()->id)->assertRedirect();

        $this->assertSame(0, Invitation::count());
        $this->get("/invitations/{$token}")->assertSee('Lời mời không hợp lệ');
        $this->assertDatabaseHas('activity_logs', ['event' => 'user.invitation_revoked']);
    }
}
