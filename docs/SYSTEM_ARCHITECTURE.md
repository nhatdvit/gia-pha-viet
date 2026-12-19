# SYSTEM_ARCHITECTURE (bản một dòng họ)

## 1. Tổng quan
Monolith Laravel 13 (PHP 8.4), MySQL 8, Blade + Bootstrap 5 + Alpine.js, D3 cho cây, Chart.js cho biểu đồ. Docker: Nginx + PHP-FPM + MySQL + Redis (+ queue, scheduler, Mailpit lúc dev).

```
Trình duyệt ─► Nginx ─► PHP-FPM (Laravel) ─► MySQL 8
                              ├─► Redis (cache, session, queue)
                              └─► storage/app/private (file upload)
```

## 2. Quyết định (ADR)
| # | Quyết định | Lý do |
|---|---|---|
| 1 | **Không multi-tenant**: không `clan_id`, không scope, không subdomain | Chỉ một nhà họ; giảm hẳn độ phức tạp. Nếu sau này cần nhiều họ: triển khai thêm một bản cài riêng (mỗi họ một instance) |
| 2 | Phân quyền **2 vai trò** `admin` / `member` lưu ở `users.role`, kiểm bằng Policy | Đơn giản, đủ dùng; không Spatie Permission |
| 3 | Đăng nhập chỉ qua **lời mời**; toàn site yêu cầu đăng nhập (mặc định riêng tư) | Yêu cầu riêng tư |
| 4 | Gia phả = `members` + `families` + `family_children` | Tái hôn, con nuôi, thiếu cha/mẹ |
| 5 | Quỹ **append-only** (nháp → xác nhận → chỉ đảo) | Chống sửa số liệu |
| 6 | File ở disk private, tải qua controller kiểm đăng nhập/quyền | Không lộ URL trực tiếp |
| 7 | Ngày giỗ lưu theo âm lịch, tự cài thuật toán đổi âm–dương | Đặc thù Việt Nam, không cần package |
| 8 | Docker bắt buộc cho dev (Laravel 13 cần PHP ≥ 8.4.1, host chỉ có 8.3) | Đồng nhất môi trường |

## 3. Phân lớp
```
app/Models        Eloquent (SoftDeletes ở dữ liệu người nhập)
app/Http/Controllers   mỏng
app/Http/Requests      Form Request
app/Policies           MemberPolicy, FundTransactionPolicy, …
app/Services           GenealogyService, FundLedgerService, MemberImportService, EventCalendarService
app/Support            LunarCalendar, VietnameseText (bỏ dấu), ActivityLogger
app/Enums              UserRole, MemberStatus, RelationKind, …
```
Không Repository, không abstraction thừa.

## 4. Bảo mật nền tảng
- Middleware `auth` cho toàn bộ route (trừ login/lời mời/health). Tài khoản `disabled` bị chặn ở mỗi request.
- Policy kiểm tra vai trò + trạng thái đối tượng (ví dụ giao dịch đã xác nhận).
- Lọc trường theo quyền người xem ở API Resource (SĐT/địa chỉ người còn sống…).
- Upload: kiểm MIME thật, whitelist đuôi, đổi tên ngẫu nhiên, giới hạn dung lượng; phục vụ bằng `X-Accel-Redirect` ở production.
- Rich text qua HTMLPurifier. CSP & security headers. Rate limit đăng nhập/import/upload.
- Nhật ký: bảng `activity_logs` chỉ thêm.

## 5. Cây gia phả
`GET /tree/data?root=&depth=&direction=` trả JSON phẳng; truy vấn tổ tiên/hậu duệ bằng recursive CTE giới hạn độ sâu; D3 (`d3-zoom`) dựng SVG; tải nhánh khi mở rộng; vợ/chồng vẽ cạnh nhau, tái hôn nhiều đơn vị; con nuôi nét đứt; panel chi tiết, tìm kiếm, minimap, hỗ trợ cảm ứng.

## 6. Package dự kiến (chốt khi tới sprint liên quan)
`phpoffice/phpspreadsheet` (Excel), `barryvdh/laravel-dompdf` (PDF), `mews/purifier` (sanitize), GD/Intervention (thumbnail). Không dùng: Jetstream, Livewire, AdminLTE, Spatie Permission.
