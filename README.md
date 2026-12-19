# NHÀ HỌ – Digital Family Hub

Website riêng tư cho **một nhà họ**: gia phả tương tác, thành viên, sự kiện & lịch giỗ, quỹ họ, thư viện, tin tức. Hai vai trò (quản trị / thành viên), đăng nhập qua lời mời.

**Stack**: PHP 8.3 · Laravel · MySQL 8 · Blade · Bootstrap 5 · Alpine.js · D3.js · Chart.js · Docker (Nginx + PHP-FPM + Redis).

## Trạng thái
Sprint 0–2 xong: khung Laravel 13 + Docker, đăng nhập, lời mời, 2 vai trò, nhật ký, layout mobile-first, quản lý thành viên. Kế tiếp: quan hệ gia đình và cây gia phả. Xem `docs/CHANGELOG.md`.

## Tài liệu (`docs/`)
| Tài liệu | Nội dung |
|---|---|
| BUSINESS_REQUIREMENTS | Yêu cầu nghiệp vụ, DoD chung |
| SYSTEM_ARCHITECTURE | Kiến trúc, ADR, cô lập tenant |
| DATABASE_DESIGN / ERD | Thiết kế CSDL, sơ đồ |
| USER_ROLES_PERMISSIONS | Vai trò & ma trận quyền |
| MODULE_SPECIFICATION | Đặc tả & DoD từng module |
| DEVELOPMENT_PLAN | Sprint, backlog, rủi ro, câu hỏi mở |
| API_AND_ROUTING | Bản đồ route |
| DEPLOYMENT_GUIDE | Docker, vận hành |
| UI_GUIDELINES | Chuẩn giao diện mobile-first |
| CHANGELOG | Lịch sử thay đổi |

## Chạy dự án
Xem `docs/DEPLOYMENT_GUIDE.md §0` (cần Docker Desktop). Web: http://localhost:8080.
