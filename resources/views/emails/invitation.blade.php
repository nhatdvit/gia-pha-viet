<!DOCTYPE html>
<html lang="vi">
<body style="font-family: Arial, sans-serif; color: #2b2623; background: #f7f1e3; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background: #fffdf7; border: 1px solid #d9c9a3; padding: 28px;">
        <h2 style="color: #7a1f2b; margin-top: 0;">{{ config('app.name') }}</h2>
        <p>Chào bạn,</p>
        <p><strong>{{ $inviter->name }}</strong> mời bạn tham gia trang gia phả với vai trò <strong>{{ $invitation->role->label() }}</strong>.</p>
        <p style="margin: 28px 0;">
            <a href="{{ $url }}" style="background: #7a1f2b; color: #fff; padding: 12px 22px; text-decoration: none; border-radius: 6px;">Nhận lời mời</a>
        </p>
        <p style="font-size: 13px; color: #6b6258;">Liên kết có hiệu lực đến {{ $invitation->expires_at->format('H:i d/m/Y') }} và chỉ dùng được một lần. Nếu bạn không mong đợi email này, hãy bỏ qua.</p>
    </div>
</body>
</html>
