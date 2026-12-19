# DEPLOYMENT – triển khai, sao lưu, bảo mật

## Chuẩn bị
- Máy chủ Linux có Docker; domain + HTTPS (reverse proxy/Let's Encrypt). Ứng dụng đặt sau HTTPS để cookie `Secure` và HSTS hoạt động.
- `.env` production: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, mật khẩu DB mạnh, cấu hình mail thật.
- **MySQL**: quỹ họ dùng trigger. Chạy MySQL với `--log-bin-trust-function-creators=1` (như `docker-compose.yml`) hoặc cấp quyền SUPER cho user migrate.
- Lần đầu: `php artisan migrate --force`, `php artisan storage:link` **không cần** (file thư viện nằm ở disk private, phục vụ qua controller), `npm run build`, `php artisan config:cache route:cache view:cache`.
- Scheduler/queue: chạy các container `scheduler` và `queue` như trong compose.

## Sao lưu / khôi phục
- `scripts/backup.sh` (cron hằng ngày): dump DB (kèm trigger) + tar `storage/app/private`; giữ 14 bản. Nên sao chép ra nơi khác máy chủ (rclone/rsync).
- Khôi phục: `gunzip -c db-….sql.gz | docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'`, rồi `tar -xzf files-….tar.gz -C storage/app`.
- **Thử khôi phục** vào môi trường tạm ít nhất mỗi quý; bản sao lưu chưa thử khôi phục coi như chưa có.

## Bảo mật đã có
- Mọi route sau đăng nhập, vai trò kiểm ở backend (Gate), đăng nhập chỉ qua lời mời, throttle đăng nhập và các thao tác nhạy cảm.
- Header: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS (khi HTTPS), CSP chặt ngoài môi trường local (script chỉ `self` + `unsafe-eval` cho Alpine; không có script inline).
- Upload: whitelist PDF/JPG/PNG/WebP, kiểm MIME theo nội dung thật, ≤ 20 MB, tên lưu do hệ thống sinh, disk private, phục vụ qua controller kèm `nosniff` + CSP `sandbox`; SVG/HTML bị từ chối.
- Bài viết/thông báo là văn bản thuần, luôn qua `e()` (không có rich text → không có vector XSS). Nếu sau này thêm rich text phải sanitize phía server.
- Quỹ: trigger DB + model chặn sửa/xóa phiếu đã xác nhận.

## CI
`.github/workflows/ci.yml`: Pint, PHPUnit trên MySQL 8, `npm run build`, `composer audit`.
