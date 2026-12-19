<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'status', 'member_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** Cách liên hệ / tên đăng nhập để hiển thị. */
    public function contact(): string
    {
        return (string) ($this->email ?: $this->phone);
    }

    /** Đổi mật khẩu là đổi stamp, nên đường dẫn đặt mật khẩu chỉ dùng được một lần. */
    public function passwordStamp(): string
    {
        return hash_hmac('sha256', $this->id.'|'.$this->password, (string) config('app.key'));
    }

    /** Ảnh đại diện: ưu tiên ảnh hồ sơ gia phả đã liên kết. */
    public function avatarUrl(): ?string
    {
        if ($this->member?->avatar_path) {
            return route('members.avatar', $this->member).'?v='.$this->member->updated_at?->timestamp;
        }

        return $this->avatar_path ? route('profile.avatar').'?v='.$this->updated_at?->timestamp : null;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }
}
