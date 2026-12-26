# Thiết kế dữ liệu

## Đổi tên không gian theo quyền admin
Không migration/bảng mới: chỉ sửa name/updated_at của households hoặc family_groups, không đổi ID/FK/membership. Owner hộ đổi tên hộ; owner/admin family đổi tên family và các hộ liên kết family_account_households còn phê duyệt bởi chủ hộ hiện hành (yêu cầu mới). Chỉ quyền sửa nhãn, không kế thừa quyền dữ liệu hộ. Ghi transaction+lock, so expected_name chống ghi đè; audit không tên. docs/FAMILY_ACCOUNTS.md.

## Bổ sung22/12/2026 · Tệp bài chia sẻ và đếm ngược
Migration000052 tạo family_post_media: id, post_id FK family_posts cascade, path unique, mime, upload_uuid nullable, created_at; index(post_id,id), unique(post_id,upload_uuid). Media scope suy ra từ đúng post, kiểm lại membership actor/tác giả và soft-delete mỗi lần đọc, không lưu URL công khai. Tệp gỡ dọn sau commit, file mới dọn khi rollback; soft-delete bài giữ tệp private nhưng chặn đọc. Down chặn khi còn media. Xem docs/FAMILY_POSTS.md.
Đếm ngược không thêm schema hoặc bản sao tự động: hợp nhất các nguồn được cấp quyền lúc đọc, tính ngày phía server rồi lọc/sort/phân trang12. CRUD bảng countdowns giữ quyền/version. Xem docs/COUNTDOWNS.md.

## Góc chia sẻ · 000047

family_posts gồm id, family_group_id FK, author_user_id FK, body, request_id UUID, version, timestamps, deleted_at. Unique family/author/request, index family/deleted/id và family/author/id.
family_post_replies gồm id, post_id FK cascade, author_user_id FK, body, request_id UUID, timestamps, deleted_at. Unique post/author/request, index post/deleted/id. Quyền còn kiểm membership actor/tác giả hiện hành ở server, không dựa FK. Không liên kết child_profiles hoặc dữ liệu tài chính.

| Quan hệ | Bản ghi phụ |
| --- | --- |
| family_groups 1 → N | family_posts |
| users 1 → N | family_posts, family_post_replies |
| family_posts 1 → N | family_post_replies |

## Tùy chọn nhắc cá nhân · 000046
- users 1 → 0..1 personal_alert_settings. user_id là PK/FK cascade, clubs JSON chứa id CLB nguồn và tên hiển thị, football_minutes nullable (15/30), birthday_days nullable (0/1/3/7), version và timestamps. NULL tắt từng loại Push. Không sao chép ngày sinh hoặc sự kiện vào bảng này. Ghi khóa user, kiểm version. Down bị chặn khi bảng còn dữ liệu.

## Điện nước · 000045
Đã gỡ UI và API. Giữ migration đã áp dụng cùng bảng hiện có để bảo toàn dữ liệu. Không dùng bảng này cho tra cứu lịch cúp điện.
finance_books 1–n utility_readings, users 1–n qua created_by. Duy nhất (book_id, kind, period), kind power/water, period ngày đầu tháng Việt Nam. opening/closing là cặp chỉ số nguyên không âm hoặc cùng NULL, closing ≥ opening. amount là VND nguyên tùy chọn, bắt buộc khi thiếu chỉ số. version tăng mỗi lần sửa. Không thay đổi số dư ví. Không rollback bảng khi có dữ liệu.

Migration000044 (18/12/2026): lunar_reminder_settings PK/FK user_id, enabled(defaulttrue),days_before(default3),reminder_time(default08:00),version,timestamps; lunar_reminder_events PK(user_id,occurrence), FK user/event, event_id unique. Events personal được sinh trước60ngày bằng bảng lunar-months cũ, chỉ của user đã đồng bộ cấu hình. Thay/tắt xóa event/state/delivery quản lý, không sự kiện tự tạo; unique event/inbox/device chống trùng. Không schema reset/backfill người dùng. Xem docs/LUNAR_PUSH.md.


Migration000043 (18/12/2026): child_record_notices FK record/family/user, read_at/timestamps, unique(record,user), index(user,created_at); child_notice_deliveries FK notice/subscription, status/attempts/http_status/available_at/timestamps, unique(notice,device), index(status,available_at). Không sao chép nội dung/tên bé, không sửa inbox lịch. Notice cùng transaction record-create có share family; rollback chặn khi còn notice. Thu chi dùng created_by cũ, không đổi schema/số tiền.


Migration000042 (18/12/2026): document_deadlines(id,owner_user_id?,household_id?,created_by,name,category,expires_on,reminder_time,lead_days JSON,note,version,timestamps), đúng một tenant, index tenant+expiry+id. document_deadline_events PK(deadline,event), event_id unique; FK cascade tới deadline/event. Mỗi mốc nhắc ánh xạ event riêng trong cùng tenant. Sửa lịch thay event, sửa nội dung giữ event/state. Không sửa enum/bảng registry. Chi tiết [docs/DOCUMENTS.md](docs/DOCUMENTS.md), [docs/JOURNAL_PDF.md](docs/JOURNAL_PDF.md).

Migration000055 (26/12/2026): document_deadlines.expires_on nullable; unique(id,household_id) cho FK ghép. document_deadline_files lưu metadata private (id,document_deadline_id,path,mime,size,created_by,created_at), FK cascade tới document; tên gốc không lưu. document_deadline_family_shares PK(document_deadline_id), FK ghép document/hộ và liên kết family_account_households; tối đa một family group/document, liên kết hiện hành bị gỡ sẽ cascade xóa share, không xóa document/file. API kiểm tra membership và phê duyệt chủ hộ mỗi lần đọc/tải. Rollback chặn nếu còn tệp/share/non-expiring record. Chi tiết [docs/DOCUMENTS.md](docs/DOCUMENTS.md).

Migration000056: document_external_shares gồm id, document_deadline_file_id FK cascade, created_by FK, household_id nullable, account_session_version, token_hash unique, expires_at và created_at. FK ghép (created_by,household_id) tới household_members cascade khi gỡ membership; personal dùng household_id NULL. Index theo tệp/hạn; tối đa 10 link chưa hết hạn/tệp. Chỉ lưu hash, link hết hạn sau24giờ; server kiểm lại quyền người tạo khi mở, người quản lý có thể thu hồi. Rollback chặn khi còn bản ghi. Chi tiết [docs/DOCUMENTS.md](docs/DOCUMENTS.md).


Migration000041 (18/12/2026): users thêm deleted_at nullable/index, deleted_in_family_id nullable FK→family_groups restrict và account_session_version unsigned default0. Xóa mềm giữ toàn bộ FK, nội dung và unique username/email; epoch chặn session cũ sau khôi phục. Không dùng SoftDeletes global scope vì các DTO lịch sử cần tác giả còn tồn tại. Rollback chặn khi đã có dữ liệu vòng đời. Đã áp dụng local, không reset/seed.

```mermaid
erDiagram
 users ||--o{ household_members : joins
 households ||--o{ household_members : contains
 users ||--o{ family_group_members : joins
 family_groups ||--o{ family_group_members : contains
 users o|--o{ sessions : opens
 users ||--o{ invitations : creates
 users ||--o{ audit_logs : acts
 households o|--o{ invitations : targets
 family_groups o|--o{ invitations : targets
 households o|--o{ audit_logs : scopes
 family_groups o|--o{ audit_logs : scopes
 households o|--o{ users : active_household
 family_groups o|--o{ users : active_family_group
```
MySQL InnoDB utf8mb4. Khóa chính ghép user_id và household_id hoặc family_group_id loại trừ membership trùng. FK xóa liên kết khi xóa cha. Session tham chiếu logic, không dùng làm quyền. Mỗi nhóm có owner độc lập, member thao tác theo policy, viewer chỉ xem. Không có quyền xuyên hộ, kể cả owner đại gia đình. Cá nhân suy ra từ user đăng nhập.

Ở các module mới chỉ một trong owner_user_id, household_id, family_group_id có giá trị, kiểm tra cả DB và request. Tách phạm vi trước tìm kiếm, thống kê, phân trang, export và tải file. Thêm index theo phạm vi và ngày. Timestamp UTC, hiển thị Asia/Ho_Chi_Minh, sự kiện cả ngày dùng DATE.

## M1 • Quản lý truy cập
Hai FK active_household_id và active_family_group_id trên users lưu tùy chọn chung cho các thiết bị. CHECK cho phép tối đa một giá trị. Cả hai null là cá nhân. Luôn đối chiếu membership, tự về cá nhân nếu không còn quyền. Mỗi invitation và audit_log phải có đúng một FK không gian (CHECK trên MySQL). Audit chỉ ghi người thao tác, hành động, ID liên quan, phạm vi và thời điểm. Token ngẫu nhiên 32 byte chỉ lưu SHA-256 có unique index. Nhận lời mời trong transaction có khóa dòng và đánh dấu used_at. Không tự cấp quyền hộ qua nhóm, không có quyền đọc tổng hợp cho quản trị kỹ thuật.

## M2 • Lịch
```mermaid
erDiagram
 users o|--o{ events : personal_owner
 households o|--o{ events : household_scope
 family_groups o|--o{ events : group_scope
 users ||--o{ events : creates
 events ||--o{ reminder_states : occurrence
 users ||--o{ reminder_states : reacts
```
events có CHECK MySQL đúng một trong owner_user_id, household_id, family_group_id khác null. Mỗi khóa có index ghép starts_on. created_by xác định người tạo, không thay thế quyền thành viên hiện tại. starts_on là DATE dương làm mốc. lead_days null tắt nhắc. Chỉ tính lần lặp khi đọc.
reminder_states có khóa chính (event_id, user_id, occurrence) và FK cascade khi xóa sự kiện. done và snooze_until chỉ tác động người thao tác. Kiểm tra quyền trên event trước khi đọc hoặc cập nhật trạng thái. Xem [quy tắc](docs/CALENDAR.md).

## M2b • Quy ước xem ngày
Migration 000004 thêm users.calendar_basis với hai giá trị solar-term (mặc định) và lunar-month. Chỉ chủ tài khoản được đọc hoặc lưu qua /me. Không thêm quan hệ tenant, không lưu dữ liệu sinh hay lịch sử tra cứu. ERD M2 giữ nguyên.

## M3 · Migration 000005
```mermaid
erDiagram
 users ||--o{ inbox_items : receives
 events ||--o{ inbox_items : generates
 users ||--o{ push_subscriptions : owns
 inbox_items ||--o{ notification_deliveries : queues
 push_subscriptions ||--o{ notification_deliveries : targets
```
- inbox_items duy nhất theo event_id, user_id, occurrence và due_on. read_at theo người. Truy vấn kiểm tra cả người nhận và quyền hiện tại với sự kiện. Không sao chép tiêu đề. Hoãn tạo hạn mới, hoàn thành hoặc hoãn đánh dấu đã đọc. Đổi quy tắc lịch xóa thông báo cũ cùng trạng thái nhắc.
- push_subscriptions lưu fingerprint SHA-256 duy nhất theo endpoint và JSON mã hóa bằng Laravel Crypt. notification_deliveries có khóa duy nhất theo cặp thông báo và thiết bị, chỉ mục status và available_at. FK cascade khi xóa bản ghi cha. Không lưu nội dung gửi hoặc log endpoint.

## M4 · Migration 000006
```mermaid
erDiagram
 users o|--o| finance_books : personal
 households o|--o| finance_books : shared
 finance_books ||--o{ wallets : contains
 finance_books ||--o{ expense_categories : classifies
 finance_books ||--o{ budgets : monthly
 finance_books ||--o{ finance_audits : records
 wallets ||--o{ transactions : posts
 wallets ||--o{ recurring_transactions : schedules
 expense_categories o|--o{ transactions : groups
 recurring_transactions o|--o{ transactions : generates
 users ||--o{ transactions : creates
```

Mỗi cá nhân hoặc hộ có tối đa một `finance_book`; hai FK `owner_user_id`, `household_id` có UNIQUE riêng và CHECK loại trừ trên MySQL. `000037` khôi phục ràng buộc một sổ sau lần triển khai nhầm hỗ trợ nhiều sổ. Các cột metadata sổ được `000036` thêm vẫn giữ trong schema để tránh xóa dữ liệu; ứng dụng không dùng chúng. `000036` cũng thêm `version` và `deleted_at` cho `expense_categories`; danh mục ẩn khỏi lựa chọn mới, có thể khôi phục và vẫn giữ tên giao dịch cũ. `000038` thêm version/lưu trữ mềm cho ví. Lưu trữ ví giữ giao dịch lịch sử; khôi phục đưa ví về danh sách dùng mới.

Sổ chưa tạo tương đương tắt. Các bảng nghiệp vụ có `book_id` bắt buộc. FK ghép theo `book_id` và ID ví, danh mục, lịch lặp chặn liên kết chéo sổ. Người tạo là `created_by`, ngày nghiệp vụ `occurred_on` theo Việt Nam, timestamps UTC.

- Số dư bằng opening cộng income và received, trừ expense và transfer. Tiền lưu BIGINT, tối đa 12 chữ số mỗi khoản. Tổng trả chuỗi nguyên và tính chênh lệch bằng BigInt. Số dư có thể âm. Không có cột số dư cập nhật thủ công.
- transfer và received cùng số tiền, ngày, UUID transfer_group_id. Khóa duy nhất theo nhóm và loại. Chỉ hiển thị và xuất bên chuyển kèm ví nhận. Ghi, sửa, xóa hai dòng trong một transaction sau khi khóa quyền và sổ. Mỗi request_id tạo khoản là duy nhất trong sổ, version tăng khi sửa.
- Index (book_id, occurred_on, id) cho báo cáo và phân trang 20 khoản. Ngân sách duy nhất theo sổ và ngày đầu tháng. Lịch lặp giữ starts_on làm mốc, tiến next_on cùng transaction với lần ghi. Mỗi đợt xử lý tối đa 50 lịch và 100 khoản. next_on null là đã dừng.
- finance_audits chỉ chứa sổ, người thao tác, mã hành động, ID liên quan nếu có và thời điểm. Không sao chép nội dung tài chính.

## M5 · Migration 000007
```mermaid
erDiagram
 family_groups ||--o{ family_delegates : permits
 households ||--o{ family_delegates : represented
 family_groups ||--o{ plans : hosts
 plans ||--o{ plan_options : proposes
 plan_options ||--o{ plan_votes : receives
 plans ||--o{ plan_participants : attends
 plans ||--o{ checklist_items : prepares
 family_groups ||--o{ expense_groups : contains
 plans o|--o{ expense_groups : links
 expense_groups ||--o{ expense_group_members : selects
 expense_groups ||--o{ shared_expenses : records
 shared_expenses ||--|{ expense_allocations : splits
 expense_group_members ||--o{ expense_allocations : owes
 expense_groups ||--o{ settlements : reconciles
```
- Kèo thuộc một family_group_id. Ngày và giờ hẹn là ngày dân sự và HH:mm Việt Nam. Một danh sách việc gắn trực tiếp mỗi kèo. Khóa (plan_id, user_id) giới hạn một phiếu và một phản hồi tham dự. FK ghép giữ phương án bình chọn trong đúng kèo. Chốt khi khóa kèo và kiểm tra option cùng plan.
- Nhóm chi liên kết tùy chọn theo (family_group_id, plan_id). Mỗi phần gắn với một user_id, có thể kèm household_id được chủ hộ công bố. Dùng nhãn tại lúc tạo nhóm. Không gắn với sổ tài chính, không suy ra tư cách thành viên khác của hộ. Mỗi tài khoản và mỗi hộ chỉ có một phần trong nhóm.
- FK ghép chặn ghi người trả, người hưởng, hai bên đối chiếu hoặc phân bổ sang nhóm khác. Mỗi khoản có 1–100 người hưởng. Số nguyên VND tối đa 12 chữ số. Nhóm tối đa 1.000 khoản tính cả khoản hủy. Với tỷ lệ, 10000 đơn vị là 100%. Với trọng số, mỗi phần 1–1.000.000. Tính thương nguyên, chia từng đồng còn lại theo phần dư giảm dần, hòa thì user_id tăng dần. Chia theo số tiền phải đúng tổng.
- Số dư bằng tiền đã ứng trừ phần hưởng cộng tiền đã trả được xác nhận trừ tiền đã nhận. Số dương cần nhận, số âm cần trả. Ghép lần lượt theo user_id tăng dần với số nhỏ hơn của hai bên. Người đang chờ đối chiếu hoặc không còn quyền ghi được loại tạm khỏi đề xuất. Không xóa số dư lịch sử.
- Khóa dòng nhóm khi tính và ghi trong transaction, khóa duy nhất (expense_group_id, request_id) cho từng loại tạo khoản và báo đã trả. pending chỉ chuyển một lần sang received, rejected hoặc cancelled. voided_at lưu thời điểm hủy chi. Nhật ký dùng audit_logs có actor_id, family_group_id, action, subject_id, thời điểm.

## M6 · Sổ gia đình
Migration 000008 tạo tool_records, family_relationships, tool_logs, tool_attachments. Migration 000009 tạo tool_audits. tool_records có module và đúng một khóa phạm vi, CHECK trên MySQL. Gia phả chỉ thuộc đại gia đình, tài sản và xe thuộc hộ, hóa đơn thuộc hộ hoặc cá nhân. details JSON được kiểm tra theo danh sách trường riêng mỗi phân hệ. Version kiểm tra ghi đè hồ sơ cũ. tool_logs và tool_attachments tham chiếu hồ sơ, tải tệp luôn kiểm tra phạm vi và membership hiện tại.
Quan hệ cha mẹ và vợ chồng lưu hai ID hồ sơ cùng đại gia đình. Khóa không gian trước khi duyệt đường đi con để chặn chu trình khi hai người đồng thời nối quan hệ. event_id duy nhất tham chiếu lịch có cùng phạm vi. Sửa lời nhắc thay sự kiện liên kết và các trạng thái nhắc cũ. tool_audits chỉ chứa mã hành động, tác giả, phạm vi và ID.

## Hoàn thiện M6
Migration 000010 thêm tool_reminders liên kết tối đa 8 sự kiện bổ sung mỗi hồ sơ. cycle_due, next_due và version trên tool_logs cho phép hoàn tác kỳ thanh toán mới nhất. Hóa đơn giữ anchor_day nội bộ để ngày 31 quay lại sau tháng ngắn. Xóa hồ sơ xóa quan hệ, nhật ký, metadata hóa đơn và lịch nhắc, tệp riêng tư xóa sau khi DB commit.

## M7a · Căn bếp
Migration 000011 thêm recipes, meal_plans và shopping_items. Tất cả bắt buộc household_id. FK ghép household_id và recipe_id ngăn xếp món khác hộ. Công thức có ingredients JSON gồm name, quantity nguyên và unit, 1–40 nguyên liệu, thời gian 1–600 phút, 1–50 khẩu phần. Có version và preset duy nhất trong từng hộ, không ghi đè khi bổ sung gợi ý. Giới hạn 500 món mỗi hộ.
Meal_plans duy nhất theo hộ, ngày và buổi (sáng/trưa/tối). Shopping_items theo hộ và tuần bắt đầu thứ Hai. Tạo từ thực đơn cộng các nguyên liệu cùng tên không phân biệt hoa thường và cùng đơn vị, không quy đổi đơn vị hay nhân khẩu phần. Giữ mục manual, giữ checked khi lượng không đổi. Cả chuỗi tạo lại chạy trong transaction có khóa hộ. Tối đa 500 mục mỗi tuần khi tạo tự động. UUID không cần cho thao tác chọn bữa có unique key, version bảo vệ cập nhật và xóa.

## M7b · Tủ lạnh
Migration 000012 tạo pantry_items bắt buộc household_id, người tạo, tên, lượng nguyên, đơn vị, vị trí, ngày hạn tùy chọn, ghi chú, event_id duy nhất và version. Mỗi dòng là một lô riêng, tối đa 500 lô/hộ. Index hộ/ngày hạn/ID. Cập nhật và dùng bớt có khóa hộ và kiểm tra version, không cho tồn âm. Nhắc hạn là event once cùng hộ, lead_days 3. Dùng hết hoặc xóa lô gỡ event, giữ event_id và trạng thái đã đọc nếu chỉ sửa nội dung mà ngày hạn không đổi.
Khi trừ tồn khỏi danh sách đi chợ, xét bữa theo ngày và các lô theo hạn gần trước. Chỉ dùng lô còn hạn ít nhất đến max(hôm nay, ngày ăn), hoặc chưa ghi hạn. So cùng tên (bỏ khoảng trắng hai đầu, không phân biệt hoa thường) và đơn vị, không tự đổi g/kg hoặc ml/lít. Mỗi lô dùng tối đa lượng hiện có trong phép tính, không thay đổi kho thật.

## M7c · Giá mua và nhập hóa đơn đã duyệt
Migration 000013 thêm purchase_batches và purchase_prices. Batch có household_id, người tạo, request_id UUID và hash ảnh tùy chọn. Unique theo hộ + request_id và hộ + image_hash. Giá tham chiếu batch bằng FK ghép hộ, pantry_item_id nullOnDelete để lịch sử độc lập khi xóa tồn. Không có cột ảnh, đường dẫn ảnh hoặc OCR text.
Giá lưu tổng dòng VND nguyên, quantity nguyên theo unit, ngày mua DATE, cửa hàng và người tạo. Index hộ/tên/đơn vị/ngày/ID. Giá lần trước chọn bản ghi trước theo ngày rồi ID, cùng hộ, tên và đơn vị, bỏ các dòng đã hủy. Hủy giá giữ dấu thời điểm và không giảm tồn đã tạo. Mỗi lần nhập 1–60 dòng, toàn bộ tạo batch, giá và lô trong transaction có khóa hộ.

## M7d · Đồ cất đâu
Migration 000014 thêm household_items và item_loans. Đồ bắt buộc household_id, người tạo, tên, room, cabinet, compartment, note và version. Index hộ/phòng/ID. Lịch sử mượn gồm người mượn dạng nhãn tự nhập, ngày mượn, hẹn trả tùy chọn và ngày trả. FK xóa cascade lịch sử khi xóa đồ.
Khóa hộ và dòng đồ trong transaction cho mọi lần ghi. Chỉ một lượt mượn chưa trả mỗi đồ qua kiểm tra trong khóa, version tăng cả khi cho mượn/nhận lại để chặn lặp. Xóa đồ đang mượn bị chặn. Chỉ mục và truy vấn luôn giới hạn hộ trước tìm kiếm, lọc và lịch sử.

## M7e · Sổ tay gia đình
Migration 000015 tạo contacts: ID, household_id → households, created_by → users, visibility private/household mặc định private, category repair/garage/shop/service/other, tên, đơn vị, điện thoại, email, website, địa chỉ, ghi chú, version và timestamps. Quan hệ households 1—N contacts, users 1—N contacts; index hộ/phạm vi/tên/ID. Tối đa 1000 liên hệ/hộ, phân trang 24.
Mọi thao tác khóa hộ và membership trong transaction. Phải còn membership; truy vấn chỉ gồm liên hệ chia sẻ trong hộ hoặc do chính mình tạo. Owner cũng không được đọc liên hệ private của người khác. Owner sửa/xóa liên hệ được chia sẻ, member sửa/xóa của mình, viewer chỉ đọc. Chỉ tác giả đổi visibility; version chặn ghi đè. Private thuộc sổ của hộ này, không phải danh bạ cá nhân toàn hệ thống và không truy cập được sau khi rời hộ. Xóa liên hệ là xóa thật. Audit chỉ ID, hành động, người thực hiện và hộ.

## M7f · Checklist chuyến đi
```mermaid
erDiagram
 households ||--o{ trip_checklists : contains
 users ||--o{ trip_checklists : creates
```
Migration 000016 tạo trip_checklists: household_id, created_by, name(100), starts_on DATE, destination(160), note(500), items JSON, version và timestamps. Index hộ/ngày/ID; tối đa 200 checklist/hộ, mỗi checklist 1–80 việc. Mỗi việc có UUID riêng trong danh sách, text≤160 và checked boolean, không có FK trỏ sang module khác. JSON giúp thay cả danh sách nguyên tử; UUID ổn định phục vụ đánh dấu đúng việc.
Mọi truy vấn giới hạn hộ và membership hiện hành; dữ liệu chia sẻ toàn hộ. Owner/member đánh dấu từng việc, owner hoặc tác giả sửa/xóa danh sách, viewer chỉ đọc. Khóa hộ và membership trong transaction, version chung tăng khi sửa hoặc đánh dấu để ngăn ghi đè giữa hai phiên. Xóa thật cả danh sách. Audit không lưu tên chuyến đi, điểm đến, ghi chú hoặc nội dung việc. Không tạo lịch/nhắc tự động.

## M7g · Đếm ngược ngày
```mermaid
erDiagram
 households ||--o{ countdowns : contains
 users ||--o{ countdowns : creates
```
Migration 000017 thêm countdowns, household_id → households và created_by → users (hai quan hệ 1—N). Gồm name≤100, target_on DATE, category celebration/travel/goal/other, note≤500, version và timestamps. Index hộ/ngày/ID, tối đa 500 mục/hộ, phân trang 24. Số ngày không lưu DB: tính từ đầu ngày Việt Nam đến target_on; dương là còn ngày, 0 hôm nay, âm đã qua. Không lặp năm hoặc đồng bộ sang events.
Mọi truy vấn giới hạn hộ và membership hiện hành; dữ liệu chia sẻ cả hộ. Owner/member tạo; owner/tác giả sửa/xóa; viewer chỉ đọc. Ghi có khóa hộ/membership và version trong transaction, audit chỉ metadata, xóa thật. Bộ lọc upcoming mặc định (gồm hôm nay), past hoặc all, tìm theo tên.

## M7h · Quỹ tiết kiệm
```mermaid
erDiagram
 finance_books ||--o{ savings_goals : scopes
 savings_goals ||--o{ savings_entries : records
 users ||--o{ savings_goals : creates
 users ||--o{ savings_entries : writes
```
Migration 000018 tạo savings_goals: book_id, created_by, name, target BIGINT nguyên, target_on DATE tùy chọn, note, version và timestamps. Unique(book_id,id), index sổ/ngày/ID. savings_entries gồm book_id, goal_id, created_by, kind deposit/withdraw, amount BIGINT dương, occurred_on DATE, note, request_id UUID và timestamps. FK ghép book_id/goal_id ngăn liên kết khác sổ; unique book_id/request_id chống ghi trùng. Tối đa 100 quỹ/sổ, 1000 khoản/quỹ, phân trang 24 mục và lịch sử.
Số dư suy ra từ tổng góp trừ rút, không có số dư sửa tay hoặc liên kết ví. Target, amount và số dư tối đa 999.999.999.999 đồng, không âm, tính integer server/BigInt client. Sổ cá nhân chỉ chủ sở hữu; sổ hộ chia sẻ membership hiện hành, chỉ khi Book.enabled. Owner/member tạo và góp; owner/tác giả quỹ sửa mục tiêu và rút; viewer chỉ đọc. Mỗi ghi khóa sổ/quỹ và version tăng. Khoản ghi không sửa/xóa, điều chỉnh bằng khoản ngược chiều; chỉ xóa quỹ trống. Audit finance chỉ metadata.

## M7i · Sổ nợ riêng
```mermaid
erDiagram
 finance_books ||--o{ private_debts : personal_only
 private_debts ||--o{ debt_payments : tracks
```
Migration 000019 tạo private_debts: book_id, counterparty≤100, direction lend/borrow, principal BIGINT, started_on DATE, due_on nullable DATE, note≤240, version, timestamps. Unique(book_id,id), index sổ/hạn/ID. debt_payments có book_id/debt_id FK ghép, amount BIGINT, paid_on DATE, note, request_id UUID duy nhất trong sổ, voided_at nullable và timestamps. Index sổ/nợ/ngày/ID. Chỉ dùng book personal theo auth, không có cấp quyền hộ/đại gia đình; sổ phải đang bật.
Tiền 1–999999999999 đồng, số còn lại = gốc − tổng khoản trả chưa hủy, không âm. Hủy chỉ đặt voided_at để giữ dấu và hoàn lại số còn nợ; không thay giá trị gốc của khoản trả. Khóa sổ/nợ và version tăng khi ghi/hủy; UUID vẫn duy nhất cả sau hủy. Sau khi có bất kỳ lịch sử không đổi gốc/chiều vay/ngày bắt đầu hoặc xóa khoản nợ; được sửa tên, hạn và ghi chú. Tối đa 100 nợ/sổ, 1000 khoản trả/nợ, phân trang 24. Không tham chiếu ví hoặc tạo transactions; audit chỉ metadata.

## M7j · Bé nhà mình và hoàn thiện vòng đời tài chính
```mermaid
erDiagram
 users ||--o{ child_profiles : private_owner
 child_profiles ||--o{ child_records : contains
 users ||--o{ child_audits : metadata
```
Migration 000020: child_profiles có owner_user_id, tên gọi, birth_on, note, version và timestamps. child_records FK child_id cascade, kind milestone/growth/school/vaccine, status planned/done, recorded_on DATE, title, height_cm DECIMAL(5,1), weight_kg DECIMAL(6,3), note và timestamps. Không có bảng chia sẻ; không suy quyền hộ. Mỗi user tối đa 20 hồ sơ, mỗi bé 2000 nhật ký, trả 24/trang; index user/ID và child/ngày/ID. Số đo là số thập phân chính xác, nhập cm/kg dạng chuỗi, không đánh giá sức khỏe. Ngày ≥ ngày sinh; planned chỉ cho school/vaccine, done không tương lai. Chỉ ngày sinh 2000–hôm nay; không sửa ngày sinh khi còn nhật ký. Khóa user/profile, version profile tăng cho mọi lần ghi nhật ký. Xóa profile phải nhập lại tên, hard-delete toàn bộ nhật ký; audit chỉ user, hành động và ID, không lưu dữ liệu sức khỏe.
Migration 000021 thêm closed boolean default false vào savings_goals/private_debts, giữ dữ liệu hiện có. Chủ sổ xuất từng hồ sơ JSON cùng toàn bộ entries (gồm dấu hủy). State tăng version; quỹ đóng không thay tiền, nợ phải remaining=0 mới đóng. Closed chặn sửa/góp/rút/ghi trả/hủy. Purge riêng yêu cầu closed, version, tên chính xác và mật khẩu; xóa entries rồi cha trong transaction. Không xóa audit metadata và không đổi transactions M4. Đây là quy trình thay thế giới hạn chưa xóa lịch sử của M7h/M7i; DELETE cũ vẫn chỉ hồ sơ trống.

## M8a · Vận hành local
Migration 000022 tạo operation_runs chỉ cho CLI: kind, artifact_sha256, duration_ms, completed_at; không đường dẫn, tên người, nội dung hoặc secret, không expose API. Log backup/restore thành công ghi sau snapshot/verify, không đưa vào manifest của lần backup vừa tạo. Migration 000023 thêm transactions_balance_cover(book_id,wallet_id,kind,amount) và transactions_report_cover(book_id,occurred_on,kind,category_id,amount). Đổi report phân trang ID đã scope trước join và gộp query tổng; không đổi schema nghiệp vụ hoặc tiền. Hai index thêm chi phí lưu trữ/ghi, đo local trước khi áp dụng hosting.

## Quản lý trả góp (migration 000024)
`installment_contracts` thuộc finance_books, created_by → users; tên/đơn vị, principal/total BIGINT VND, terms, first_due_on, monthly_amount tùy chọn, note, version, closed. Một sổ có nhiều hợp đồng.
`installment_periods` gồm book_id/contract_id, sequence, due_on, amount. FK ghép (book_id,contract_id) → hợp đồng, unique(contract_id,sequence).
`installment_payments` thuộc kỳ bằng FK (book_id,contract_id,period_id); created_by → users, amount snapshot, paid_on, note, request_id UUID, voided_at. Mỗi kỳ có nhiều lần ghi lịch sử, chỉ một lần chưa void qua khóa transaction; unique(book_id,request_id). Có lịch sử khóa lịch tiền. Purge owner xóa payments → periods → contracts trong transaction, không cascade vô tình vào dữ liệu sổ khác.

```mermaid
erDiagram
  finance_books ||--o{ installment_contracts : scopes
  users ||--o{ installment_contracts : creates
  installment_contracts ||--|{ installment_periods : schedules
  installment_periods ||--o{ installment_payments : records
  users ||--o{ installment_payments : confirms
```
Phân quyền kiểm ở server trước mọi đọc/ghi/xuất, cá nhân chỉ chủ; hộ owner mọi khoản/member khoản mình/viewer đọc. Tổng tháng due_on và paid_on tách riêng, không liên kết transactions M4. Xem docs/INSTALLMENTS.md.

## Lịch sử trả góp nhập thiếu ngày
Migration 000025 chỉ đổi installment_payments.paid_on thành nullable; NULL nghĩa là nguồn đã xác nhận tích nhưng không có ngày thanh toán. Không giả định ngày đến hạn là ngày trả. Báo cáo thực đóng theo ngày loại NULL, summary.undated trả tổng riêng. Không đổi FK, sổ, version hoặc quy tắc paid_id. API tích mới vẫn required paid_on. Rollback chặn khi còn lịch sử NULL. Dữ liệu do người dùng yêu cầu nhập nằm trong DB local, không đưa vào migration/seed/test.

## Hồ sơ tài khoản (000026)
users thêm birth_on DATE, gender VARCHAR16, nickname VARCHAR60, national_id TEXT mã hóa (không index/tìm kiếm), avatar_path private. profile_family_shares có PK(user_id,family_group_id), FK users/family_groups, show_birth/show_gender/show_nickname/show_avatar mặc định false, timestamps; không có cờ chia sẻ CCCD. Mỗi lần đọc phải join membership hiện tại, không coi FK family_groups là đã có quyền.
tool_records thêm linked_user_id FK users nullable on delete set null, unique(family_group_id,linked_user_id); API chỉ cho module people, đúng thành viên family và owner, không ảnh hưởng assets/vehicles/bills. Cặp share/link chỉ làm lộ DTO whitelist được đồng ý, không sao chép dữ liệu profile vào details. Hồ sơ Bé nhà mình không tự nối; liên kết tài khoản cho hồ sơ bé chỉ theo quy tắc riêng migration 000032 bên dưới.

```mermaid
erDiagram
 users ||--o{ profile_family_shares : consents
 family_groups ||--o{ profile_family_shares : scopes
 users ||--o{ tool_records : optional_account_link
 family_groups ||--o{ tool_records : genealogy
```
Avatar file không public, DB giữ path UUID; response trả URL API có kiểm tra quyền và version hash. CCCD masked chỉ cho owner, ciphertext cần APP_KEY hiện có để giải mã. Xem docs/ACCOUNT_PROFILES.md.

## Ghi trả góp nhiều kỳ
Không đổi ERD/schema. Một request tạo nhiều installment_payments qua cùng Book, các FK ghép giữ nguyên. Khóa book/contract/period, kiểm quyền tác giả từng hợp đồng và version, tăng version hợp đồng một lần/nhóm trong một transaction. request_id đầu nhóm + UUIDv5 cho từng kỳ bảo vệ ghi trùng qua unique key hiện có; voided_at không giải phóng UUID. Không tạo bảng batch hoặc ghi số tiền/note vào finance_audits.

## Chia sẻ Bé nhà mình · 16/12/2026
Thay quy tắc M7j chỉ chủ đọc bằng opt-in chia sẻ (docs/CHILDREN.md). child_profiles giữ owner_user_id. child_household_shares một dòng/hồ sơ, child_id PK, owner_user_id, household_id. Unique child_profiles(id,owner_user_id) phục vụ FK child_share_profile; FK child_share_member(owner_user_id,household_id) → household_members(user_id,household_id) theo đúng thứ tự unique hiện có. Cả hai cascade khi nguồn bị xóa; gỡ membership không xóa hồ sơ. Share không sống lại khi tham gia lại.

```mermaid
erDiagram
  child_profiles ||--o| child_household_shares : shares
  household_members ||--o{ child_household_shares : author_membership
  child_profiles ||--o{ child_records : records
```

Người tạo quản lý, member/viewer khác chỉ đọc theo membership hiện tại đúng hộ share, không kế thừa đại gia đình. Nhật ký luôn qua profile đã cấp quyền; khóa user/profile/version/membership khi ghi. Không chép nội dung vào audit.

## Đại gia đình và tài khoản liên kết của hồ sơ bé · migration 000032
Nhóm nhật ký000035: mở rộng child_records.kind thêm memory/outing/birthday/daily/other, giữ4giá trị cũ và mọi bản ghi hiện hữu. Chỉ school/vaccine nhận planned; nhóm mới chỉ done, recorded_on không tương lai. Rollback chặn khi còn nhóm mới, không tự ánh xạ/xóa dữ liệu.

Media nhật ký000034: bảng child_record_photos giữ tên để bảo toàn dữ liệu; thêm mime default image/jpeg và request_id UUID nullable, unique(child_record_id,request_id). Không cap4ảnh ở mức record. Upload từng tệp xác thực qua profile/record/role/version; ảnh20MB, video100MB và điều chỉnh theo PHP server. Video giữ nguyên bytes, không metadata stripping/transcode; private endpoint kiểm quyền và Range. Nội dung lưu trước, tệp có idempotency riêng.

Ảnh nhật ký (migration000033): child_record_photos(id PK, child_record_id FK child_records cascade, path private, created_at). Tối đa4ảnh/nhật ký, không nhận path từ client; truy cập qua profile có quyền và cặp record/photo. Đọc ảnh no-store; xóa cha cascade metadata, dọn file sau commit. API ghi ảnh giữ khóa profile/version/editor. Xem docs/CHILDREN.md.

`child_family_group_shares` khóa `child_id`, lưu owner_user_id/family_group_id; FK ghép đến child_profiles(id,owner_user_id) và family_group_members(user_id,family_group_id), cascade khi hồ sơ hoặc membership tác giả bị gỡ. Một hồ sơ có thể đồng thời chia sẻ một hộ và một đại gia đình; mọi thành viên đúng group được xem, không có editor hoặc quyền ghi. Mỗi request group xác minh membership hiện tại, lọc đúng `family_group_id`; API và UI chặn mutation ở context này. Không lộ metadata hộ khi xem share group và ngược lại.

`child_profiles.linked_user_id` nullable, unique và FK users(id) on delete set null. Tác giả chỉ được gắn user đang là owner/member trong ít nhất một household/family group mà tác giả cũng là owner/member; không nhận owner từ client và không gắn một tài khoản vào nhiều hồ sơ. Tài khoản được link là người đọc trực tiếp của hồ sơ và mọi nhật ký bất kể space hiện hành, không có quyền sửa/xóa; un-link thu hồi quyền ngay. Avatar lấy từ users.avatar_path, chỉ qua ChildController avatar endpoint có auth/no-store; owner và tài khoản link thấy, family reader chỉ thấy khi linked account bật `show_avatar` cho đúng family và membership còn hiệu lực, household reader không đọc avatar. Không public URL/file. Không backfill hồ sơ cũ.

```mermaid
erDiagram
 child_profiles ||--o| child_family_group_shares : shares
 family_group_members ||--o{ child_family_group_shares : author_membership
 users o|--o{ child_profiles : linked_reader
```

## Quyền cùng ghi nhật ký bé · migration 000028
child_editors(child_id,user_id,household_id,timestamps), PK child/user; FK child/hộ → share child/hộ (unique mới), FK user/hộ → household_members(user_id,household_id), cả hai cascade delete. Người tạo giữ chủ sở hữu; grants chỉ tăng quyền ghi child_records, không quyền quản lý profile. Quyền luôn bị chặn bởi role viewer hiện tại. Grant rời hộ/thu hồi share không sống lại khi tham gia lại. child_audits thêm actor_user_id FK nullable; owner_user_id tiếp tục chủ hồ sơ. Version profile dùng chung để serialize cả hai phụ huynh.

## Metadata xe · 000029
Thêm tool_records.vehicle_type nullable enum car/motorcycle/electric_motorcycle và license_plate nullable varchar20, lưu dạng uppercase không dấu phân cách. Unique(household_id,license_plate) chống trùng trong hộ, không global, cho nhiều NULL. CHECK MySQL module vehicles hoặc cả hai cột NULL; ứng dụng kiểm tương tự trên SQLite. Không backfill bằng phân tích tên. Dữ liệu khác/ID/nhật ký/nhắc giữ nguyên, version tăng khi cập nhật. down từ chối nếu còn metadata để không xóa mất thông tin.

## Quản trị tài khoản đại gia đình
```mermaid
erDiagram
 family_group_members ||--o| family_account_admins : grants_capability
 family_groups ||--o{ family_account_households : delegates
 household_members ||--o{ family_account_households : owner_approves
 users ||--o{ family_group_members : joins
 users ||--o{ household_members : joins
```
family_account_admins PK(family_group_id,user_id), FK ghép → family_group_members(user_id,family_group_id), cascade. Chủ family implicit admin; capability chỉ hiệu lực cho member hiện tại, viewer không được admin. family_account_households PK(family_group_id,household_id), FK family cascade và FK(approved_by,household_id) → household_members(user_id,household_id) cascade. Runtime còn kiểm người phê duyệt là owner, không suy diễn liên kết hộ/family. Được thêm người đồng nghĩa người mới có quyền theo membership trong dữ liệu hộ dùng chung; admin không tự có membership. Không đổi role enum/policy module. users.must_change_password mặc định false; tài khoản provision mới bật true, bắt đổi mật khẩu trước API nghiệp vụ. Tạo tài khoản/membership/hộ mới/audit atomic, không overwrite email hoặc membership. [Chi tiết API/quyền](docs/FAMILY_ACCOUNTS.md).

## Admin sửa/reset · không đổi schema
Dùng users/profile fields, must_change_password, remember_token và sessions có sẵn. ManagedAccount::revision HMAC trên snapshot profile + password hash bằng APP_KEY, không lưu thêm cột, không trả dữ liệu gốc và không dùng làm auth. Mutation kiểm membership/cap hiện tại + hierarchy, khóa family/members/users và revision; đổi email hoặc reset hủy target sessions, reset đồng thời rotate remember_token và buộc đổi password. CCCD/consent không tham gia payload admin. File mới private được dọn khi transaction lỗi, file cũ chỉ xóa sau commit. Quyền reset có ảnh hưởng mọi không gian của target như docs/FAMILY_ACCOUNTS.md.

## Định danh tài khoản và liên hệ · Migration 000031

```mermaid
erDiagram
 users {
  bigint id PK
  varchar username UK "required, lowercase, 3-40"
  varchar email UK "nullable"
  varchar phone_1 "nullable"
  varchar phone_2 "nullable"
  varchar facebook "nullable"
  varchar zalo "nullable"
  varchar tiktok "nullable"
  varchar instagram "nullable"
  varchar hometown "nullable"
  varchar address "nullable"
  varchar occupation "nullable"
  varchar bio "nullable"
  varchar payment_qr_path "nullable, private storage, hidden"
  int payment_qr_version "default0, optimistic concurrency"
 }
```

Không đổi FK/membership/tenant. username unique được điền chỉ vào cột mới từ email legacy, không đổi trường cũ. Email unique cho phép nhiều NULL. Contacts chỉ self/target can_manage của admin; không đưa vào DTO gia phả hoặc chia sẻ ngầm theo hộ. CCCD encrypted/hidden legacy giữ nguyên nhưng API không đọc/trả/nhận ghi/xóa. Revision admin gồm mọi trường mới; ghi username/email cần mật khẩu, rotate remember_token/hủy session cũ. Mã mời vẫn theo email; xem docs/USER_IDENTITY.md. Migration down chặn khi users còn dữ liệu.

### Liên kết bản ghi tiện ích với Thu chi
`tool_logs`, `purchase_batches` và `installment_payments` có hai cột nullable `finance_book_id` / `finance_transaction_id` với FK ghép tới `transactions(book_id,id)`. Các bản ghi nguồn cũ giữ trạng thái chưa liên kết; không backfill bằng cách dò đoán. Xem migration `2026_12_18_000039_link_utility_records_to_finance.php`.
# Bổ sung000040 · 18/12/2026

`events.reminder_time` CHAR(5) mặc định08:00 và `reminder_repeat_days` unsigned tinyint mặc định0; API giới hạn0/1/3/7. Không thay scope/FK, không thay unique inbox_occurrence/one_push_per_device. Nhắc lặp dùng `due_on` riêng trên inbox hiện có; xem docs/HOME_FEATURES.md. Migration down chặn khi còn cấu hình khác mặc định để không làm mất tùy chọn.

# Bổ sung danh mục Hiếu hỉ · 20/12/2026

Migration 000048 không thay schema. Chỉ bổ sung danh mục expense Hiếu hỉ cho finance_books chưa có Hiếu hỉ/Hiếu hỷ, không khôi phục danh mục đã ẩn hoặc đổi dữ liệu giao dịch. Khóa book khi kiểm tra/thêm. Down giữ dữ liệu để tránh xóa danh mục đã dùng. Lọc giao dịch theo category_id và ghi chú qua đúng Book trước phân trang/tổng/export. Người dùng đã hủy yêu cầu sổ hiếu hỉ độc lập; không có bảng hoặc đồng bộ hai sổ.

# Màu tài khoản · 20/12/2026

Migration000049 thêm users.color_theme VARCHAR16 NOT NULL default jade. API whitelist sáu giá trị jade/blue/purple/rose/orange/brown và cập nhật self-only. Không dữ liệu không gian hoặc tài chính, không tạo bảng/cấp quyền mới. Đã áp dụng migration riêng local, không seed/reset.

# Ảnh Thu chi · 20/12/2026

Migration000050 tạo finance_transaction_photos với FK ghép (book_id,transaction_id) → transactions(book_id,id) cascade. ID/path unique, created_at, index(book_id,transaction_id,id). Migration000051 thêm mime mặc định image/jpeg và upload_uuid nullable, unique(book_id,upload_uuid) chống gắn lại video. Tổng6ảnh/video/giao dịch. Ảnh được GD chuẩn hóa, video giữ nguyên byte/metadata, DTO không path. Thu hồi quyền theo Book/membership/enabled. Xóa metadata cùng DB transaction, dọn file sau commit; rollback dọn file mới. Không nhân bản/định kỳ tệp. Down000051 chặn khi còn video; down000050 chặn khi có dữ liệu. Xem docs/FINANCE_PHOTOS.md.

# Truyện tranh · 25/12/2026

Migration000054 tạo comic_progress(user_id FK cascade, series, volume, page, updated_at), unique(user_id,series,volume). Tiến độ riêng từng tài khoản; truyện dùng chung mọi tài khoản đăng nhập, không theo hộ/đại gia đình. Danh mục và trang là tệp trong storage/app/comics, không ở DB. Xem docs/COMICS.md.

