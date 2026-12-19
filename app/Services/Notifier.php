<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\AppNotice;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/** Gửi thông báo trong ứng dụng cho người dùng đang hoạt động. */
class Notifier
{
    /** Gửi cho mọi người dùng đang hoạt động (trừ người thực hiện). Trả về số người nhận. */
    public function broadcast(AppNotice $notice, ?User $except = null): int
    {
        return $this->send($notice, $this->activeUsers()->when($except, fn ($q) => $q->where('id', '!=', $except->id)));
    }

    public function toAdmins(AppNotice $notice, ?User $except = null): int
    {
        return $this->send($notice, $this->activeUsers()->where('role', UserRole::Admin)
            ->when($except, fn ($q) => $q->where('id', '!=', $except->id)));
    }

    private function activeUsers()
    {
        return User::query()->where('status', UserStatus::Active);
    }

    private function send(AppNotice $notice, $query): int
    {
        /** @var Collection<int, User> $users */
        $users = $query->get();
        foreach ($users as $user) {
            // Chống gửi trùng khi có khóa (nhắc giỗ chạy lại trong ngày).
            if ($notice->key && $this->alreadySent($user, $notice->key)) {
                continue;
            }
            $user->notify($notice);
        }

        return $users->count();
    }

    private function alreadySent(User $user, string $key): bool
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id)
            ->where('data', 'like', '%"key":'.json_encode($key).'%')
            ->exists();
    }
}
