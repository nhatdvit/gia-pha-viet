# DATABASE_DESIGN (bản một dòng họ)

MySQL 8, InnoDB, `utf8mb4_unicode_ci`. Khóa chính `BIGINT UNSIGNED`; bảng lộ ra URL có thêm `uuid`. Soft delete cho dữ liệu người nhập (members, families, events, posts, albums, documents, media); **không** soft delete cho sổ quỹ, nhật ký, bảng nối. Có `created_by/updated_by` ở bảng chính. Enum lưu `VARCHAR` + PHP Enum.

## 1. Xử lý quan hệ gia phả
`members` là cá nhân. `families` là một đơn vị bạn đời (`husband_id`, `wife_id`, một trong hai có thể NULL = không rõ; có ngày bắt đầu/kết thúc, lý do kết thúc, `sort_order`). `family_children` gắn con vào một family với `relation` ∈ `biological | adopted | step | foster`.

| Tình huống | Biểu diễn |
|---|---|
| Cha mẹ ruột | con thuộc family(cha, mẹ), `biological` |
| Cha rõ, mẹ không rõ | family(husband=cha, wife=NULL) |
| Không rõ cả hai (thủy tổ) | member không thuộc `family_children` nào |
| Tái hôn | nhiều `families` cùng một người, `sort_order` 1, 2…; con gắn đúng family |
| Con nuôi | `relation='adopted'`; có thể vừa có family ruột vừa nuôi |
| Người đã mất | `members.status='deceased'` + ngày mất |
| Con dâu/rể | member thường, `is_in_law=true` |

Ràng buộc: `CHECK(husband_id IS NOT NULL OR wife_id IS NOT NULL)`, `husband_id <> wife_id`; mỗi người tối đa một family ruột (cột sinh `bio_child_id` UNIQUE); chống vòng tổ tiên, ngày sinh, lệch thế hệ kiểm ở `GenealogyService`. Tổ tiên/hậu duệ bằng recursive CTE. `generation` lưu trực tiếp (số đời) và cảnh báo khi lệch `cha + 1`.

## 2. Bảng

**users**: id, name, email UNIQUE NULL, phone UNIQUE NULL (dạng 0xxxxxxxxx; cần ít nhất email hoặc phone), avatar_path NULL (ảnh tài khoản chưa liên kết hồ sơ), password, role (`admin|member`), status (`active|disabled`; lời mời nằm ở bảng `invitations` nên không có `invited`), member_id NULL UNIQUE (liên kết hồ sơ gia phả; thêm ở S2), email_verified_at, last_login_at, remember_token. Bảng lời mời: **invitations**: id, email NULL, phone NULL, role, member_id NULL, token_hash, expires_at, accepted_at, invited_by.

**members** (SD): id, uuid, full_name, display_name, title (danh hiệu/chức tước, quản trị nhập), search_name (không dấu, lowercase), gender (`male|female|other|unknown`), generation (smallint NULL), birth_date, birth_precision (`day|month|year|unknown`), birth_lunar_day/month, death_date, death_precision, death_lunar_day, death_lunar_month, death_lunar_leap, status (`living|deceased|unknown`), is_in_law, hometown, address, phone, email, burial_place, biography, avatar_path NULL (S2 lưu thẳng đường dẫn disk private; có thể chuyển sang `media` ở S7), privacy_level (`clan|private`; mặc định `private`: `clan` = chia sẻ liên hệ với cả họ, trừ trẻ < 18 tuổi), created_by, updated_by. Index: (search_name), (generation), (status).

**families**: id, uuid, husband_id NULL, wife_id NULL, kind (`marriage|partnership|unknown`), `start_year`, `end_year` (chỉ lưu năm – S3 đơn giản hóa so với start_date/end_date; nâng lên ngày đầy đủ nếu cần), end_reason (`divorce|death|separation` NULL), sort_order, note, created_by. Không soft delete: xóa gia đình chỉ gỡ liên kết, hồ sơ thành viên giữ nguyên (có nhật ký). CHECK có ít nhất một bên và hai bên khác nhau.

**family_children**: id, family_id, child_id, relation, birth_order NULL, bio_child_id (generated, UNIQUE); UNIQUE(family_id, child_id).

**events** (SD): id, type (`ancestor_memorial|member_memorial|meeting|longevity|education|community`), title, description, location, starts_at, ends_at, is_lunar, lunar_day, lunar_month, lunar_leap, recurrence (`none|yearly_lunar|yearly_solar`), related_member_id NULL, registration_required, capacity NULL, registration_deadline. **event_participants**: event_id, member_id/user_id, status (`going|maybe|declined`), guests_count, note; UNIQUE(event_id, user_id).

**fund_categories**: id, type (`income|expense`), name, is_active.
**fund_transactions** (bất biến sau xác nhận): id, code UNIQUE, type, category_id, amount BIGINT UNSIGNED (VND, >0), occurred_on, description, counterparty_name, member_id NULL, status (`draft|confirmed`), reversal_of_id NULL UNIQUE, created_by, confirmed_by, confirmed_at. Trigger MySQL chặn UPDATE/DELETE bản ghi `confirmed`. Số dư tính bằng truy vấn (không lưu cột).
**contributions**: id, member_id NULL, contributor_name, campaign NULL, pledged_amount NULL, transaction_id NULL, note (tiền thật nằm ở `fund_transactions`).

**categories**: id, type (`post|document|album`), name, slug, sort_order. **posts** (SD): id, category_id, title, slug, excerpt, body (đã sanitize), status (`draft|published|archived`), published_at, cover_media_id, author_id. **announcements**: id, title, body, event_id NULL, created_by, published_at; **announcement_reads**: (announcement_id, user_id, read_at).

**media** (SD): id, uuid, path (`files/{yyyy}/{uuid}.ext`), original_name, mime, size, sha256, kind, uploaded_by, model_type/model_id. **albums** (SD) + **album_media**; **documents** (SD): category_id, title, kind (`genealogy_book|stele|history|other`), media_id, visibility (`members|admins`), allow_download.

**activity_logs** (chỉ INSERT): id, user_id, event, subject_type, subject_id, old_values JSON, new_values JSON, ip, user_agent, created_at.

Bảng Laravel: sessions, cache, jobs, failed_jobs, password_reset_tokens, migrations.

## 3. Bảo vệ dữ liệu
Soft delete + sao lưu hằng ngày; quỹ append-only + trigger + nhật ký; lọc trường nhạy cảm ở serializer; file private; mật khẩu băm; nhật ký chỉ thêm; cột nhạy cảm không mã hóa ở mức ứng dụng (đánh đổi tìm kiếm), dựa vào quyền + TLS.

## 4. Seeder
`AdminSeeder` đọc email/mật khẩu từ biến môi trường; `DemoSeeder` (chỉ local/test) dựng một gia phả mẫu có tái hôn, con nuôi, thiếu cha mẹ phục vụ kiểm thử và demo.
