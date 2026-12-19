<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Thông báo trong ứng dụng (chuông). Lưu ở bảng notifications, không gửi email. */
class AppNotice extends Notification
{
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly ?string $body = null,
        public readonly ?string $url = null,
        public readonly string $icon = 'bi-bell',
        public readonly ?string $key = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'icon' => $this->icon, 'key' => $this->key];
    }
}
