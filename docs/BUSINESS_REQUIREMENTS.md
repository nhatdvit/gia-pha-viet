# BUSINESS_REQUIREMENTS – NHÀ HỌ (bản một dòng họ)

> Phạm vi đã thu gọn (2026-12-12): **một nhà họ / một chi**, không SaaS, không multi-tenant, không chia quyền theo chi. Bản SaaS đa dòng họ cũ được lưu ở thư mục OneDrive `Digital_family_hub\docs` để tham khảo nếu sau này mở rộng.

## 1. Mục tiêu
Website riêng tư cho một nhà họ: lưu gia phả, thành viên, lịch giỗ/sự kiện, quỹ họ, ảnh & tài liệu, tin tức/thông báo. Chỉ người được mời mới xem được. Giao diện sang trọng (burgundy / vàng đồng / kem ngà), dùng tốt trên điện thoại.

## 2. Vai trò (chỉ 2)
| Vai trò | Quyền |
|---|---|
| **Quản trị** (`admin`: trưởng họ, thủ quỹ…) | Toàn quyền: thành viên, quan hệ, sự kiện, quỹ, thư viện, bài viết, mời/đổi vai trò người dùng, xem nhật ký |
| **Thành viên** (`member`) | Xem gia phả, sự kiện, tin tức, thư viện; đăng ký tham gia sự kiện; sửa hồ sơ của chính mình; xem tổng quan quỹ (nếu quản trị bật) |

Đăng nhập bằng email, **chỉ qua lời mời** của quản trị (không đăng ký tự do). Mỗi tài khoản có thể liên kết với một hồ sơ trong gia phả. Luôn còn ít nhất 1 quản trị.

## 3. Module và quy tắc

### M1. Gia phả & thành viên (cốt lõi)
- Thành viên: họ tên, tên thường gọi, giới tính, ngày sinh/mất (cho phép chỉ năm hoặc tháng/năm; có thêm ngày âm lịch), quê quán, địa chỉ, ảnh, tiểu sử, thế hệ, liên hệ, tình trạng (còn sống/đã mất/không rõ), nơi an táng.
- Quan hệ: cha, mẹ, vợ/chồng, con ruột, con nuôi, tái hôn, cha/mẹ không rõ. **Không dùng `parent_id`** mà dùng mô hình "gia đình" (xem DATABASE_DESIGN).
- Kiểm tra: không vòng tổ tiên, không tự làm cha mẹ của mình, cảnh báo khi ngày sinh/thế hệ bất hợp lý.
- Cây gia phả tương tác (D3): zoom, kéo thả, thu gọn/mở rộng, tìm kiếm nhảy tới, lọc theo thế hệ, xem tổ tiên/hậu duệ, tải nhánh khi cần.
- Thêm/sửa/xóa mềm, tìm kiếm không dấu, lọc, phân trang, hồ sơ chi tiết, lịch sử chỉnh sửa, import Excel (xem trước, báo lỗi từng dòng).
- Riêng tư: người còn sống chỉ hiện SĐT/địa chỉ/ngày sinh đầy đủ cho quản trị và chính người đó; người đã mất hiện đầy đủ cho cả họ. Người dưới 18 tuổi ẩn liên hệ.
- Xuất PDF gia phả: giai đoạn sau.

### M2. Sự kiện & lịch giỗ
Giỗ tổ, giỗ thành viên (tự sinh từ ngày mất, **tính theo âm lịch**, lặp hằng năm), họp họ, mừng thọ, khuyến học, hoạt động chung. Đăng ký tham gia (số người đi cùng), nhắc trước N ngày (thông báo trong web; email giai đoạn sau).

### M3. Quỹ họ
Khoản thu, khoản chi, đóng góp, danh mục, lịch sử, báo cáo theo kỳ, số dư, xuất Excel/PDF. Giao dịch `nháp → đã xác nhận`; đã xác nhận thì **không sửa/xóa**, sai thì tạo **giao dịch đảo** kèm lý do. Tiền lưu số nguyên VND.

### M4. Thư viện
Album ảnh, video (file nhỏ hoặc liên kết), tài liệu PDF, văn bia, gia phả bản giấy, phân loại theo chủ đề. File lưu riêng tư, chỉ tải khi đã đăng nhập; mỗi mục có thể đặt "mọi thành viên" hoặc "chỉ quản trị"; có tùy chọn cho phép/không cho tải.

### M5. Tin tức & thông báo
Bài viết (danh mục, nháp/đăng), thông báo chung, thông báo sự kiện, trạng thái đã đọc theo người dùng. Nội dung được làm sạch chống XSS.

### M6. Dashboard
Tổng thành viên, số thế hệ, sự kiện sắp tới, thống kê giới tính/thế hệ, hoạt động gần đây, thông báo mới.

## 4. Phi chức năng
- Bảo mật: CSRF, XSS, SQLi, validate bằng Form Request, kiểm quyền ở backend (Policy), upload an toàn, nhật ký thao tác quan trọng, rate limit đăng nhập, không lộ file qua URL trực tiếp.
- Hiệu năng: cây vài nghìn người mượt; không N+1.
- Giao diện: responsive, tiếng Việt, toast, modal xác nhận, trạng thái trống/đang tải.
- Vận hành: Docker, sao lưu DB + file hằng ngày.

## 5. Ngoài phạm vi
Nhiều dòng họ, gói dịch vụ, phân quyền theo chi, thanh toán online, app di động native, đa tiền tệ.

## 6. Definition of Done (mỗi module) – gồm checklist responsive ở `UI_GUIDELINES.md §4`
1. Migration + factory (+ seeder nếu cần). 2. Form Request + Policy. 3. Test chức năng và phân quyền (admin / member / khách chưa đăng nhập). 4. Không N+1. 5. UI có trạng thái trống/lỗi, responsive, xác nhận thao tác nguy hiểm. 6. Ghi nhật ký thao tác quan trọng. 7. Cập nhật docs + CHANGELOG.
