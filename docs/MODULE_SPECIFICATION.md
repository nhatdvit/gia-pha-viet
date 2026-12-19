# MODULE_SPECIFICATION (bản một dòng họ)

DoD chung ở `BUSINESS_REQUIREMENTS.md §6`; **mọi màn hình phải đạt `UI_GUIDELINES.md` (mobile/tablet/desktop)**; dưới đây là phần riêng.

- **M0 Nền tảng**: layout (sidebar navy, topbar, toast, modal xác nhận, empty/loading), đăng nhập, lời mời, vai trò, `config/permissions.php`, Policy nền, nhật ký hoạt động. *DoD*: mời → nhận lời mời → đăng nhập; khách bị chặn mọi trang; member bị chặn thao tác admin (test).
- **M1 Gia phả & thành viên**: CRUD thành viên (ngày mờ, âm lịch, ảnh, riêng tư), `GenealogyService` (thêm vợ/chồng, thêm con, đổi cha mẹ, kết thúc hôn nhân, chống vòng/ngày/thế hệ, CTE tổ tiên-hậu duệ), cây D3, tìm kiếm không dấu, import Excel, lịch sử. *Test*: tái hôn, con nuôi, thiếu cha mẹ, chống vòng, lọc trường riêng tư, tìm "nguyen" ra "Nguyễn", import lỗi từng dòng, đếm query. *DoD*: cây 5.000 người tải nhánh < 1 s; không lộ trường riêng tư.
- **M2 Sự kiện & lịch giỗ**: `LunarCalendar` (âm↔dương, tháng nhuận, test đối chiếu bảng), giỗ tự sinh từ ngày mất, đăng ký, nhắc qua scheduler. *Test*: giỗ tháng nhuận/ngày 30, sức chứa, hạn đăng ký.
- **M3 Quỹ**: `FundLedgerService` (tạo nháp, xác nhận, đảo, số dư; khóa dòng khi sinh số phiếu), báo cáo, xuất Excel/PDF. *Test*: không sửa/xóa bản ghi đã xác nhận (Eloquent, query builder và trigger DB), đảo một lần, số dư đúng, người xác nhận ≠ người tạo.
- **M4 Thư viện**: upload an toàn (MIME thật, whitelist, tên ngẫu nhiên, giới hạn), thumbnail, stream có kiểm quyền. *Test*: URL trực tiếp vào storage bị chặn, file giả đuôi bị từ chối, khách không tải được.
- **M5 Tin tức**: bài viết (sanitize), danh mục, thông báo + đã đọc. *Test*: payload XSS bị loại; đã đọc theo từng user.
- **M6 Dashboard**: `GROUP BY` trong DB, cache ngắn, test số liệu và không N+1.

## UX cây gia phả
Nút người: ảnh nhỏ, tên, năm sinh–mất, màu theo giới tính, biểu tượng người đã mất. Vợ/chồng nối đường đôi, tái hôn có nhãn thứ tự; con nuôi nét đứt. Nhấp mở panel, nhấp đúp đặt làm gốc; phím `+/−`, mũi tên, `/` để tìm; pinch-zoom trên cảm ứng; trạng thái đang tải/trống rõ ràng.
