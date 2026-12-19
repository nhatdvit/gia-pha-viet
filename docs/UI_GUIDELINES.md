# UI_GUIDELINES – Mobile-first (bắt buộc cho mọi module)

Mục tiêu: dùng thoải mái bằng **một tay trên điện thoại**, gọn trên tablet, đầy đủ trên desktop. Người dùng chính (con cháu, người lớn tuổi) thường mở bằng điện thoại → thiết kế mobile **trước**, rồi mở rộng lên.

## 1. Mốc màn hình
| Thiết bị | Rộng | Điều hướng | Bố cục |
|---|---|---|---|
| Mobile | < 768px | **Thanh tab dưới** (tối đa 4 mục chính + "Thêm" mở bottom sheet lưới ứng dụng) | 1 cột, danh sách **dòng kiểu app** (`.nh-list`), nút chính dạng **FAB** |
| Tablet | 768–991px | **Thanh biểu tượng bên trái** (76px, như iPad), không có thanh tab dưới | Danh sách 2 cột (`.nh-list--cols`), nội dung tối đa 960px, form 2 cột |
| Desktop | ≥ 992px | Sidebar navy cố định | Bảng đầy đủ, nút hành động ở đầu trang |

Bootstrap: dùng `md` (768) làm ranh giới mobile/tablet và `lg` (992) làm ranh giới tablet/desktop.

## 2. Quy tắc bắt buộc
1. **Chạm ≥ 44×44px** cho mọi nút/liên kết/ô nhập (đã áp CSS toàn cục; không tự thu nhỏ). Khoảng cách giữa hai mục bấm ≥ 8px.
2. **Cỡ chữ ô nhập ≥ 16px** (tránh iOS tự phóng to). Nhãn luôn nằm **trên** ô nhập, không dùng placeholder thay nhãn.
3. **Không cuộn ngang** ở bất kỳ trang nào (trừ vùng cây gia phả/bảng đặc biệt có chủ ý). Kiểm tra ở 375px.
4. **Bảng → thẻ** trên mobile: dùng class `nh-table-stack` + `data-label` ở mỗi `<td>`; ô hành động thêm class `nh-actions`. Không bọc `table-responsive` cho bảng này.
5. **Hành động chính của trang** dùng component `<x-page-action>`: nút trên đầu trang (≥ md) và **FAB** góc dưới phải (mobile), không để nút chính nằm cuối trang dài.
6. **Form**: 1 cột trên mobile, 2 cột từ md; nhóm trường theo khối có tiêu đề; thanh nút Lưu/Hủy **dính đáy màn hình** (`nh-form-actions`) trên mobile; dùng đúng `type`/`inputmode`/`autocomplete` (`tel`, `email`, `numeric`) để mở đúng bàn phím.
7. **Bộ lọc**: trên mobile thu vào nút "Lọc" mở khung trượt (`collapse`); ô tìm kiếm luôn hiện, rộng hết chiều ngang.
8. **Modal xác nhận** là **bottom sheet** trên mobile (đã có sẵn qua `data-confirm`); modal nhập liệu dài dùng `modal-fullscreen-md-down`.
9. **Toast** hiện **phía dưới, trên thanh tab** ở mobile; góc trên phải ở desktop.
10. **Trang chi tiết** có mũi tên **quay lại** ở đầu (`@section('back')`), thông tin xếp theo thẻ có thể đọc lướt, hành động phụ trong menu ba chấm.
11. **Hiển thị trạng thái**: luôn có trạng thái đang tải, rỗng (`<x-empty-state>`) và lỗi; nút gửi form chuyển sang trạng thái "đang xử lý" để tránh bấm đúp.
12. **An toàn vùng tai thỏ**: dùng `env(safe-area-inset-*)` cho thanh dưới/FAB (đã có trong CSS nền).
13. **Hiệu năng mobile**: ảnh có `loading="lazy"` và kích thước cố định; danh sách phân trang (không tải hết); không tải thư viện JS nặng ở trang không cần (D3 chỉ nạp ở trang cây).
14. **Nội dung tiếng Việt**: không cắt chữ bằng `text-overflow` ở tên người; cho xuống dòng.

## 3. Thành phần dùng chung
| Thành phần | Dùng thế nào |
|---|---|
| `config/navigation.php` | Một danh sách điều hướng cho sidebar, thanh tab dưới và menu trượt. Thêm module = thêm một dòng (`primary => true` nếu muốn lên thanh tab dưới, tối đa 4) |
| `layouts/app` | `@section('page-title')`, `@section('back')` (URL quay lại), `@section('content')` |
| `<x-page-action href label icon>` | Nút hành động chính (header + FAB) |
| `<x-empty-state title text>` | Trạng thái rỗng |
| `.nh-table-stack` | Bảng thành thẻ trên mobile |
| `.nh-form-actions` | Thanh nút dính đáy cho form |
| `.nh-filter` + nút `data-bs-toggle="collapse"` | Bộ lọc thu gọn |
| `data-confirm="..."` trên `<form>` | Modal xác nhận/bottom sheet |
| Sự kiện `toast` | `window.dispatchEvent(new CustomEvent('toast', {detail:{message, type}}))` |

## 4. Checklist cho mỗi màn hình (thêm vào DoD)
- [ ] Mở ở **375×812**, **768×1024**, **1280×800**: không cuộn ngang, không chữ bị cắt/đè.
- [ ] Mọi nút/ô nhập ≥ 44px chiều cao; thao tác chính với tới được bằng ngón cái.
- [ ] Bảng có dạng thẻ trên mobile; form 1 cột và có thanh nút dính đáy.
- [ ] Có trạng thái rỗng/đang tải/lỗi; có nút quay lại ở trang con.
- [ ] Test tự động kiểm tra markup responsive chính (`data-label`, `nh-table-stack`, `x-page-action`) khi có thể.

## 5. Màn hình đặc biệt: cây gia phả (S4)
Mobile: mặc định xem **theo nhánh** (chọn người gốc, mở 2–3 đời), pinch-zoom + kéo một ngón, nút +/−/"về gốc" cố định dưới trái, thanh tìm kiếm trên cùng, chạm một nút mở **bottom sheet** hồ sơ tóm tắt (thay vì panel bên); tablet: panel bên phải thu được; desktop: panel cố định + minimap.

## 6. Giao diện kiểu ứng dụng (mobile + tablet)
Mục tiêu: thao tác như app cài trên máy, không như website thu nhỏ.
- **Cài như app (PWA)**: `public/manifest.webmanifest` + icon (`images/icon*.png|svg`), `display: standalone`, theme-color navy; thêm vào màn hình chính để chạy toàn màn hình. Không có service worker (site riêng tư, không cache trang đã đăng nhập).
- **Khung**: app bar trên (tiêu đề, nút **quay lại** tròn ở trang con, avatar tài khoản); mobile: thanh tab dưới có vạch vàng ở tab đang mở; nút **Thêm** mở bottom sheet lưới biểu tượng + tài khoản + đăng xuất; tablet: thanh biểu tượng bên trái.
- **Danh sách**: dùng `.nh-list` > `a.nh-list__row` (avatar/icon, `.nh-list__main` gồm `__title` + `__sub`, `__meta`, `__chev`) cho thành viên, giao dịch quỹ, tin tức, thư viện, nhật ký. Bảng chỉ dùng từ desktop (`d-none d-lg-block`); bảng có thao tác sửa tại chỗ (Người dùng) vẫn dùng `.nh-table-stack`.
- **Chuyển mục con**: `.nh-segment` (điều khiển phân đoạn, cuộn ngang được) thay cho nhóm nút (Sự kiện, Quỹ).
- **Tìm + lọc**: `.nh-searchbar` (dính đầu trang trên mobile, ô tìm dạng viên thuốc) + nút lọc mở **bottom sheet** (`.offcanvas-bottom.nh-sheet`).
- **Trang chi tiết**: khối đầu `nh-hero-card` căn giữa + dải nút hành động, các thẻ thông tin bên dưới; hành động chính của biểu mẫu dính đáy (`.nh-form-actions`).
- **Cảm giác chạm**: nút/hàng nhún nhẹ khi ấn (`:active`), không highlight xanh, chuyển trang mờ dần (View Transitions), `overscroll` không kéo nảy, safe-area cho tai thỏ.
- Kiểm tra ở 375, 820 (tablet) và 1280.

## Bảng màu di sản

Chỉ dùng token trong `resources/scss/app.scss`: `$ivory` (nền), `$burgundy` / `$lacquer` (đỏ đô), `$gold` (vàng đồng cổ), `$champagne` (chữ trên nền đỏ), `$brown` (nâu trầm). Không thêm vàng tươi hay đỏ tươi (ngoại lệ: ngày nghỉ lễ trên lịch).
