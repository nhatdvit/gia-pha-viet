# DEPLOYMENT_GUIDE

> Trạng thái: Sprint 0 đã tạo `Dockerfile` (php 8.4-fpm), `docker-compose.yml`, `.env.example`, `docker/nginx`, `docker/php`.

## 0. Khởi động dev (Windows, PowerShell)
```powershell
Copy-Item .env.example .env          # rồi đặt mật khẩu DB, WEB_PORT nếu cần
docker compose up -d --build
docker compose exec -u root app chmod -R a+rwX storage bootstrap/cache   # bind mount Windows
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
npm ci && npm run build      # chạy trên HOST (node_modules của Windows không dùng được trong container Linux)
docker compose exec -e ADMIN_EMAIL=you@example.com -e ADMIN_PASSWORD=... app php artisan db:seed --class=AdminSeeder
# Test cần DB riêng (tạo 1 lần):
docker compose exec db mysql -uroot -p<DB_ROOT_PASSWORD> -e "CREATE DATABASE nhaho_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON nhaho_testing.* TO 'nhaho'@'%';"
docker compose exec app php artisan test
```
Web: http://localhost:8080 · Mailpit: http://localhost:8025 · MySQL từ host: cổng 33060.

Ghi chú môi trường: Composer trên host (Laragon) lỗi SSL `curl error 60` vì PHP thiếu CA bundle → đã cài Laravel bằng `docker run composer:2`; nên chạy composer trong container `app`. Khi ghi file cấu hình bằng PowerShell 5.1 nhớ **không BOM** (BOM làm nginx lỗi).

## 1. Dịch vụ Docker Compose (dự kiến)
| Service | Image | Ghi chú |
|---|---|---|
| `app` | build từ `Dockerfile` (php:8.4-fpm) | ext: pdo_mysql, redis, gd, intl, zip, bcmath, opcache, exif |
| `web` | nginx:stable-alpine | `fastcgi_pass app:9000`; chặn truy cập `storage/` và file ẩn; `internal` location cho `X-Accel-Redirect` |
| `db` | mysql:8.0 | volume `db_data`, `utf8mb4`, không public cổng ở production |
| `redis` | redis:7-alpine | cache/session/queue |
| `queue` | cùng image `app` | `php artisan queue:work --tries=3` |
| `scheduler` | cùng image `app` | `php artisan schedule:work` |
| `mailpit` (dev) | axllent/mailpit | bắt email |

## 2. Môi trường
- Dev: `docker compose up -d`, `docker compose exec app composer install`, `php artisan migrate --seed` (seed demo chỉ khi `APP_ENV=local`).
- Production: biến môi trường qua secret manager; `APP_DEBUG=false`; `SESSION_SECURE_COOKIE=true`; HTTPS bắt buộc (reverse proxy/Traefik/Caddy hoặc Nginx + Let's Encrypt); `php artisan config:cache route:cache view:cache`.
- Không commit `.env`; `.env.example` chỉ chứa giá trị mẫu.

## 3. Sao lưu & khôi phục
- DB: `mysqldump --single-transaction` hằng ngày, giữ 14 ngày + hằng tuần 8 tuần; mã hóa và đẩy ra ngoài máy chủ.
- Storage: đồng bộ `storage/app/private` (rsync/restic).
- Diễn tập khôi phục mỗi quý; ghi kết quả vào tài liệu.

## 4. Nâng cấp (zero-downtime cơ bản)
Build image → `php artisan down --retry=60` (hoặc chạy migration tương thích ngược) → `migrate --force` → khởi động lại `queue` → `up`. Migration phá hủy phải theo mẫu 2 bước (thêm → chuyển → xóa).

## 5. Giám sát
`/up` health check, log JSON ra stdout, cảnh báo khi queue backlog / failed_jobs > 0 / dung lượng đĩa > 80%.

## 6. Chạy cục bộ không Docker (dự phòng, Windows/Laragon)
Không khả dụng: Laravel 13 yêu cầu PHP ≥ 8.4.1, Laragon hiện có PHP 8.3.26. Chỉ dùng được sau khi nâng PHP trong Laragon.
