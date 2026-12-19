# USER_ROLES_PERMISSIONS (2 vai trò)

Vai trò: `users.role` ∈ `admin | member`. Khách chưa đăng nhập không xem được gì (trừ trang đăng nhập, nhận lời mời). Kiểm tra bằng Policy/Gate ở backend; ma trận khai báo một chỗ ở `config/permissions.php` để Policy, giao diện và test dùng chung.

| Khả năng | Quản trị | Thành viên |
|---|---|---|
| Xem cây gia phả, danh sách, hồ sơ | ✔ | ✔ (trường riêng tư của người còn sống bị ẩn) |
| Thêm/sửa/xóa thành viên, quan hệ, import Excel | ✔ | ✖ |
| Sửa hồ sơ của chính mình (liên hệ, ảnh, tiểu sử) | ✔ | ✔ |
| Xem liên hệ/địa chỉ/ngày sinh đầy đủ người còn sống | ✔ | chỉ của mình |
| Xem lịch sử chỉnh sửa | ✔ | ✖ |
| Tạo/sửa sự kiện | ✔ | ✖ |
| Xem sự kiện, đăng ký tham gia | ✔ | ✔ |
| Quỹ: xem tổng quan/báo cáo | ✔ | ✔ nếu bật `fund_visible_to_members` |
| Quỹ: tạo, xác nhận, đảo giao dịch, xuất file | ✔ | ✖ |
| Sửa/xóa giao dịch đã xác nhận | ✖ không ai | ✖ |
| Thư viện: xem/tải theo `visibility`, `allow_download` | ✔ | ✔ |
| Thư viện: upload/sửa/xóa | ✔ | ✖ |
| Bài viết, thông báo: đăng/sửa | ✔ | ✖ |
| Đọc tin, đánh dấu đã đọc | ✔ | ✔ |
| Mời người dùng, đổi vai trò, vô hiệu tài khoản | ✔ | ✖ |
| Xem nhật ký hoạt động | ✔ | ✖ |

## Quy tắc
1. Không thể tự đổi vai trò của chính mình; luôn còn ≥ 1 quản trị đang hoạt động.
2. Tài khoản `disabled` bị chặn ngay ở mỗi request.
3. Xác nhận giao dịch quỹ: người xác nhận **khác** người tạo (bật/tắt trong cài đặt; mặc định bật khi có từ 2 quản trị trở lên).
4. Ẩn nút trên giao diện chỉ để tiện dùng; mọi quyền được kiểm lại ở backend.
5. Nhận lời mời: token băm, hết hạn sau 7 ngày, dùng một lần.
