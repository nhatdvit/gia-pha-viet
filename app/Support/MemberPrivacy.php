<?php

namespace App\Support;

use App\Enums\MemberStatus;
use App\Enums\PrivacyLevel;
use App\Models\Member;
use App\Models\User;

class MemberPrivacy
{
    /**
     * Ai được xem trường riêng tư (SĐT, email, địa chỉ, ngày sinh đầy đủ):
     * quản trị, chính chủ, mọi người nếu đã mất; người còn sống chỉ khi chọn chia sẻ với cả họ và không phải trẻ vị thành niên.
     */
    public static function canSeePrivate(User $user, Member $member): bool
    {
        if ($user->can('member.view-private') || $user->member_id === $member->id) {
            return true;
        }
        if ($member->status === MemberStatus::Deceased) {
            return true;
        }

        return $member->privacy_level === PrivacyLevel::Clan && ! $member->isMinor();
    }
}
