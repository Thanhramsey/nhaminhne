# Giấy tờ và hạn nhắc

## Cách sử dụng
Tiện ích → Giấy tờ & hạn nhắc (hoặc menu desktop). Có ở cá nhân và hộ; đại gia đình chỉ xem được các giấy tờ hộ đã chủ động chia sẻ. Ghi tên giấy tờ/người sử dụng, loại bảo hiểm/đăng kiểm/hộ chiếu/giấy khai sinh/khác, ngày hết hạn tùy chọn và ghi chú. Không nhập số hộ chiếu/CCCD.

Có thể đính kèm tối đa5 tệp PDF/JPG/PNG mỗi giấy tờ, mỗi tệp tối đa10MiB. Tệp được lưu riêng tư; tên gốc và đường dẫn lưu không được trả về API. Mỗi lần xem/tải đều kiểm tra lại quyền hiện hành và trả `private, no-store`. Không có giới hạn tổng số tệp tại UI ngoài giới hạn từng giấy tờ/dung lượng hosting.

Mặc định nhắc trước30ngày,7ngày và đúng ngày,08:00 Việt Nam. VSelect cho chọn tối đa8mốc riêng biệt từ0–30ngày và giờ theo bước15phút; bỏ tất cả mốc để tắt nhắc. Có thể bỏ ngày hết hạn; khi đó không tạo mốc nhắc và không nhận lead_days khác rỗng. Không tự gia hạn hay suy đoán ngày từ hồ sơ xe. Giấy tờ hộ chia sẻ với mọi thành viên hộ, kể cả viewer; dùng không gian cá nhân cho giấy tờ riêng.

Danh sách có tìm tên, lọc loại, đến hạn trong30ngày hoặc đã hết hạn,12mục/trang và lựa chọn thẻ/danh sách. Ngày hiện tại tính phía server Asia/Ho_Chi_Minh. Sửa/xóa ở mép phải; thêm/sửa và xác nhận xóa dùng VDialog. Form nhóm thông tin, tệp, hạn và chia sẻ; công tắc hạn sử dụng cho phép tắt hạn và lịch nhắc. Form ghi rõ phạm vi xem của hộ và tùy chọn chia sẻ với đại gia đình.

## Link chia sẻ ra bên ngoài
Người được quản lý giấy tờ chọn **Chia sẻ** tại từng tệp đã lưu, tạo link rồi sao chép hoặc mở menu chia sẻ của thiết bị. Mỗi link mở đúng một tệp trong 24 giờ, không yêu cầu tài khoản hay mật khẩu; tối đa 10 link chưa hết hạn mỗi tệp. Link chỉ hiện khi vừa tạo, không thể xem lại; có thể tạo link khác hoặc thu hồi từng link trong danh sách. Khi phản hồi tạo link bị mất, tải lại danh sách trước khi thử lại; không tự phát lại yêu cầu ghi. Không tự gửi link.

Bất kỳ ai có link đều có thể mở, tải và chuyển tiếp. Thu hồi, hết hạn hoặc xóa tệp không xóa được bản người nhận đã tải. Xóa tệp/giấy tờ hoặc gỡ thành viên hộ đã tạo link thu hồi các link liên quan. Mỗi lần mở kiểm lại tài khoản tạo chưa bị xóa mềm, không bị buộc đổi mật khẩu và phiên bản tài khoản, cùng quyền quản lý hiện tại trong hộ; link ngừng hoạt động khi người tạo bị hạ xuống viewer hoặc bị buộc đổi mật khẩu và có thể hoạt động lại nếu điều kiện được khôi phục trước khi hết hạn. Người xem family/viewer không được tạo hoặc thu hồi link.

Link chỉ dùng HTTPS, kể cả khi mở; proxy kết thúc TLS cần được Laravel nhận diện HTTPS qua cấu hình **trusted proxy giới hạn đúng proxy vận hành**. Nếu không nhận diện được, server từ chối tạo/mở link; không tin tùy tiện header chuyển tiếp từ Internet. Mã truy cập nằm ở fragment của link, được gửi trong body POST khi xem thay vì đường dẫn/query API; server chỉ lưu hash và không ghi mã vào audit. Bản thân link là bí mật: người nhận, ứng dụng chia sẻ, lịch sử và clipboard có thể giữ link. Không nhúng nội dung tệp vào preview. PWA không cache API/tệp; người nhận cần mạng. Khả năng hiển thị PDF và menu chia sẻ tùy trình duyệt/thiết bị; có nút mở tệp trong tab mới.

## Quyền và đồng bộ nhắc
- Personal resolve auth id; household kiểm membership hiện tại qua CalendarScope. Owner quản lý tất cả, member tạo/quản lý giấy tờ mình tạo, viewer chỉ đọc. Không nhận tenant/creator/event_id từ body.
- Tệp trong không gian cá nhân chỉ chủ tài khoản đọc/quản lý. Giấy tờ hộ đọc được bởi mọi thành viên hộ, kể cả viewer. Chỉ owner hoặc member được phép quản lý giấy tờ theo quy tắc creator hiện hành mới có thể thêm/gỡ tệp hoặc thay đổi chia sẻ.
- Chia sẻ với đại gia đình mặc định tắt và chỉ chọn được một nhóm đang liên kết rõ ràng với hộ. Thành viên hiện tại của nhóm đó chỉ xem/tải; không tạo, sửa, xóa hoặc chia sẻ lại. Mỗi lần đọc/tải đều kiểm tra membership nhóm và liên kết hộ còn được chủ hộ hiện tại phê duyệt. Gỡ liên kết xóa quyền chia sẻ nhưng giữ giấy tờ và tệp trong hộ; các thành viên hộ vẫn truy cập theo quyền hộ.
- Ghi khóa user/hộ, membership, bản ghi và version; lưu giấy tờ + toàn bộ event/pivot trong transaction. Tối đa500giấy tờ/không gian. Audit chỉ actor/scope/action/ID, không tên/ghi chú.
- Tệp gỡ sau khi transaction commit; tệp mới dọn nếu transaction rollback. Việc dọn ghi log chỉ số lượng tệp, không ghi tên, đường dẫn hoặc nội dung.
- Mỗi mốc tạo một event một lần, cùng ngày hết hạn nhưng lead_days khác nhau. Dùng Inbox/Batch/Push hiện có và unique delivery, không thêm cron/worker/route chạy nền. Đến mốc có lời nhắc trong ứng dụng; Push khi đóng PWA cần thiết bị opt-in và cấu hình/scheduler hiện có đang hoạt động. Không cam kết nhận đúng từng phút hay gửi thông báo bù các mốc đã qua.
- Các mốc hiện riêng trong lịch, tiêu đề ghi trước bao nhiêu ngày. Hoàn thành/hoãn một mốc chỉ áp dụng mốc đó và tài khoản hiện tại. Sửa/xóa event quản lý này trực tiếp trong lịch bị chặn; đổi từ màn Giấy tờ.
- Sửa ngày/giờ/danh sách mốc xóa event cũ (cascade state/inbox/delivery) và tạo lịch mới, đặt lại trạng thái cho mọi người. Form có lời giải thích trước lưu. Sửa tên/loại/ghi chú giữ event/state/delivery, chỉ cập nhật tiêu đề. Xóa giấy tờ xóa cả các event đi kèm, có hộp xác nhận.

## Dữ liệu và API
Migration000042 bổ sung document_deadlines và document_deadline_events, không thay bảng/enum registry hiện có. Bản ghi có đúng một owner_user_id/household_id (CHECK MySQL); FK, index theo tenant+expires_on+id, version. Pivot FK→deadline/event, event_id unique.

Migration000055 cho phép expires_on NULL và thêm document_deadline_files cùng document_deadline_family_shares. Tệp metadata không lưu tên gốc, share có tối đa một dòng/giấy tờ và FK ghép theo đúng hộ cùng liên kết gia đình. Rollback bị chặn khi còn tệp, chia sẻ hoặc giấy tờ không hạn. Chỉ chạy migration ở môi trường đã được chủ dự án cho phép; không tự áp dụng lên DB người dùng.

| API dưới /api/v1 | Nội dung |
| --- | --- |
| GET documents/{scope}/{space} | `scope=personal|household`; q,category,status=all/soon/expired,page; items,count,last_page,today,share_options; lead_days array và can_manage |
| GET documents/family_group/{id} | Chỉ giấy tờ được chia sẻ rõ ràng với nhóm hiện tại; chỉ xem/tải, 404 nếu không còn là thành viên |
| POST documents/{scope}/{space} | name,category,expires_on nullable,reminder_time,lead_days[],note; hộ có thể gửi shared_family_group_id; multipart thêm files[] và lead_days_json;204 |
| PUT documents/{scope}/{space}/{id} | Trường như POST + version; multipart có thể gửi remove_file_ids[];204 |
| DELETE documents/{scope}/{space}/{id} | version;204 |
| GET documents/{scope}/{space}/{id}/files/{file} | Tệp private; `download=1` để tải về. Scope family_group chỉ đọc |
| GET/POST documents/{personal\|household}/{space}/{id}/files/{file}/shares | Người quản lý liệt kê `{items:[{id,expires_at}]}` hoặc tạo link `{id,token,expires_at}` một lần; POST HTTPS, tối đa 10 link chưa hết hạn/tệp |
| DELETE documents/{personal\|household}/{space}/{id}/files/{file}/shares/{share} | Người quản lý thu hồi link thuộc đúng tệp |
| POST document-shares/view | HTTPS, không cần đăng nhập; body `{token}`, trả đúng tệp khi link còn hạn và người tạo còn quyền; 404 khi link không hợp lệ/hết hạn/thu hồi |

Các route quản lý dùng Sanctum/CSRF; route xem link là ngoại lệ không đăng nhập, được giới hạn60/phút. Tất cả no-store; quản lý link throttle30/phút. Các route giấy tờ cũ giới hạn60/phút đọc/tạo/tệp,20/phút sửa/xóa. 403 viewer/khác tác giả hoặc thiếu HTTPS,404 ngoài tenant/link không hợp lệ,409 version cũ,422 validation. Tệp tối đa5/giấy tờ,10MiB/tệp, chỉ PDF/JPG/PNG. Migration000055 và000056 phải được áp dụng có kiểm soát trước code mới.

## Trạng thái kiểm tra
Các kiểm tra ban đầu của chức năng nhắc lịch và đính kèm/chia sẻ hộ được ghi trong IMPLEMENTATION_STATUS.md. Migration000055/000056 đã áp dụng vào DB hiện hành theo xác nhận của người dùng; bản frontend mới đã công bố qua tunnel. Link ngoài chưa được kiểm thử chức năng hoặc UAT thiết bị, HTTPS qua proxy chưa được xác minh; không tải hoặc gửi giấy tờ thật.
