<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AppNotice;
use App\Support\ActivityLogger;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * Mời bằng email (gửi thư) hoặc số điện thoại (quản trị tự gửi đường dẫn).
     *
     * @return array{Invitation, string} lời mời và đường dẫn nhận lời mời
     */
    public function invite(User $actor, string $contact, UserRole $role): array
    {
        $token = Str::random(64);
        $column = Phone::normalize($contact) ? 'phone' : 'email';

        $invitation = DB::transaction(function () use ($actor, $contact, $column, $role, $token) {
            // Mỗi email/số điện thoại chỉ có một lời mời còn hiệu lực.
            Invitation::query()->where($column, $contact)->whereNull('accepted_at')->delete();

            return Invitation::create([
                $column => $contact,
                'role' => $role,
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays((int) config('permissions.invitation_ttl_days', 7)),
                'invited_by' => $actor->id,
            ]);
        });

        if ($column === 'email') {
            Mail::to($contact)->send(new InvitationMail($invitation, $token, $actor));
        }
        ActivityLogger::log('user.invited', $invitation, [], [$column => $contact, 'role' => $role->value], $actor->id);

        return [$invitation, route('invitations.show', $token)];
    }

    public function revokeInvitation(User $actor, Invitation $invitation): void
    {
        ActivityLogger::log('user.invitation_revoked', $invitation, [], ['contact' => $invitation->contact()], $actor->id);
        $invitation->delete();
    }

    /**
     * Chấp nhận lời mời: tạo tài khoản. Khóa dòng để một lời mời chỉ dùng được một lần.
     */
    public function acceptInvitation(Invitation $invitation, string $name, string $password): User
    {
        $user = DB::transaction(function () use ($invitation, $name, $password) {
            $locked = Invitation::query()->lockForUpdate()->pending()->findOrFail($invitation->id);

            $user = User::create([
                'name' => $name,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'password' => $password,
                'role' => $locked->role,
                'status' => UserStatus::Active,
            ]);
            if ($user->email) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $locked->forceFill(['accepted_at' => now()])->save();
            ActivityLogger::log('user.invitation_accepted', $user, [], ['contact' => $user->contact(), 'role' => $user->role->value], $user->id);

            return $user;
        });

        app(Notifier::class)->toAdmins(new AppNotice(
            kind: 'user', title: $user->name.' đã tham gia', body: $user->contact(),
            url: route('users.index', absolute: false), icon: 'bi-person-plus',
        ), $user);

        return $user;
    }

    /** Đường dẫn đặt mật khẩu mới (48 giờ, dùng một lần) để quản trị gửi qua Zalo/SMS. */
    public function passwordLink(User $actor, User $target): string
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages(['user' => 'Đổi mật khẩu của bạn ở trang Tài khoản.']);
        }
        if (! $target->isActive()) {
            throw ValidationException::withMessages(['user' => 'Tài khoản đang bị vô hiệu.']);
        }
        ActivityLogger::log('user.password_link_created', $target, [], [], $actor->id);

        return URL::temporarySignedRoute('password.link', now()->addHours(48), ['user' => $target->id, 'stamp' => $target->passwordStamp()]);
    }

    public function changeRole(User $actor, User $target, UserRole $role): void
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages(['role' => 'Bạn không thể tự đổi vai trò của chính mình.']);
        }
        if ($target->role === $role) {
            return;
        }
        $this->guardLastAdmin($target, 'Phải còn ít nhất một quản trị đang hoạt động.');

        $old = $target->role;
        $target->forceFill(['role' => $role])->save();
        ActivityLogger::log('user.role_changed', $target, ['role' => $old->value], ['role' => $role->value], $actor->id);
    }

    public function disable(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages(['user' => 'Bạn không thể tự vô hiệu hóa tài khoản của mình.']);
        }
        $this->guardLastAdmin($target, 'Phải còn ít nhất một quản trị đang hoạt động.');

        $target->forceFill(['status' => UserStatus::Disabled])->save();
        ActivityLogger::log('user.disabled', $target, ['status' => 'active'], ['status' => 'disabled'], $actor->id);
    }

    public function enable(User $actor, User $target): void
    {
        $target->forceFill(['status' => UserStatus::Active])->save();
        ActivityLogger::log('user.enabled', $target, ['status' => 'disabled'], ['status' => 'active'], $actor->id);
    }

    /** Chặn thao tác làm mất quản trị đang hoạt động cuối cùng. */
    private function guardLastAdmin(User $target, string $message): void
    {
        if (! ($target->isAdmin() && $target->isActive())) {
            return;
        }

        $others = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('status', UserStatus::Active->value)
            ->whereKeyNot($target->id)
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages(['user' => $message]);
        }
    }
}
