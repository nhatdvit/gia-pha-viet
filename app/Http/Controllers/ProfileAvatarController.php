<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvatarRequest;
use App\Services\AvatarService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ảnh đại diện của chính mình. Tài khoản đã liên kết hồ sơ gia phả thì ảnh lưu vào hồ sơ đó
 * (hiện cả ở danh sách thành viên), chưa liên kết thì lưu vào tài khoản.
 */
class ProfileAvatarController extends Controller
{
    public function __construct(private AvatarService $avatars) {}

    /** Ảnh ở disk private; mỗi người chỉ tải được ảnh tài khoản của chính mình. */
    public function show(Request $request): Response
    {
        $path = $request->user()->avatar_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(AvatarRequest $request): RedirectResponse
    {
        $owner = $request->user()->member ?? $request->user();
        $owner->forceFill(['avatar_path' => $this->avatars->store($owner, $request->file('avatar'))])->save();
        ActivityLogger::log('profile.avatar_updated', $request->user());

        return back()->with('status', 'Đã cập nhật ảnh đại diện.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        foreach (array_filter([$request->user()->member, $request->user()]) as $owner) {
            $this->avatars->delete($owner);
            $owner->forceFill(['avatar_path' => null])->save();
        }
        ActivityLogger::log('profile.avatar_removed', $request->user());

        return back()->with('status', 'Đã xóa ảnh đại diện.');
    }
}
