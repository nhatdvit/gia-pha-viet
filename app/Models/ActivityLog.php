<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    /** Nhãn hiển thị cho từng sự kiện. */
    public const EVENTS = [
        'auth.login' => 'Đăng nhập',
        'auth.password_changed' => 'Đổi mật khẩu',
        'auth.password_reset' => 'Đặt lại mật khẩu',
        'user.invited' => 'Mời người dùng',
        'user.invitation_accepted' => 'Chấp nhận lời mời',
        'user.invitation_revoked' => 'Thu hồi lời mời',
        'user.role_changed' => 'Đổi vai trò',
        'user.disabled' => 'Vô hiệu tài khoản',
        'user.enabled' => 'Kích hoạt tài khoản',
        'profile.updated' => 'Cập nhật hồ sơ tài khoản',
        'member.created' => 'Thêm thành viên',
        'member.updated' => 'Sửa thành viên',
        'member.deleted' => 'Xóa thành viên',
        'member.user_linked' => 'Liên kết tài khoản với hồ sơ',
        'member.user_unlinked' => 'Gỡ liên kết tài khoản',
        'member.imported' => 'Nhập thành viên từ Excel',
        'library.uploaded' => 'Tải tư liệu lên',
        'library.updated' => 'Sửa tư liệu',
        'library.deleted' => 'Xóa tư liệu',
        'settings.clan_updated' => 'Sửa thông tin dòng họ',
        'profile.avatar_updated' => 'Đổi ảnh đại diện',
        'profile.avatar_removed' => 'Xóa ảnh đại diện',
        'user.password_link_created' => 'Cấp đường dẫn đặt mật khẩu',
        'post.created' => 'Tạo bài viết',
        'post.updated' => 'Sửa bài viết',
        'post.deleted' => 'Xóa bài viết',
        'post.published' => 'Đăng bài viết',
        'post.unpublished' => 'Gỡ bài viết',
        'fund.category_created' => 'Thêm danh mục quỹ',
        'fund.category_updated' => 'Sửa danh mục quỹ',
        'fund.category_deleted' => 'Xóa danh mục quỹ',
        'fund.created' => 'Tạo giao dịch quỹ (nháp)',
        'fund.updated' => 'Sửa giao dịch quỹ (nháp)',
        'fund.deleted' => 'Xóa giao dịch quỹ (nháp)',
        'fund.confirmed' => 'Xác nhận giao dịch quỹ',
        'fund.reversal_created' => 'Tạo phiếu đảo quỹ',
        'fund.settings_updated' => 'Đổi cài đặt quỹ',
        'event.created' => 'Tạo sự kiện',
        'event.updated' => 'Sửa sự kiện',
        'event.deleted' => 'Xóa sự kiện',
        'relation.spouse_added' => 'Thêm vợ/chồng',
        'relation.parents_added' => 'Thêm cha mẹ',
        'relation.child_added' => 'Thêm con',
        'relation.child_removed' => 'Gỡ liên kết con',
        'relation.family_updated' => 'Sửa thông tin hôn nhân',
        'relation.family_deleted' => 'Xóa gia đình',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    public function subjectLabel(): string
    {
        return $this->subject_type
            ? class_basename($this->subject_type).' #'.$this->subject_id
            : '—';
    }
}
