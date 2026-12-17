# Bé nhà mình · chia sẻ hồ sơ và liên kết tài khoản

Cá nhân quản lý hồ sơ do mình tạo. Tác giả có thể chia sẻ trọn hồ sơ và nhật ký với một hộ và một đại gia đình (độc lập nhau); người xem chỉ nhận hồ sơ được chia sẻ đúng không gian đang mở. Không tự đồng bộ gia phả, suy diễn quan hệ hoặc chia sẻ dữ liệu cũ khi nâng cấp.

## Quyền truy cập

- Tác giả quản lý hồ sơ, chia sẻ/thu hồi, liên kết/huỷ liên kết tài khoản, sửa/xóa hồ sơ và nhật ký. Xóa hồ sơ cần gõ lại tên và xóa cascade nhật ký.
- Thành viên hộ có share được xem. Tác giả có thể chọn editor theo hộ để cùng ghi nhật ký; viewer hộ chỉ xem. Editor không được sửa hồ sơ.
- Mọi thành viên của đúng đại gia đình được chia sẻ chỉ xem hồ sơ và nhật ký. Không cấp quyền ghi từ đại gia đình; khi mở không gian đại gia đình, UI và API đều chặn ghi.
- Tài khoản được tác giả liên kết có thể xem hồ sơ và toàn bộ nhật ký ở mọi không gian. Tài khoản liên kết không sửa/xóa; tác giả vẫn kiểm soát hồ sơ. Mỗi tài khoản chỉ liên kết với một hồ sơ bé. Khi bỏ liên kết, quyền đọc bị thu hồi ở request tiếp theo.
- Quyền chia sẻ đại gia đình không làm lộ tên không gian hộ và ngược lại. Người rời hộ/đại gia đình mất quyền ở request tiếp theo; share đại gia đình của tác giả bị xóa bằng FK khi tác giả rời nhóm, hồ sơ và nhật ký vẫn còn riêng.
- Avatar lấy từ tài khoản liên kết. Tác giả/tài khoản liên kết được xem ảnh; người xem đại gia đình chỉ thấy ảnh nếu chính tài khoản bé đã bật `show_avatar` cho đúng group và vẫn là thành viên group. Viewer hộ không được xem avatar tài khoản; chỉ thấy biểu tượng mặc định. Endpoint ảnh riêng tư kiểm tra lại quyền hiện tại; luôn trả `private, no-store`.

## Dữ liệu/API

Migration 000027 tạo `child_household_shares`; 000028 tạo `child_editors`; 000032 thêm `child_profiles.linked_user_id` nullable, unique, FK `users` (xóa tài khoản thì bỏ liên kết) và `child_family_group_shares`. Bảng share đại gia đình khóa `child_id`, FK ghép đến đúng chủ hồ sơ và membership `family_group_members`; gỡ membership tác giả tự thu hồi share. Không backfill/hé lộ hồ sơ hiện hữu.

`GET /children?household=ID` và `GET /{id}/records?household=ID` yêu cầu membership hộ và chỉ trả share của đúng hộ (cùng hồ sơ được liên kết trực tiếp với tài khoản đang đăng nhập). Tham số `family_group=ID` tương tự cho đúng đại gia đình. Không có scope, API trả hồ sơ do tác giả tạo và hồ sơ gắn với tài khoản hiện tại. Mọi lần đọc bản ghi đều lọc qua hồ sơ đã cấp quyền.

`POST/PUT` hồ sơ nhận `shared_household_id`, `shared_family_group_id`, `linked_account_user_id` nullable; thiếu key khi PUT giữ giá trị cũ, NULL thu hồi. Chỉ tác giả sửa các liên kết; tài khoản được gắn phải là thành viên owner/member trong hộ/đại gia đình mà tác giả cũng thuộc, tài khoản không được gắn trùng. Không nhận owner từ client. Chia sẻ đại gia đình luôn chỉ đọc; không nhận editor cho đại gia đình. Khóa user/profile/membership và version trong transaction. API avatar kiểm quyền lại theo query scope và không để URL ảnh công khai; consent avatar theo từng family hiện hành vẫn do chính tài khoản bật.

Giữ giới hạn 20 hồ sơ/tác giả, 2000 nhật ký/bé, 24 bản ghi/trang. Ngày phải từ ngày sinh; trạng thái done không tương lai; chỉ lịch học/tiêm hỗ trợ planned. Không chẩn đoán, tính BMI, đánh giá phát triển hoặc tự đề xuất lịch tiêm. Không log nội dung hồ sơ/số đo/nhật ký và không cache API/ảnh.

## Giao diện và vận hành

Màn Bé nhà mình có trong Cá nhân, Hộ và Đại gia đình. Đại gia đình chỉ hiện hồ sơ đã chia sẻ đúng nhóm và chế độ chỉ xem. Form dùng VSelect; vùng chọn quyền editor dùng lưới có khoảng cách riêng để nhãn/ô chọn không chồng lên nhau. Avatar hồ sơ dùng ảnh riêng của tài khoản đã liên kết, nếu chưa có ảnh dùng biểu tượng mặc định.

Giữ DB/env/APP_KEY. Áp dụng migration bằng quy trình đã chốt trước khi chạy phiên bản mới; không seed/reset/restore. Migration mới additive, không đổi dữ liệu hồ sơ cũ. Tests SQLite memory/sandbox chỉ dùng dữ liệu giả; khi kiểm tra thay đổi này cần bao gồm household/family viewer, chéo tenant, revoke, linked user read-only, avatar private và tài khoản trùng. Người dùng hiện yêu cầu không chạy test/lint; không ghi nhận đã đạt kiểm thử thực tế.
