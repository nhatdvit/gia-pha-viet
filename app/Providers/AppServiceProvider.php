<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use App\Support\ClanProfile;
use App\Support\Phone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Mọi ability khai báo trong config/permissions.php; tài khoản bị vô hiệu không có quyền nào.
        foreach (config('permissions.abilities') as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->isActive() && in_array($user->role->value, $roles, true));
        }

        // Quỹ: quản trị luôn xem được; thành viên chỉ khi quản trị bật "cho thành viên xem".
        Gate::define('fund.view', fn (User $user) => $user->isActive()
            && ($user->role->value === 'admin' || ($user->role->value === 'member' && Setting::bool('fund_visible_to_members'))));

        // Số thông báo chưa đọc cho chuông trên thanh tiêu đề.
        View::composer('layouts.app', function ($view) {
            $view->with('unreadCount', auth()->check() ? auth()->user()->unreadNotifications()->count() : 0);
        });

        // Thông tin dòng họ (cấu hình) cho tiêu đề gia phả.
        View::composer(['layouts.*', 'dashboard', 'tree.index'], function ($view) {
            $view->with('clan', ClanProfile::current());
        });

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(
            // Một số điện thoại gõ kiểu nào cũng tính chung một giới hạn.
            (Phone::normalize($request->input('email')) ?? mb_strtolower(trim((string) $request->input('email')))).'|'.$request->ip()
        ));
    }
}
