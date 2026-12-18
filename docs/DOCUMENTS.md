# Giấy tờ và hạn nhắc

## Cách sử dụng
Tiện ích → Giấy tờ & hạn nhắc (hoặc menu desktop). Có ở cá nhân và hộ, không có đại gia đình. Tên giấy tờ/người sử dụng, loại bảo hiểm/đăng kiểm/hộ chiếu/khác, ngày hết hạn, ghi chú tùy chọn. Không cần nhập số hộ chiếu/CCCD hoặc tải bản chụp giấy tờ.

Mặc định nhắc trước30ngày,7ngày và đúng ngày,08:00 Việt Nam. VSelect cho chọn tối đa8mốc riêng biệt từ0–30ngày và giờ theo bước15phút; bỏ tất cả mốc để tắt nhắc. Không tự gia hạn hay suy đoán ngày từ hồ sơ xe. Giấy tờ hộ chia sẻ với mọi thành viên hộ, kể cả viewer; dùng không gian cá nhân cho giấy tờ riêng.

Danh sách có tìm tên, lọc loại, đến hạn trong30ngày hoặc đã hết hạn,12mục/trang và lựa chọn thẻ/danh sách. Ngày hiện tại tính phía server Asia/Ho_Chi_Minh. Sửa/xóa ở mép phải; thêm/sửa và xác nhận xóa dùng VDialog.

## Quyền và đồng bộ nhắc
- Personal resolve auth id; household kiểm membership hiện tại qua CalendarScope. Owner quản lý tất cả, member tạo/quản lý giấy tờ mình tạo, viewer chỉ đọc. Không nhận tenant/creator/event_id từ body.
- Ghi khóa user/hộ, membership, bản ghi và version; lưu giấy tờ + toàn bộ event/pivot trong transaction. Tối đa500giấy tờ/không gian. Audit chỉ actor/scope/action/ID, không tên/ghi chú.
- Mỗi mốc tạo một event một lần, cùng ngày hết hạn nhưng lead_days khác nhau. Dùng Inbox/Batch/Push hiện có và unique delivery, không thêm cron/worker/route chạy nền. Đến mốc có lời nhắc trong ứng dụng; Push khi đóng PWA cần thiết bị opt-in và cấu hình/scheduler hiện có đang hoạt động. Không cam kết nhận đúng từng phút hay gửi thông báo bù các mốc đã qua.
- Các mốc hiện riêng trong lịch, tiêu đề ghi trước bao nhiêu ngày. Hoàn thành/hoãn một mốc chỉ áp dụng mốc đó và tài khoản hiện tại. Sửa/xóa event quản lý này trực tiếp trong lịch bị chặn; đổi từ màn Giấy tờ.
- Sửa ngày/giờ/danh sách mốc xóa event cũ (cascade state/inbox/delivery) và tạo lịch mới, đặt lại trạng thái cho mọi người. Form có lời giải thích trước lưu. Sửa tên/loại/ghi chú giữ event/state/delivery, chỉ cập nhật tiêu đề. Xóa giấy tờ xóa cả các event đi kèm, có hộp xác nhận.

## Dữ liệu và API
Migration000042 bổ sung document_deadlines và document_deadline_events, không thay bảng/enum registry hiện có. Bản ghi có đúng một owner_user_id/household_id (CHECK MySQL); FK, index theo tenant+expires_on+id, version. Pivot FK→deadline/event, event_id unique. Rollback chặn khi còn giấy tờ. Đã áp dụng local, không seed/reset hoặc tạo bản ghi thật.

| API dưới /api/v1 | Nội dung |
| --- | --- |
| GET documents/{scope}/{space} | q,category,status=all/soon/expired,page; items,count,last_page,today; lead_days array và can_manage |
| POST documents/{scope}/{space} | name,category,expires_on,reminder_time,lead_days[],note;204 |
| PUT documents/{scope}/{space}/{id} | Trường như POST + version;204 |
| DELETE documents/{scope}/{space}/{id} | version;204 |

Auth Sanctum/CSRF, no-store. Throttle60/phút route danh sách/tạo,20/phút sửa/xóa. 403viewer/khác tác giả,404ngoài tenant,409version cũ,422validation. Migration phải áp dụng trước khi chạy code CalendarController mới.

## Trạng thái kiểm tra
Đã kiểm cú pháp PHP, TypeScript, route:list và build frontend/PWA. Theo yêu cầu hiện tại, không chạy test/lint, không tạo dữ liệu thử, không gửi Push hay kiểm thiết bị thật. Chưa nghiệm thu chéo tenant/viewer, mốc30/7/0, đổi lịch/cascade hoặc scheduler/hosting. Người dùng cần tự kiểm các ca này. Không triển khai production.
