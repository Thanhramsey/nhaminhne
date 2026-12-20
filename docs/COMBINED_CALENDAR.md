# Lịch hộ kèm đại gia đình

19/12/2026: mặc định khi chọn hộ, Trang chủ (Cần nhớ/30ngày tới) và Lịch âm dương hiển thị sự kiện hộ cùng sự kiện đại gia đình mà chính tài khoản đang là thành viên. Không suy ra quyền từ chủ hộ, hộ liên kết, capability admin tài khoản hoặc tài khoản người khác cùng hộ. API kiểm membership hiện tại mỗi truy vấn; viewer vẫn đọc theo quyền lịch gốc. Không mở lịch hộ khác hoặc sự kiện cá nhân khác, không chạm dữ liệu tài chính.

## Giao diện
- VSelect **Lịch hiển thị** ở Trang chủ/lịch hộ: Hộ + đại gia đình (mặc định), Chỉ hộ gia đình. Lưu lựa chọn boolean theo user/scope/id trên thiết bị, không lưu sự kiện. Cá nhân và đại gia đình đang chọn vẫn có phạm vi lịch như cũ.
- Sự kiện kèm có nhãn tên đại gia đình ở Cần nhớ/30ngày tới/chi tiết ngày và nhãn truy cập của ô lịch. GET trả source_scope/source_space_id/source_name/aggregated.
- Aggregated luôn editable=false trong hộ. Bấm Mở lịch gốc tại chi tiết ngày chuyển qua switchSpace hiện có, giữ URL tháng/ngày và hiệu ứng chuyển không gian; tại family mới xem/sửa theo quyền gốc. Không tự hiện form sửa với path hộ.
- Hoàn thành/Để mai/Mở lại gọi endpoint reminder của family gốc và vẫn chỉ thay trạng thái auth, không trạng thái chung của người khác. Server kiểm membership hiện hành ở endpoint gốc. Sự kiện mới vẫn tạo ở không gian đang chọn.

## Nhắc và chống trùng
- Trung tâm Thông báo của hộ mặc định đọc nhắc hộ + các family được phép (cộng nhắc mùng1/rằm riêng như trước), hiển thị tên nguồn; không phụ thuộc bộ lọc calendar UI để chạm Push vẫn tìm được lời nhắc. Child-notification feed toàn tài khoản giữ hành vi trước.
- Không copy/tạo thêm event hay đăng ký Push. Dùng ID/occurrence/state/inbox/delivery cũ, frontend dedupe ID giữa các trang. Thao tác đổi view không reset lịch hoặc phát nhắc hai lần. Batch/Push không thay đổi.
- Bộ lọc Chỉ hộ chỉ thay view, không tắt Push. Rời family/thu hồi membership ngăn đọc và thao tác ở lần request kế tiếp; không cache API/SW. Không quảng cáo revoke xóa được dữ liệu đã hiển thị hoặc Push đã gửi.

## Kỹ thuật/API
CalendarScope.readableEvents(includeFamily) mở rộng **chỉ** household_id bằng OR family_group_id thuộc subquery membership auth. CalendarScope.events vẫn strict cho save/delete/reminder. CalendarController index phân trang50 như cũ, from/to/recurrence giữ nguyên, source labels lấy batch qua membership, không N+1. Nhắc sử dụng Inbox::entries/auth + eventIds(scope-family-ownLunar), unique cũ.

GET `/calendar/household/{id}/events` thêm include_family0|1, default1; scope khác bỏ qua hiệu lực include. POST notifications scope hộ cũng hỗ trợ include_family (default1); client không truyền bộ lọc view sang inbox. PUT read chặn notice không còn quyền. Không nhận danh sách family từ client, không migration/đổi schema.

File: CalendarScope.php, CalendarController.php, InboxController.php; calendar/events.ts, CalendarShell.vue, shell.css; reminders/inbox.ts (DTOsource_name), NoticePanel.vue. useEvents theo dõi cùng date/filter trong một watch để tránh load lặp do handler thủ công; giữ paginator server và no-store.

## Kiểm tra
PHP syntax3file, vue-tsc và build web/PWA85precache đạt; còn cảnh báo main/PDF>500KB. Không chạy test/lint, không đọc/sửa dữ liệu thật, gửi Push, commit hoặc deploy. Chưa UAT mobile/desktop/cross-tenant/hosting. Cần người dùng kiểm: có/không membership, viewer và chủ hộ không có quyền family, nhiều family trùng tiêu đề, revoke, filter nhớ/reset scope, ngày âm/dương/lặp, nguồn sửa đúng scope, mark chỉ auth, inbox khi view Chỉ hộ và không gửi trùng.
