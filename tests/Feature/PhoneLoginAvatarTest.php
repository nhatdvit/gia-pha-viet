<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhoneLoginAvatarTest extends TestCase
{
    use RefreshDatabase;

    private function phoneUser(array $attributes = []): User
    {
        $user = User::factory()->create(['email' => null, 'password' => 'Secret123'] + $attributes);
        $user->forceFill(['phone' => $attributes['phone'] ?? '0912345678'])->save();

        return $user;
    }

    public function test_phone_numbers_are_normalised(): void
    {
        foreach (['0912345678', '+84 912 345 678', '84912345678', '0912.345.678'] as $input) {
            $this->assertSame('0912345678', Phone::normalize($input));
        }
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize('a@example.com'));
    }

    public function test_login_with_phone_or_email(): void
    {
        $user = $this->phoneUser();
        $this->post('/login', ['email' => '+84 912 345 678', 'password' => 'Secret123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        auth()->logout();

        $this->post('/login', ['email' => '0912345678', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $user->forceFill(['status' => 'disabled'])->save();
        $this->post('/login', ['email' => '0912345678', 'password' => 'Secret123'])->assertSessionHasErrors('email');
    }

    public function test_login_throttle_counts_phone_variants_together(): void
    {
        foreach (['0900000001', '+84900000001', '84900000001', '0900.000.001', '0900 000 001'] as $input) {
            $this->post('/login', ['email' => $input, 'password' => 'bad']);
        }
        $this->post('/login', ['email' => '0900000001', 'password' => 'bad'])->assertStatus(429);
    }

    public function test_admin_invites_by_phone_and_the_link_creates_a_phone_account(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/users/invite', ['email' => '+84 987 654 321', 'role' => 'member'])->assertSessionHas('share_link');
        Mail::assertNothingSent();
        $url = session('share_link')['url'];
        $this->assertSame('0987654321', Invitation::sole()->phone);
        $this->get('/users')->assertOk()->assertSee('0987654321');

        auth()->logout();
        $path = parse_url($url, PHP_URL_PATH);
        $this->get($path)->assertOk()->assertSee('0987654321');
        $this->post($path, ['name' => 'Cụ Út', 'password' => 'Secret123', 'password_confirmation' => 'Secret123'])->assertRedirect('/');
        $this->assertDatabaseHas('users', ['phone' => '0987654321', 'email' => null]);

        $this->actingAs($admin)->post('/users/invite', ['email' => '0987654321', 'role' => 'member'])->assertSessionHasErrors('email');
    }

    public function test_password_link_is_admin_only_signed_and_single_use(): void
    {
        $user = $this->phoneUser();
        $this->actingAs(User::factory()->create())->post("/users/{$user->id}/password-link")->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->post("/users/{$user->id}/password-link")->assertSessionHas('share_link');
        $url = session('share_link')['url'];
        auth()->logout();

        $this->get(strtok($url, '?'))->assertForbidden(); // thiếu chữ ký
        $this->get($url)->assertOk()->assertSee('Đặt mật khẩu mới');
        $this->post($url, ['password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertRedirect('/login');
        $this->get($url)->assertForbidden(); // đã dùng
        $this->post('/login', ['email' => '0912345678', 'password' => 'NewPass123'])->assertRedirect('/');
    }

    public function test_changing_phone_requires_password_and_must_be_unique(): void
    {
        $this->phoneUser();
        $user = User::factory()->create(['password' => 'Secret123']);

        $this->actingAs($user)->put('/profile', ['name' => 'A', 'phone' => '0933333333'])->assertSessionHasErrors('current_password');
        $this->put('/profile', ['name' => 'A', 'phone' => '0912345678', 'current_password' => 'Secret123'])->assertSessionHasErrors('phone');
        $this->put('/profile', ['name' => 'A', 'phone' => '+84933333333', 'current_password' => 'Secret123'])->assertSessionHasNoErrors();
        $this->assertSame('0933333333', $user->fresh()->phone);
        $this->put('/profile', ['name' => 'B', 'phone' => '0933333333'])->assertSessionHasNoErrors(); // không đổi số
    }

    public function test_user_uploads_shows_and_removes_own_avatar(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profile/avatar', ['avatar' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('avatar');
        $this->put('/profile/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg', 900, 600)])->assertSessionHasNoErrors();
        $path = $user->fresh()->avatar_path;
        Storage::disk('local')->assertExists($path);
        $this->get('/profile/avatar')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get('/profile')->assertOk()->assertSee('profile/avatar', false);

        $this->delete('/profile/avatar')->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_linked_account_avatar_goes_to_the_member_record(): void
    {
        Storage::fake('local');
        $member = Member::create(['full_name' => 'Đỗ Văn A', 'gender' => 'male']);
        $user = User::factory()->create();
        $user->forceFill(['member_id' => $member->id])->save();

        $this->actingAs($user)->put('/profile/avatar', ['avatar' => UploadedFile::fake()->image('a.png', 200, 200)])->assertSessionHasNoErrors();
        $this->assertNotNull($member->fresh()->avatar_path);
        $this->assertNull($user->fresh()->avatar_path);
        $this->get('/members/'.$member->uuid)->assertSee('/avatar?v=', false);
    }
}
