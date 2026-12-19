# CLAUDE.md – NHÀ HỌ Digital Family Hub

Website quản lý gia phả **một nhà họ / một chi** (không SaaS, không multi-tenant, không phân quyền theo chi) (Laravel + MySQL 8 + Blade/Bootstrap 5/Alpine). Tài liệu thiết kế nằm ở `docs/` – **đọc trước khi code**. Trả lời/ghi tài liệu bằng tiếng Việt.

## Trạng thái
Phạm vi đã thu gọn (2026-12-12): một nhà họ, 2 vai trò `admin`/`member`, đăng nhập chỉ qua lời mời, đủ module gia phả/sự kiện/quỹ/thư viện/tin tức. S0–S7 xong (auth, lời mời, 2 vai trò, nhật ký, layout mobile-first, thành viên, quan hệ gia đình, cây D3, import Excel, sự kiện + lịch giỗ âm lịch, dashboard). Thư viện, tin tức, hardening xong. Kế tiếp: mục "Sau" (PDF gia phả, email nhắc giỗ, 2FA) hoặc theo yêu cầu (xem `docs/DEVELOPMENT_PLAN.md`). Dự án ở `C:\dev\nha-ho`. Xem thêm `AGENTS.md` (hướng dẫn của Laravel).

## Quy tắc bất biến
1. **Riêng tư mặc định**: mọi route sau `auth` (trừ đăng nhập/lời mời/health); không có `clan_id`/tenant — đừng thêm lại.
2. Kiểm tra quyền ở backend bằng Policy/Gate dựa `config/permissions.php` (`users.role` = `admin|member`); ẩn nút ở UI không phải bảo vệ.
3. Gia phả dùng `members` + `families` + `family_children`; **không** dùng `parent_id`.
4. `fund_transactions` đã `confirmed` là bất biến; sửa sai bằng giao dịch đảo. Tiền là `BIGINT` VND.
5. File upload ở disk private, phục vụ qua controller có kiểm quyền. Không lưu tên file người dùng làm đường dẫn.
6. Mọi input qua Form Request. Rich text phải sanitize. Không `{!! !!}` với dữ liệu người dùng.
7. Thao tác quan trọng ghi `activity_logs`.
8. Không dùng mock data trong code production; dữ liệu demo chỉ ở `DemoSeeder` (local/test).
9. Test dùng MySQL thật (trigger, CTE). Mỗi module có test phân quyền khách/member/admin.

10. **Mobile-first bắt buộc** cho mọi màn hình (mobile/tablet/desktop): đọc `docs/UI_GUIDELINES.md` trước khi viết view; dùng `config/navigation.php`, `<x-page-action>`, `.nh-table-stack`, `.nh-form-actions`; kiểm tra ở 375/768/1280.

## Phong cách
PSR-12 (Laravel Pint), SOLID, controller mỏng, Service cho nghiệp vụ phức tạp, không Repository/abstraction thừa, ít package (xem `SYSTEM_ARCHITECTURE.md §9`). Không dùng AdminLTE/Jetstream/Spatie Permission.
UI: Burgundy `#7A1F2B`, Antique Gold `#B08D4A`, Ivory `#F7F1E3`, Navy `#14213D`; ít gradient; font hỗ trợ tiếng Việt.

## Quy trình làm việc
Đọc code hiện có → test trước/cùng → cài đặt → chạy toàn bộ test → cập nhật `docs/` + `CHANGELOG.md` → báo cáo (file đổi, chức năng, kết quả test, tồn đọng). Không ghi đè/xóa code có sẵn, không đổi cấu hình môi trường khi chưa phân tích. Gặp lỗi: tìm nguyên nhân trước khi sửa. Không đánh dấu hoàn thành khi chưa test.

## Môi trường (đã kiểm tra 2026-12-12)
Windows 11, PowerShell. Chạy mọi lệnh PHP/Composer/artisan **trong container** (`docker compose exec app …`): Laravel 13 cần PHP ≥ 8.4.1, host chỉ có 8.3. Ghi file không BOM.

## Lệnh (sẽ cập nhật sau Sprint 0)
`docker compose up -d` · `docker compose exec app php artisan test` · `docker compose exec app ./vendor/bin/pint` · `npm run build` (chạy trên host, không phải container)
