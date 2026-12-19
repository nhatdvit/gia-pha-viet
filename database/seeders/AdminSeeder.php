<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /** Tạo quản trị đầu tiên từ ADMIN_EMAIL / ADMIN_PASSWORD / ADMIN_NAME. Không ghi đè nếu email đã tồn tại. */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('Bỏ qua AdminSeeder: thiếu ADMIN_EMAIL hoặc ADMIN_PASSWORD.');

            return;
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Quản trị'),
                'password' => $password,
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
            ],
        );
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
    }
}
