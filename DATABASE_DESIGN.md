# Thiết kế dữ liệu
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

Ở các module mới chỉ một trong owner_user_id, household_id, family_group_id có giá trị, kiểm tra cả DB và request. Tách phạm vi trước tìm kiếm, thống kê, phân trang, export và tải file. Thêm index theo phạm vi và ngày. Timestamp UTC, hiển thị Asia/Ho_Chi_Minh, sự kiện cả ngày dùng DATE. Chưa có bảng tài chính.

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
