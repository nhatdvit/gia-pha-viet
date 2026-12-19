<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordLinkRequest;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Đặt lại mật khẩu bằng đường dẫn quản trị cấp (cho người không có email).
 * Đường dẫn được ký, có hạn, và chết ngay khi mật khẩu đổi vì "stamp" tính từ mật khẩu cũ.
 */
class PasswordLinkController extends Controller
{
    public function show(User $user, string $stamp): View
    {
        $this->ensureUsable($user, $stamp);

        return view('auth.password-link', ['user' => $user]);
    }

    public function update(PasswordLinkRequest $request, User $user, string $stamp): RedirectResponse
    {
        $this->ensureUsable($user, $stamp);

        $user->forceFill(['password' => $request->validated('password'), 'remember_token' => Str::random(60)])->save();
        ActivityLogger::log('auth.password_reset', $user, userId: $user->id);

        return redirect()->route('login')->with('status', 'Đã đặt mật khẩu mới. Hãy đăng nhập.');
    }

    private function ensureUsable(User $user, string $stamp): void
    {
        abort_unless($user->isActive() && hash_equals($user->passwordStamp(), $stamp), 403, 'Đường dẫn đã được dùng hoặc không còn hiệu lực.');
    }
}
