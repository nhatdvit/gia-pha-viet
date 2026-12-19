<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;
use App\Support\MemberPrivacy;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('member.view');
    }

    public function view(User $user, Member $member): bool
    {
        return $user->can('member.view');
    }

    public function create(User $user): bool
    {
        return $user->can('member.manage');
    }

    /** Quản trị sửa tất cả; thành viên chỉ sửa hồ sơ được liên kết với tài khoản của mình. */
    public function update(User $user, Member $member): bool
    {
        return $user->can('member.manage')
            || ($user->can('member.update-self') && $user->member_id === $member->id);
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->can('member.manage');
    }

    public function viewPrivate(User $user, Member $member): bool
    {
        return $user->isActive() && MemberPrivacy::canSeePrivate($user, $member);
    }

    public function viewHistory(User $user, Member $member): bool
    {
        return $user->can('member.history');
    }

    public function link(User $user, Member $member): bool
    {
        return $user->can('member.manage');
    }
}
