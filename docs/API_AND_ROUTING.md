# API_AND_ROUTING (bản một dòng họ)

Ứng dụng Blade; endpoint JSON chỉ là nội bộ (session + CSRF). Mọi route nằm sau `auth` trừ phần công khai. Tên route: `<module>.<action>`.

| Nhóm | Route |
|---|---|
| Công khai | `GET /login`, `POST /login` (throttle 5/phút), `POST /logout`, quên/đặt lại mật khẩu, `GET/POST /invitations/{token}`, `GET /up` |
| Dashboard | `GET /` |
| Thành viên | `resource /members` (uuid), `GET /members/{m}/history`, `POST /members/{m}/avatar`, import: `GET /members/import`, `POST /members/import/preview`, `POST /members/import`, `GET /members/import/template` |
| Quan hệ | `POST /members/{m}/families`, `PUT/DELETE /families/{f}`, `POST /families/{f}/children`, `DELETE /families/{f}/children/{c}` |
| Cây | `GET /tree`, `GET /tree/data?root&depth&direction`, `GET /tree/search?q=` (S4: chỉ chiều hậu duệ, `depth` 0–8; mọi thành viên xem được; `/members/search` dành cho quản trị khi gắn quan hệ) |
| Sự kiện | `resource /events`, `GET /events/calendar`, `POST/DELETE /events/{e}/register`, `GET /events/{e}/participants` |
| Quỹ (S6) | `GET /fund`, `PUT /fund/settings`, `resource /fund/transactions` (edit/update/destroy chỉ với nháp), `POST …/{t}/confirm`, `POST …/{t}/reverse`, `GET /fund/reports`, `GET /fund/reports/export` (xlsx), `/fund/categories` (index, store, update, destroy – chỉ quản trị). Chưa có đóng góp/cam kết. |
| Thư viện (S7) | `resource /library` (uuid; không đổi tệp sau khi tải), `GET /library/{i}/file` (xem, có kiểm quyền), `GET /library/{i}/download` (theo `allow_download`). Không có albums/thumb riêng. |
| Tin tức (S7) | `resource /posts` (nháp → đăng, thông báo ghim), `POST /posts/{p}/publish`, `POST /posts/{p}/unpublish`, `POST /posts/read-all`; đã đọc theo từng người (`post_reads`). Không có categories/announcements riêng. |
| Người dùng | `GET /users`, `POST /users/invite`, `PATCH /users/{u}/role`, `POST /users/{u}/disable`, `DELETE /invitations/{i}` |
| Khác | `GET /audit-logs`, `GET/PUT /settings`, `GET/PUT /profile`, `PUT /profile/password` |

Quy ước: 403 = đủ đăng nhập nhưng thiếu quyền; 404 = không tồn tại; 422 = validate; 429 = rate limit. Sắp xếp/lọc qua query string có whitelist cột. Trường bị ẩn theo quyền **không xuất hiện** trong JSON.

## Thông báo (chuông)
| Method | URL | Mô tả |
|---|---|---|
| GET | `/notifications` | Danh sách thông báo của tôi (phân trang 20) |
| POST | `/notifications/{uuid}/read` | Đánh dấu đã đọc và chuyển tới nội dung liên quan |
| POST | `/notifications/read-all` | Đánh dấu tất cả đã đọc |
Lệnh: `php artisan reminders:send` (lịch 07:00 hằng ngày).

## Cài đặt dòng họ

| Phương thức | Đường dẫn | Quyền |
|---|---|---|
| GET | /settings/clan | settings.manage |
| PUT | /settings/clan | settings.manage |

## Số điện thoại và ảnh đại diện

| Phương thức | Đường dẫn | Quyền |
|---|---|---|
| POST | /users/{user}/password-link | user.manage |
| GET, POST | /password-link/{user}/{stamp} | đường dẫn ký số |
| GET, PUT, DELETE | /profile/avatar | đã đăng nhập (chỉ của mình) |
