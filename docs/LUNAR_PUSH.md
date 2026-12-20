# Push mùng 1 và rằm

19/12/2026: theo lựa chọn mới, Push hiện tiêu đề mùng1/rằm và ngày sự kiện/ngày giờ nhắc thay câu chung. Không đổi lịch/thiết lập/chống trùng; kiểm lại recipient/visible/read/done/hoãn trước tạo payload. Cần nhận SW mới. Xem PUSH.md.

## Sử dụng và kích hoạt
Lịch → Xem ngày → Nhắc mua đồ thắp hương. Mặc định bật, trước3ngày lúc08:00 Việt Nam; chọn0–30ngày và giờ theo bước15phút (0 là đúng ngày). Cấu hình theo tài khoản, dùng chung các thiết bị/không gian; không cấu hình thay người khác hoặc theo hộ.

Cập nhật/mở app có mạng một lần để ghi cấu hình lên server. Khi chưa có bản ghi server, client nhập cấu hình local cũ (giữ lựa chọn tắt); sau đó server là nguồn chính. Không có backfill hàng loạt vào tài khoản chưa từng mở bản app mới. Từng thiết bị vẫn cần opt-in Push, HTTPS/localhost hợp lệ, Service Worker; iPhone dùng PWA đã thêm vào Màn hình chính. API trả push_ready theo cấu hình/heartbeat scheduler, không phải bằng chứng điện thoại đã nhận. UI báo chưa kích hoạt đầy đủ khi server thiếu điều kiện; DeviceSettings tiếp tục kiểm quyền/đăng ký thiết bị.

Push kể cả đóng PWA dùng scheduler/Batch/VAPID hiện có, không endpoint cron hay tiến trình mới. Thiếu cấu hình/scheduler thì chưa gửi nền; lời nhắc khi mở app vẫn có. Thời gian thực tế có thể trễ theo chu kỳ worker/mạng/quyền hệ điều hành. Không tự gửi thử/chạy worker/bật Cron hay đổi khóa trong lần phát triển.

## Lịch và chống trùng
- LunarReminders dùng chính Calendar/Recurrence và resources/lunar-months.json hiện có, không API ngoài/thuật toán mới. Quét ngày dân sự UTC+7 dưới dạng UTC-midnight, giới hạn2000–2099; cả tháng thường và nhuận, ngày âm1/15.
- Sinh trước60ngày, gia hạn tự động trước mỗi batch của user và khi đồng bộ inbox. Mỗi ngày lễ một event personal/once, owner/creator auth user, lead_days/giờ theo cấu hình; unique(user,occurrence) và event_id unique. Không nhận user/event/tenant từ client. Lịch sử tự động giữ30ngày; không lặp gửi mỗi ngày.
- Inbox sync/read thêm **chỉ** event mùng1/rằm của chính auth vào scope đang xem. Không lẫn sự kiện cá nhân khác hoặc thu chi; DTO personal_lunar đánh dấu nguồn. Vì vậy chạm Push khi đang ở hộ/đại gia đình vẫn thấy lời nhắc. Event calendar auto chỉ hiển thị trong lịch cá nhân, bấm notice có thể xem ngày trong lịch hiện tại.
- Dùng unique inbox-occurrence và delivery-device cũ, kiểm auth/read/done/hoãn/device/account trước gửi. Mỗi mốc chỉ Push trong ngày đến hạn từ giờ đã chọn; không gửi bù ngày đã qua. kind/tag lunar riêng, màn khóa chỉ câu nhắc chuẩn bị mùng1/rằm, không hồ sơ/nội dung riêng.
- Tắt hoặc đổi cấu hình xóa các event tự động cũ cùng state/inbox/delivery và sinh lại nếu bật; không đụng sự kiện tự tạo, giấy tờ hay nhật ký. Không đổi nội dung người dùng. Form nói rõ đặt lại nhắc. Gửi đang trên mạng không thể thu hồi.
- Không cho sửa/xóa event quản lý qua CalendarController; thay đổi ở cấu hình Xem ngày. Giữ giao diện cảnh báo trong app/kỳ gần nhất, cập nhật ngày khi focus/qua nửa đêm như trước.

## API và dữ liệu
Migration000044: lunar_reminder_settings PK/FK user_id, enabled,days_before,reminder_time,version,timestamps; lunar_reminder_events PK(user_id,occurrence),event_id unique/FK cascade. Không thêm thuộc tính tôn giáo vào profile, không lưu thông tin sức khỏe/tài chính. Rollback chặn khi còn cấu hình.

GET/PUT `/api/v1/me/lunar-reminders`, Sanctum/CSRF/no-store/throttle30. GET không ghi, trả exists,enabled,days_before,reminder_time,version,push_ready. PUT đúng bốn trường enabled/days_before/reminder_time/version; version0 tạo mới,409 stale,422 validation/trường ngoài whitelist. Khóa user+settings, thay cấu hình và event trong transaction, cùng giá trị giữ trạng thái/phiên bản; không tự replay ghi. Sync worker kiểm account active và khóa user/settings, không trùng khi chạy đồng thời.

Client dedupe GET giữa Trang chủ/Xem ngày, đồng bộ lại khi focus, lưu local chỉ làm fallback không phải nguồn Push. Lỗi ghi giữ cấu hình cũ và báo tải lại; không báo đã lưu khi offline. Chưa có cấu hình server mới nhập local một lần, không ghi đè cấu hình server từ thiết bị khác.

## Trạng thái kiểm tra
Migration000044 đã áp dụng local. Cú pháp PHP, TypeScript, route:list và build PWA đạt. Không test/lint/worker/gửi thử hoặc dùng bản ghi thật; chưa UAT thiết bị/hosting, không coi Push đã nhận thực tế. Cần kiểm:0/3/30ngày/giờ Việt Nam, tháng nhuận/cuối2099, account riêng/viewer/cross-tenant, đồng bộ hai máy/stale version/offline, tắt/đổi giờ/read trước worker, nhiều scope không gửi trùng và app đóng trên iPhone/Android.
