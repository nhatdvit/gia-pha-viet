<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $old = $user->only('name', 'phone');
        $user->update($request->safe()->only('name', 'phone'));
        ActivityLogger::log('profile.updated', $user, $old, $user->only('name', 'phone'));

        return back()->with('status', 'Đã lưu thông tin.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);
        ActivityLogger::log('auth.password_changed', $request->user());

        return back()->with('status', 'Đã đổi mật khẩu.');
    }
}
