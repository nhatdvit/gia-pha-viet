<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MemberAvatarController extends Controller
{
    /** Ảnh nằm ở disk private; chỉ phục vụ cho người đã đăng nhập và có quyền xem thành viên. */
    public function __invoke(Member $member): Response
    {
        Gate::authorize('view', $member);
        abort_unless($member->avatar_path && Storage::disk('local')->exists($member->avatar_path), 404);

        return Storage::disk('local')->response($member->avatar_path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
