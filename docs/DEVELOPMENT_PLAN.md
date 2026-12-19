# DEVELOPMENT_PLAN (bản một dòng họ)

Sprint ~2 tuần. Thu gọn từ 12 sprint (SaaS) xuống **7 sprint**.

| Sprint | Nội dung | Kết quả kiểm chứng |
|---|---|---|
| S0 ✔ | Laravel 13 + Docker + Bootstrap/Alpine + token màu | `docker compose up` chạy, test mẫu xanh |
| S1 ✔ | Layout đầy đủ; Auth + lời mời + 2 vai trò + Policy nền + nhật ký; thay migration `users` mặc định | Test: khách/member/admin; luôn còn ≥ 1 admin |
| S2 ✔ | Thành viên (CRUD, tìm không dấu, lọc, hồ sơ, riêng tư, lịch sử) | Test + không N+1 |
| S3 ✔ | Quan hệ gia đình + `GenealogyService` + hồ sơ hiển thị quan hệ | Test tái hôn/nuôi/thiếu cha mẹ/chống vòng |
| S4 ✔ | Cây gia phả D3 + import Excel | 5.000 người mượt; import báo lỗi từng dòng |
| S5 ✔ | Sự kiện & lịch giỗ âm lịch + dashboard | Test lịch âm |
| S6 ✔ | Quỹ họ (sổ bất biến, báo cáo, xuất file) | Trigger + test bất biến |
| S7 ✔ | Thư viện + tin tức/thông báo + hardening (security, CI, backup) | Test upload, XSS; tài liệu triển khai |
| Sau | PDF gia phả, email nhắc giỗ, 2FA | |

## Kiểm thử
PHPUnit trên MySQL thật. Mỗi module: test phân quyền (khách → chuyển đăng nhập, member → 403 với thao tác quản trị, admin → được), test nghiệp vụ, test đếm query ở danh sách chính.

## Rủi ro chính
| Rủi ro | Giảm thiểu |
|---|---|
| Dữ liệu gia phả sai (vòng, trùng người, thế hệ lệch) | Validate ở service, cảnh báo trùng, lịch sử, soft delete |
| Cây lớn chậm | Tải nhánh, giới hạn độ sâu, đo ở S4, đường lui canvas |
| Lịch âm sai (nhuận, ngày 30) | Thuật toán chuẩn + test đối chiếu + cho chỉnh tay |
| Sửa số liệu quỹ | Append-only + trigger + nhật ký |
| Upload độc hại / lộ file | MIME thật, whitelist, disk private, stream có quyền |
| XSS rich text | Sanitize server + CSP |
| Lộ thông tin cá nhân người còn sống | `privacy_level`, lọc trường ở serializer; lưu ý Nghị định 13/2023/NĐ-CP |
| Mất dữ liệu | Sao lưu DB + file hằng ngày, thử khôi phục |
| Lệch môi trường Windows ↔ Linux | Docker là chuẩn |

## Giả định đã chốt
Một nhà họ/một chi; 2 vai trò; đăng nhập chỉ qua lời mời; tiếng Việt; phụ hệ là cách hiển thị mặc định (dữ liệu trung lập); thư mục `C:\dev\nha-ho`, dev bằng Docker. Còn cần bạn cho biết sau: nơi hosting/tên miền, dịch vụ gửi email, số thành viên dự kiến.
