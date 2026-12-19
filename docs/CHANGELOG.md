# CHANGELOG

Định dạng theo [Keep a Changelog](https://keepachangelog.com/vi/1.1.0/).

## [Chưa phát hành]

### 2026-12-19 – Vá bảo mật thư viện
- Nâng Guzzle 8.8.1, Symfony 8.2.2 (13 gói); `composer audit` không còn cảnh báo.

### 2026-12-19 – Banner cổng nhà thờ trên mọi màn
- `partials/hall.blade.php` dùng chung: bản đầy đủ ở Tổng quan, Cây gia phả, đăng nhập/lời mời/đặt mật khẩu; bản thu gọn (mái + bảng tên) ở các màn còn lại, không in ra.
- Bỏ biển hoành phi cũ (`partials/clan-board`); trang đăng nhập chuyển thành banner trên, biểu mẫu dưới.

### 2026-12-19 – Banner cổng nhà thờ theo mẫu
- Thay banner hai rồng bằng cổng nhà thờ (`public/images/hall-gate.webp`, đã xóa chữ in sẵn). Tên họ, chi, phương châm, câu đối là chữ SVG lấy từ Cài đặt dòng họ.
- Ô tìm kiếm trong cây dạng viên thuốc có nút **Tìm kiếm**. Điện thoại cắt bớt cảnh hai bên; bản in cao 48mm.

### 2026-12-19 – Gọn lại bảng tài khoản (trang Người dùng)
- Gộp tên + liên hệ, trạng thái + lần đăng nhập gần nhất; nút thao tác nằm một hàng (tablet: xếp dọc bằng nhau, mobile: chia đôi thẻ).

### 2026-12-19 – Đăng nhập bằng số điện thoại, ảnh đại diện
- Đăng nhập bằng **số điện thoại hoặc email** + mật khẩu (`+84…`, `0…`, có dấu cách/chấm đều nhận; giới hạn thử sai tính chung).
- Mời bằng số điện thoại: hệ thống hiện đường dẫn để quản trị tự gửi. Nút **Cấp lại mật khẩu** tạo đường dẫn ký số, hạn 48 giờ, dùng một lần.
- Trang Tài khoản: tải/xóa **ảnh đại diện** (lưu vào hồ sơ gia phả nếu tài khoản đã liên kết), thêm số điện thoại (đổi số cần mật khẩu). Ảnh chụp điện thoại được xoay đúng chiều theo EXIF.
- Sửa: đổi vai trò ở trang Người dùng dùng `onchange` inline bị CSP chặn trên production.
- Migration `2026_12_19_900001`. Test `PhoneLoginAvatarTest` (+8).

### 2026-12-19 – Banner phả đồ phong cách di sản
- Banner gọn (khoảng nửa chiều cao cũ), nằm chung khung với cây: rồng được lọc màu sang vàng đồng cổ (SVG filter, bỏ cuốn thư đỏ của ảnh gốc), bảng tên sơn son viền vàng đồng cùng kiểu bài vị (dòng "Gia Phả Dòng Họ …" uốn cong, Chi/Cành ở dưới), có vạch chuyển tiếp xuống cây.
- Token màu: `$lacquer`, `$lacquer-deep`, `$champagne`, `$brown` (kèm biến CSS `--nh-*`); bỏ vàng tươi ở menu, hoành phi, bài vị.

### 2026-12-19 – Phong cách gia phả, tên dòng họ cấu hình được
- **Cài đặt dòng họ** (`/settings/clan`, quyền `settings.manage`): họ, chi, cành, quê quán, câu đề từ, câu đối; lưu ở bảng `settings` (khóa `clan_*`), ghi nhật ký `settings.clan_updated`.
- Tiêu đề "Gia Phả Dòng Họ …" hiện ở menu, trang đăng nhập (công khai với người có đường dẫn), Tổng quan (hoành phi + câu đối), biển phả đồ và chân trang in.
- Giao diện: nền giấy dó, menu và thanh tab màu sơn son, viền vàng đồng, tiêu đề mục dạng serif.
- Test: `ClanSettingTest` (+4).

### 2026-12-19 – Lịch kiểu lịch toàn quốc: ngày lễ, màu theo loại, popup
- **Ngày lễ Việt Nam** (`HolidayService`): nghỉ lễ (Tết Dương lịch, Tết Nguyên đán từ Giao thừa đến mùng 4, Giỗ Tổ Hùng Vương 10/3 âm, 30/4, 1/5, 2/9) tô đỏ cả ô và số ngày; lễ/tết truyền thống (Rằm tháng Giêng, Hàn thực, Đoan ngọ, Vu lan, Trung thu, Ông Táo, 8/3, 1/6, 27/7, 20/10, 20/11, Giáng sinh) màu vàng đồng. Chủ nhật số đỏ. Ngày nghỉ bù và ngày nghỉ thêm do Chính phủ công bố từng năm **không** có sẵn.
- **Mỗi loại sự kiện một màu** (`EventType::color()`): giỗ tổ đỏ rượu, giỗ thành viên tím, họp họ xanh dương, mừng thọ hồng, khuyến học xanh lá, hoạt động chung xanh ngọc; có chú giải dưới lịch.
- **Popup chi tiết**: bấm chip trên lưới (desktop/tablet) hoặc dòng trong danh sách ngày (mobile) mở popup (bottom sheet trên điện thoại): loại, ngày, giờ, âm lịch, địa điểm, mô tả, nút "Xem chi tiết". Ô nhiều hơn 3 mục có "+N nữa" mở danh sách cả ngày. Nội dung hiển thị bằng `x-text` (không chèn HTML).
- `DemoSeeder` thêm vài sự kiện mẫu mỗi loại. Test: `HolidayCalendarTest` (+5).

### 2026-12-19 – Lịch tháng trên mobile, sửa avatar
- **Lịch tháng mobile** là lưới 7 cột thu gọn (số dương + ngày âm nhỏ, chấm màu: son = giỗ, navy = sự kiện); chạm một ngày để xem sự kiện của ngày đó bên dưới. Tablet/desktop giữ lưới lớn.
- **Sửa lỗi**: tuần của lịch tháng bị chia sai (ô đầu tiên đứng riêng, các ngày lệch một cột) do tính chỉ số tuần bằng `diffInDays` có dấu; nay dùng bộ đếm. Có test.
- Sửa chữ cái avatar lệch trong bảng "Thêm" (`.nh-avatar-btn` căn giữa, không co).

### 2026-12-19 – Chuông thông báo
- **Chuông** trên thanh tiêu đề (mobile, tablet, desktop) với số chưa đọc; bấm mở trang `/notifications` (danh sách dòng, chấm đỏ chưa đọc, "Đánh dấu đã đọc hết"). Bấm một thông báo → đánh dấu đã đọc và mở nội dung liên quan (chỉ chuyển tới đường dẫn nội bộ).
- Lưu bằng bảng `notifications` của Laravel (kênh database, không gửi email): `App\Notifications\AppNotice` + `App\Services\Notifier` (gửi cho người dùng đang hoạt động, bỏ qua người thực hiện, chống trùng theo khóa).
- **Nguồn thông báo**: đăng bài/thông báo mới; tạo sự kiện; người được mời tham gia (gửi quản trị); **nhắc giỗ/sự kiện** trước 3 ngày và đúng ngày bằng lệnh `reminders:send` (lịch 07:00 hằng ngày qua container scheduler).
- Mỗi người chỉ đọc/đánh dấu thông báo của mình. Test: `NotificationTest` (+8).
- Sửa: `AppServiceProvider` có một khối `Gate::define('fund.view')` lặp với tên lớp bị hỏng (`AppModelsSetting`), đã xóa bản lỗi.
- Cập nhật test markup cũ theo giao diện kiểu app (Quỹ, Thành viên, Tin tức); sửa `MB@if` làm hỏng trang Thư viện.

### 2026-12-18 – Giao diện kiểu ứng dụng (mobile/tablet)
- **PWA**: manifest + icon (192/512/SVG), theme-color, meta iOS; thêm vào màn hình chính chạy standalone.
- **Khung**: app bar mờ kính, nút quay lại tròn; thanh tab dưới có vạch tab đang mở; nút "Thêm" mở bottom sheet lưới biểu tượng + tài khoản + đăng xuất (bỏ menu trượt trái); **tablet** dùng thanh biểu tượng bên trái.
- **Thành phần mới**: `.nh-list`, `.nh-segment`, `.nh-searchbar`, `.nh-sheet`, `.nh-app-grid`, `.nh-hero`/`nh-hero-card`, `.nh-actionbar`.
- **Màn đã chuyển**: Thành viên (dòng + lọc bottom sheet + chip bộ lọc; tablet 2 cột), hồ sơ thành viên (khối đầu giữa), Sự kiện và Quỹ (segmented), Giao dịch quỹ, Tin tức, Thư viện, Nhật ký (danh sách dòng), Tài khoản (nút quay lại).
- Hiệu ứng: nhún khi chạm, chuyển trang mờ dần (View Transitions), tắt highlight chạm.
- Test: `AppShellTest` (+4). Docs: `UI_GUIDELINES.md` §6.

### 2026-12-18 – Cây gia phả theo mẫu phả đồ
- **Biển phả đồ**: dùng ảnh biển cuộn giấy + rồng do chủ dự án cung cấp (`public/images/phado-banner.webp`, nền trong suốt), chữ "PHẢ ĐỒ TỘC {HỌ}" xếp đè lên vùng đỏ theo tỷ lệ (container query), tự ẩn dòng phụ ở màn hẹp. Chủ dự án chịu trách nhiệm bản quyền của ảnh.
- **Thẻ**: bảng trắng ngà viền vàng kép, tên in hoa đậm, **danh hiệu/chức tước** nhỏ phía trên tên; người đã khuất nền sơn son. Số La Mã từng đời bên phải nối bằng đường chấm; nền giấy hoa văn mây.
- **Trường mới `members.title`** ("Danh hiệu / chức tước", ≤ 100 ký tự): chỉ quản trị nhập (thành viên tự sửa hồ sơ không đổi được), hiện ở form, hồ sơ, cây, panel chi tiết; API cây trả thêm `title`.
- **Chế độ gọn (chữ dọc)** cho đời đông người: thẻ hẹp, mỗi từ của tên một dòng.
- **In**: biển thu nhỏ, tùy chọn "ẩn năm sinh người còn sống" (mặc định bật).
- Test: +1 (danh hiệu: quyền, validate, hồ sơ, cây) và cập nhật test tiêu đề. Đã xem 1280 px; chế độ gọn xem trên dữ liệu dev nhỏ.
- Chưa làm: gộp "N người con gái" thành một thẻ, ghi chú "(mất N đời)" giữa các nhánh, rồng/hoa văn tự vẽ.
### 2026-12-18 – Thu/mở sidebar
- Nút ở thanh trên (desktop) thu sidebar về dạng chỉ icon 76 px (có tooltip tên mục, logo "NH") và mở lại; trạng thái lưu bằng cookie `nh_sidebar` (không mã hóa, chỉ là cờ giao diện) nên server dựng đúng ngay từ đầu, không nhấp nháy. Mobile/tablet giữ menu trượt + thanh tab dưới như cũ. Có `aria-expanded`, tôn trọng `prefers-reduced-motion`; cây gia phả tự vừa khung lại khi đổi độ rộng. Test: +3.

### 2026-12-18 – Thiết kế lại giao diện Cây gia phả (phong cách nhà thờ họ)
- Trang cây có "hoành phi" sơn son thếp vàng ghi "{Họ} Tộc" (họ lấy từ tên thủy tổ, luôn qua `e()`), khung giấy phả ivory có chấm nền, viền đôi và góc trang trí vàng đồng.
- Thẻ người là "bài vị": đỉnh vòm, viền đôi vàng, tên chữ serif; người đã khuất nền sơn son chữ vàng; chấm màu theo giới (nam xanh navy, nữ đỏ burgundy). Dải ngang theo đời kèm nhãn "ĐỜI n", đường nối vuông góc bo góc, nút mở/thu nhánh màu vàng; chú giải Nam/Nữ/Đã khuất/Con nuôi/Vợ-chồng.
- Mobile: cây không thu nhỏ quá 0,62 lần (chữ đọc được), khi cây rộng hơn khung thì căn giữa ở thủy tổ để kéo ngang xem anh em; panel chi tiết kiểu tờ phả.
- **Chế độ in**: nút máy in nạp tối đa 8 đời rồi mở hộp thoại in (cũng dùng để "Lưu thành PDF"); khổ A4 ngang, ẩn menu/thanh công cụ, giữ hoành phi + cây vừa trọn một trang (viewBox) + chú giải + dòng "In ngày …"; giữ màu nền.
- Không đổi API/quyền. Test: +1 (tiêu đề, chú giải, escape). Đã xem 375 và 1280 px.
- Tồn đọng: chưa thử với cây lớn trên mobile thật; cây quá lớn (nhiều trăm người) in ra một trang sẽ rất nhỏ, chưa chia trang.
### 2026-12-18 – Danh mục quỹ
- Quản trị thêm/đổi tên/ẩn-hiện danh mục thu-chi tại `/fund/categories` (tab "Danh mục" trong Quỹ). Tên duy nhất trong từng loại, loại thu/chi không đổi sau khi tạo, danh mục ẩn không chọn được cho phiếu mới nhưng phiếu cũ giữ nguyên, chỉ xóa được danh mục chưa có giao dịch. Nhật ký `fund.category_*`.
- Test: +6 (FundCategoryTest). Đã xem 768/1280 px cho quỹ và thư viện.
- Tồn đọng: sửa bản nháp đang dùng danh mục đã ẩn thì phải chọn danh mục khác.
### 2026-12-14 – Sprint 7: Thư viện, tin tức, hardening
- Migration `media`, `library_items`, `posts`, `post_reads`. **Thư viện**: tải PDF/JPG/PNG/WebP (≤ 20 MB), MIME xác định theo nội dung thật (đuôi giả/SVG/HTML/PHP bị từ chối), lưu disk private với tên do hệ thống sinh `files/{năm}/{uuid}.ext` + sha256; xem/tải chỉ qua controller kiểm quyền (`nosniff`, CSP `sandbox`), phạm vi `members|admins`, `allow_download`, xóa mềm (giữ tệp), không thay tệp sau khi tải. Nhật ký `library.*`.
- **Tin tức/thông báo**: bài nháp → đăng/gỡ, thông báo ghim, đã đọc theo từng thành viên (+ "đánh dấu đã đọc hết"), quản trị thấy số người đã đọc. Nội dung là **văn bản thuần** hiển thị qua `e()` (không rich text → không cần sanitizer, không có vector XSS). Nhật ký `post.*`.
- **Hardening**: middleware `SecurityHeaders` (nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, HSTS khi HTTPS, CSP chặt ngoài môi trường local); `.github/workflows/ci.yml` (Pint, test MySQL 8, build, `composer audit`); `scripts/backup.sh` (dump DB kèm trigger + tar tệp, giữ 14 bản); `docs/DEPLOYMENT.md` (triển khai, khôi phục, danh sách bảo mật). Gỡ khối route quỹ bị khai báo trùng trong `routes/web.php`.
- Test: 311 pass (38.519 assertions), +18 test thư viện/tin tức. Pint sạch. Đã xem 375 px (viết bài, form quỹ), 768 và 1280 px (quỹ, thư viện).
- Tồn đọng: chưa có albums/thumbnail, danh mục bài viết, rich text (nếu thêm phải sanitize), email nhắc giỗ, 2FA; CSP chưa thử trên production thật (chỉ bật khi `APP_ENV` ≠ local); chưa thử khôi phục sao lưu thật.
### 2026-12-13 – Sprint 6: Quỹ họ
- Migration: `settings` (khóa/giá trị), `fund_categories` (có sẵn danh mục thu/chi mặc định), `fund_counters` (đánh số phiếu), `fund_transactions` (tiền `BIGINT` VND, CHECK amount > 0, `reversal_of_id` UNIQUE → mỗi phiếu chỉ đảo một lần). **Trigger MySQL** chặn UPDATE/DELETE bản ghi `confirmed` kể cả khi qua query builder/SQL thô.
- `FundTransaction`: Eloquent ném ngoại lệ khi sửa/xóa phiếu đã xác nhận. `FundLedgerService`: nháp (sửa/xóa được) → xác nhận (khóa dòng, số phiếu `PT|PC-năm-0001` liên tục) → chỉ đảo (tạo phiếu đảo nháp ngược loại, cùng tiền/danh mục, bắt buộc lý do, phiếu đảo không đảo tiếp). Số dư = thu − chi của phiếu đã xác nhận. Quy tắc hai người: người xác nhận ≠ người tạo khi bật cài đặt và có ≥ 2 quản trị hoạt động.
- Quyền: quản trị toàn quyền; thành viên chỉ xem tổng quan/phiếu đã xác nhận khi quản trị bật "cho thành viên xem" (mặc định tắt), không thấy bản nháp và người nộp/nhận. Nhật ký `fund.*`.
- Route: `/fund`, `/fund/transactions` (resource + `confirm`, `reverse`), `/fund/reports`, `/fund/reports/export` (xlsx, chặn công thức `= + - @`), `PUT /fund/settings`. Mục "Quỹ họ" trên điều hướng. Giao diện mobile-first (tab con, bảng xếp chồng, ô số tiền chấp nhận `1.250.000`).
- **Đổi cấu hình**: MySQL dev chạy với `--log-bin-trust-function-creators=1` (docker-compose.yml) để tạo trigger; production cần tương đương hoặc quyền SUPER.
- Test: 293 pass (38.394 assertions), +28 test quỹ. Pint sạch. Đã xem 375 px (form, tổng quan, luồng nháp → xác nhận bị chặn đúng khi có ≥ 2 quản trị).
- Tồn đọng: chưa có quản lý danh mục trên UI, chưa có module đóng góp/cam kết theo thành viên, chưa xuất PDF (chưa cài dompdf).
### 2026-12-13 – Sprint 5: Sự kiện, lịch giỗ âm lịch, dashboard
- `LunarCalendar` (thuật toán thiên văn Hồ Ngọc Đức, UTC+7, năm 1800–2199): âm ↔ dương, tháng nhuận, độ dài tháng, quy tắc giỗ (ngày 30 của tháng thiếu → ngày cuối tháng; gốc tháng nhuận mà năm đó không nhuận → tháng thường). Đối chiếu Tết 2020–2026, nhuận 2020/2023/2025, Trung thu, Giỗ Tổ; round-trip mọi ngày 1990–2040.
- Migration `events` (uuid, loại, âm/dương, lặp hằng năm, liên kết thành viên, đăng ký/sức chứa/hạn) và `event_participants`. `EventService` (CRUD + nhật ký `event.*`, đăng ký có khóa dòng, sức chứa tính cả người đi cùng, chặn khi quá hạn/đã diễn ra/không nhận đăng ký; chỉ sự kiện một lần mới đăng ký được), `EventCalendarService` (gộp sự kiện + giỗ tự sinh từ ngày mất âm lịch hoặc suy từ ngày mất dương đủ ngày; giỗ chỉ từ sau ngày mất; sự kiện giỗ riêng thay giỗ tự sinh).
- Route: `resource /events` (quản trị ghi), `GET /events/calendar?month=`, `POST|DELETE /events/{e}/register`. Mục "Sự kiện" trên thanh điều hướng; hồ sơ người đã mất có "Giỗ tới".
- Giao diện: danh sách 90 ngày theo tháng, lịch tháng (lưới ≥ tablet, danh sách ngày trên mobile, hiện ngày âm và mùng 1), chi tiết + đăng ký + danh sách đăng ký (quản trị), form dương/âm.
- Dashboard thật: tổng số, còn sống/đã mất, số đời, theo thế hệ (GROUP BY, đệm 5 phút, tự xóa khi hồ sơ đổi), giới tính, sắp tới 30 ngày, thành viên mới, hoạt động gần đây (chỉ quản trị); số truy vấn không đổi theo dữ liệu.
- **Đổi cấu hình**: múi giờ ứng dụng `Asia/Ho_Chi_Minh` (`APP_TIMEZONE`) để "hôm nay" và giỗ tính đúng giờ Việt Nam; dữ liệu dev cũ có thể lệch hiển thị 7 giờ.
- Test: 265 pass (38.200 assertions): +39 test lịch âm, +31 test sự kiện/giỗ/đăng ký/dashboard. Pint sạch. Đã xem trình duyệt ở 375 (lịch, dashboard) và 1280 (lịch) px.
- Tồn đọng: nhắc trước N ngày bằng scheduler/email chưa làm (hiện có khối "Sắp tới 30 ngày"); mô tả sự kiện là văn bản thuần (rich text ở S7); chưa kiểm tra riêng 768 px.
### 2026-12-12 – Sprint 4: Cây gia phả + nhập Excel
**Cây gia phả (D3)**
- `TreeService`: dựng cây hậu duệ theo từng tầng bằng truy vấn gộp (số truy vấn tỉ lệ với độ sâu, không với số người); thủy tổ mặc định = người không phải dâu/rể, có gia đình, không có cha mẹ, đời nhỏ nhất; chống lặp/vòng (`dup`); tầng cuối đánh dấu `has_more` để tải thêm khi bấm "+". Chỉ trả tên, giới tính, đời, năm sinh/mất, vợ/chồng, quan hệ – không có SĐT/email/địa chỉ/ngày đầy đủ.
- Route (mọi thành viên đã đăng nhập xem được): `GET /tree`, `GET /tree/data?root&depth` (độ sâu 0–8, mặc định 3), `GET /tree/search?q=`. Mục "Cây gia phả" thêm vào thanh điều hướng; hồ sơ có nút "Xem cây".
- Giao diện: SVG + d3-zoom (kéo, chụm/cuộn, nút +/−/vừa khung), thẻ người (viền theo giới tính, † người đã mất, ⚭ vợ/chồng), con nuôi nét đứt, bấm thẻ mở panel chi tiết (vợ/chồng, mở hồ sơ, xem cây từ người này), tìm không dấu, về thủy tổ. D3 nạp riêng chỉ ở trang cây (chunk ~22 KB gzip).
- Đo: 5.000 người, `depth=4` trong test < 2 s, < 25 truy vấn.

**Nhập Excel**
- `MemberImportService` (PhpSpreadsheet): đọc `.xlsx` (≤ 5 MB, ≤ 3.000 dòng), nhận tiêu đề cột linh hoạt (không dấu), ngày dạng dd/mm/yyyy, mm/yyyy, yyyy hoặc ô ngày Excel; kiểm tra từng dòng (tên, giới tính, đời, ngày, mất trước sinh, tình trạng, quan hệ); cột `STT / STT cha / STT mẹ` nối quan hệ trong file (kiểm tra STT trùng, thiếu, tự tham chiếu, vòng); cảnh báo trùng tên + năm sinh với dữ liệu đã có.
- Luồng: tải mẫu → tải file → xem trước (lỗi/cảnh báo từng dòng, chưa ghi gì) → xác nhận nhập các dòng hợp lệ. Bản xem trước lưu tạm bằng token ngẫu nhiên gắn với session, dùng một lần. Quan hệ lỗi lúc ghi (vòng, trùng cha mẹ ruột) bị bỏ qua và báo lại, không hủy cả lô. Nhật ký `member.imported`.
- Route (chỉ quản trị): `GET /members/import`, `GET /members/import/template`, `POST /members/import/preview`, `POST /members/import` (throttle 10/phút).
- Đo: nhập 3.000 dòng kèm quan hệ ≈ 26 s (đã đặt `set_time_limit(300)`).

**Test**: 195 pass (712 assertions): +12 test cây (quyền, thủy tổ mặc định, tái hôn/nuôi, độ sâu/has_more, vòng, không lộ trường riêng tư, xóa mềm, 5.000 người) và +16 test import (quyền, mẫu, xem trước không ghi, quan hệ, lỗi từng dòng, vòng, ngày Excel, file sai, giới hạn dòng, token, trùng, XSS). Pint sạch. Đã xem trang trên trình duyệt 375 px; cây hiển thị và chọn nút hoạt động.
- Tồn đọng: cây chỉ có chiều hậu duệ (chưa có chiều tổ tiên/minimap); nhập file lớn chạy đồng bộ (~26 s/3.000 dòng) – chuyển sang queue nếu cần nhiều hơn; chưa thử tải file thật qua trình duyệt (kiểm bằng test); chưa kiểm thử iOS Safari.
### 2026-12-12 – Sprint 3: Quan hệ gia đình
- Migration `families` (chồng/vợ, một bên có thể chưa rõ; tái hôn = nhiều dòng có `sort_order`) và `family_children` (con ruột/nuôi/riêng/nuôi dưỡng; cột sinh `bio_child_id` UNIQUE → mỗi người tối đa một gia đình ruột; CHECK ≥ 1 bên và hai bên khác nhau). Model `Family`, `FamilyChild`; enum `FamilyKind`, `EndReason`, `ChildRelation`.
- `GenealogyService`: thêm vợ/chồng (có sẵn / tạo mới nhanh / chưa rõ), thêm con, thêm cha mẹ (tái dùng gia đình của đúng cặp), sửa/xóa gia đình, gỡ con; chặn vòng quan hệ, tự thêm chính mình, trùng cặp, trùng con ruột; cảnh báo (không chặn) khi khác đời, năm sinh con không sau cha mẹ, đời con ≠ đời cha mẹ + 1; tổ tiên/hậu duệ bằng CTE đệ quy (an toàn với dữ liệu có vòng).
- Route (chỉ quản trị ghi): `POST /members/{m}/spouses`, `POST /members/{m}/parents`, `POST /families/{f}/children`, `PUT|DELETE /families/{f}`, `DELETE /families/{f}/children/{c}`, `GET /members/search` (JSON gợi ý, chỉ tên/đời/năm sinh, tối đa 10, throttle). Nhật ký: `relation.*`.
- Giao diện hồ sơ: mục "Gia đình & quan hệ" (cha mẹ, từng lần vợ/chồng kèm con, anh chị em), modal toàn màn hình trên mobile, ô chọn người tìm không dấu (`<x-person-picker>`). Hồ sơ đã xóa mềm vẫn giữ quan hệ, hiển thị "(đã xóa)".
- Test: 167 pass (567 assertions), thêm 29 test (tái hôn, con nuôi, thiếu cha mẹ, chống vòng, ràng buộc DB, CTE, quyền khách/member/admin, không rò dữ liệu riêng tư, XSS, không N+1). Đã kiểm tra trình duyệt 375 và 1280 px: không cuộn ngang. Pint sạch.
- Tồn đọng: `families` lưu năm thay vì ngày đầy đủ; chưa có thao tác chuyển con giữa gia đình (gỡ rồi thêm lại); cây gia phả ở S4; chưa kiểm tra riêng ở 768 px.
### 2026-12-12 – Chuẩn giao diện mobile/tablet + Sprint 2: Thành viên
**Giao diện mobile-first (áp dụng cho mọi module)**
- Thêm `docs/UI_GUIDELINES.md` (mốc 768/992, quy tắc chạm ≥ 44px, bảng → thẻ, FAB, form dính đáy, bottom sheet, toast, checklist 375/768/1280) và quy tắc số 10 trong `CLAUDE.md`.
- Layout: thanh tab dưới cho mobile/tablet (`config/navigation.php` dùng chung với sidebar), menu trượt kèm tài khoản, topbar có nút quay lại (`@section('back')`), avatar tài khoản gọn, safe-area, modal xác nhận dạng bottom sheet, toast dưới màn hình ở mobile, icon Bootstrap Icons.
- Thành phần: `<x-page-action>` (nút đầu trang + FAB), `.nh-table-stack` + `data-label` (bảng thành thẻ), `.nh-form-actions` (thanh nút dính đáy), nút `data-loading` chống bấm đúp. Đã chuyển trang Người dùng và Nhật ký sang dạng này.

**S2 – Thành viên**
- Migration `members` (uuid, ngày mờ + độ chính xác, âm lịch, riêng tư, soft delete) và `users.member_id`.
- `MemberService` (tạo/sửa/xóa mềm, liên kết tài khoản, ghi nhật ký; SĐT/email/địa chỉ/tiểu sử chỉ ghi "đã thay đổi"), `AvatarService` (mã hóa lại bằng GD, bỏ EXIF, disk private, tên ngẫu nhiên), `MemberPolicy`, `MemberPrivacy`, `VietnameseText` (tìm không dấu, đ→d), `PartialDate`.
- Màn hình: danh sách (tìm không dấu, lọc đời/tình trạng/giới tính, phân trang), hồ sơ chi tiết, thêm/sửa (quản trị sửa đủ, thành viên chỉ sửa liên hệ/ảnh/tiểu sử của chính mình), lịch sử chỉnh sửa (quản trị), liên kết tài khoản ↔ hồ sơ.
- Riêng tư: người còn sống chỉ lộ SĐT/email/địa chỉ/ngày sinh đầy đủ cho quản trị và chính chủ (hoặc cả họ nếu chủ chọn chia sẻ, trừ < 18 tuổi); người đã mất hiển thị cho cả họ; danh sách không bao giờ có trường riêng tư. URL dùng uuid, ID số trả 404.
- Test: 138 pass (416 assertions) gồm phân quyền khách/member/admin, tìm không dấu, lọc, N+1, ngày mờ, ràng buộc ngày mất, tự sửa chỉ trường được phép, upload ảnh (giả đuôi, PHP, GIF bị từ chối), ảnh chỉ phục vụ khi đăng nhập, XSS, riêng tư, markup responsive. Pint sạch.
- Đã kiểm tra bằng trình duyệt ở 375 và 768 px: không cuộn ngang ở 9 trang, bảng thành thẻ, FAB, thanh nút dính đáy.
- Tồn đọng: chưa có quan hệ gia đình (S3); thế hệ nhập tay; chưa kiểm thử thủ công trên thiết bị thật/iOS Safari.

### 2026-12-12 – Sprint 1: Đăng nhập, lời mời, 2 vai trò, nhật ký, layout
- **Migration**: thêm `role`, `status`, `last_login_at` vào `users`; bảng `invitations`, `activity_logs` (chỉ INSERT). `users.member_id` sẽ thêm ở Sprint 2 cùng bảng `members`.
- **Auth**: đăng nhập (throttle 5/phút theo email+IP), đăng xuất, quên/đặt lại mật khẩu (không lộ email nào tồn tại, bỏ qua tài khoản vô hiệu), nhận lời mời (token băm SHA-256, hết hạn 7 ngày, dùng một lần, khóa dòng chống dùng đôi), đổi tên/mật khẩu.
- **Phân quyền**: `config/permissions.php` → Gate; tài khoản vô hiệu không có quyền nào; middleware `EnsureUserIsActive` đá phiên đang mở của tài khoản bị vô hiệu; mọi route sau `auth`.
- **Quản lý người dùng** (`UserManagementService`): mời/thu hồi, đổi vai trò, vô hiệu/kích hoạt; không tự đổi vai trò/vô hiệu chính mình; luôn còn ≥ 1 quản trị hoạt động.
- **Nhật ký**: `ActivityLogger` (lọc trường nhạy cảm), trang xem + lọc theo sự kiện.
- **Giao diện**: layout sidebar navy responsive (offcanvas trên mobile), topbar, toast từ flash, modal xác nhận dùng chung (`data-confirm`), empty state, trang đăng nhập; email lời mời; ngôn ngữ `lang/vi`.
- `AdminSeeder` (ADMIN_EMAIL/ADMIN_PASSWORD/ADMIN_NAME), `UserFactory` có `admin()`/`disabled()`.
- **Test**: 103 test pass (231 assertions) trên MySQL thật, gồm ma trận ability × vai trò sinh từ config, khách/member/admin cho mọi route quản trị, lời mời (hết hạn, dùng lại, thay thế), luôn còn quản trị, nhật ký. Pint sạch. Đã kiểm tra bằng trình duyệt: đăng nhập, mời (có email trong Mailpit), toast, modal xác nhận, responsive.
- Lưu ý: build frontend phải chạy **trên host** (`npm run build`); `node_modules` cài từ Windows nên container node (Linux) không build được.
- Tồn đọng: chưa CI; chưa có 2FA; `GET /invitations/{id}` bởi member trả 404 thay vì 403 khi id không tồn tại (do route binding chạy trước `can`) – chỉ lộ sự tồn tại id, chấp nhận ở giai đoạn này; font tải từ fonts.bunny.net (cân nhắc tự host).

### 2026-12-12 – Thu gọn phạm vi
- Theo yêu cầu: chỉ làm cho **một nhà họ/một chi**, bỏ SaaS, multi-tenant, quản lý nền tảng, gói dịch vụ, chi họ và phân quyền theo chi. Giữ đủ module nghiệp vụ; phân quyền còn 2 vai trò `admin`/`member`.
- Viết lại `BUSINESS_REQUIREMENTS`, `SYSTEM_ARCHITECTURE`, `DATABASE_DESIGN`, `ERD`, `USER_ROLES_PERMISSIONS`, `MODULE_SPECIFICATION`, `DEVELOPMENT_PLAN` (12 → 7 sprint), `API_AND_ROUTING`; cập nhật `CLAUDE.md`, `README.md`. Bản SaaS cũ còn trong OneDrive `Digital_family_hub\docs`.
- Chưa đổi mã nguồn.

### 2026-12-12 – Sprint 0: Khởi tạo
- Chốt câu hỏi mở theo mặc định (Q1–Q15). Dự án chuyển ra `C:\dev\nha-ho` (ngoài OneDrive, R15); bản docs cũ trong OneDrive là bản sao.
- Cài Laravel 13.17 (PHP ≥ 8.4.1). Docker dùng PHP 8.4; Laragon 8.3 không chạy được dự án.
- Thêm `Dockerfile`, `docker-compose.yml` (app, web, db, redis, queue, scheduler, mailpit, node), `docker/nginx`, `docker/php`, `.env.example` (MySQL, Redis, locale vi).
- Thay Tailwind bằng Bootstrap 5 + Sass + Alpine.js (cài thêm chart.js, d3); token màu NHÀ HỌ, layout nền `layouts/base`, toast Alpine, trang chủ tạm.
- `phpunit.xml` dùng MySQL thật (`nhaho_testing`).
- Kết quả: `docker compose up` chạy, trang http://localhost:8080 trả 200, `php artisan test` 2/2 pass (test mẫu của Laravel).
- Tồn đọng: chưa CI; chưa Pint chạy; layout sidebar/topbar/modal/empty state chưa làm; chưa `git init`.

### 2026-12-12 – Giai đoạn 0: Phân tích & thiết kế
- Kiểm tra môi trường: thư mục dự án trống; PHP 8.3.26, Node 24, Docker 29.3.1; Composer + MySQL 8.4 + Redis có trong Laragon (chưa có trên PATH).
- Thêm tài liệu: `BUSINESS_REQUIREMENTS`, `SYSTEM_ARCHITECTURE`, `DATABASE_DESIGN`, `ERD`, `USER_ROLES_PERMISSIONS`, `MODULE_SPECIFICATION`, `DEVELOPMENT_PLAN`, `API_AND_ROUTING`, `DEPLOYMENT_GUIDE`, `README.md`, `CLAUDE.md`.
- Quyết định kiến trúc (ADR-1…11) ghi trong `SYSTEM_ARCHITECTURE.md`.
- Chưa có mã nguồn ứng dụng. Chờ xác nhận các câu hỏi Q1–Q15 trước Sprint 0.
