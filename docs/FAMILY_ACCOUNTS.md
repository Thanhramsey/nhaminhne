# Quản trị tài khoản theo đại gia đình

Chọn đại gia đình ở thanh trên → **Thành viên & tài khoản** (điện thoại: **Thành viên**) → **Thêm tài khoản**. Đây là luồng tạo có phân quyền, không mở đăng ký công khai.

## Quyền và cách dùng

- Chủ mỗi đại gia đình luôn có quyền admin tài khoản trong nhóm đó. Chủ có thể cấp/thu hồi quyền admin cho thành viên có role member. Viewer không được làm admin; việc hạ role hoặc rời nhóm vô hiệu quyền ngay.
- Admin tạo tài khoản mới bằng họ tên, email đăng nhập, mật khẩu ban đầu và quyền member/viewer trong đại gia đình. Có thể chỉ thêm vào đại gia đình, chọn hộ đã cho phép, hoặc tạo một hộ trống mới. Khi tạo hộ mới, người mới là chủ hộ; admin không tự gia nhập hộ.
- Hộ hiện có: chủ hộ đồng thời là thành viên đại gia đình mở màn hình trên và chọn **Cho phép đại gia đình thêm người**. Sự cho phép áp dụng cho mọi admin tài khoản hiện tại của đại gia đình. Người được gán có thể đọc/cập nhật dữ liệu dùng chung của hộ theo member/viewer và policy từng module. Không cấp owner hộ qua API gán.
- Admin có thể gán thành viên hiện có của đúng đại gia đình vào hộ đã cho phép. Không tự gán chính mình; không ghi đè membership đã có, không đổi/gỡ quyền thành viên cũ. Những thay đổi đó vẫn qua chủ không gian ở **Quyền thành viên & mã mời**.
- Thu hồi cho phép dừng các lần thêm tiếp theo, không gỡ người đã thêm. Người phê duyệt phải còn là chủ hộ khi thực hiện mỗi lần gán. Các hộ được liên kết tường minh, không suy ra từ tên, gia phả hay hộ đang chọn.
- Email đã có bị từ chối 409, không đặt lại mật khẩu. Dùng mã mời do chủ không gian cấp cho tài khoản toàn hệ thống đã có; admin được ủy quyền chỉ gán trực tiếp người đã thuộc đại gia đình mình.
- Mật khẩu ban đầu do admin nhập (12–72 ký tự, xác nhận), hash phía server; không trả lại, lưu trình duyệt, gửi email hay ghi audit. Người nhận phải đổi mật khẩu khi đăng nhập lần đầu. Chia sẻ riêng với người nhận; admin có thể biết mật khẩu ban đầu đến khi người nhận thay đổi. Không có chức năng admin xem/đặt lại mật khẩu tài khoản cũ.
- Đổi mật khẩu yêu cầu mật khẩu hiện tại, thay cờ must_change_password về false và hủy các session cũ. Khi cờ còn bật, chỉ /me, /me/password, /logout được phép trong API đăng nhập; các module và nhận lời mời bị chặn 423.
- Admin chỉ được danh sách id/tên/email/role và membership của các hộ liên kết. Không kế thừa quyền đọc dữ liệu cá nhân, CCCD, avatar riêng, consent gia phả, sổ tài chính hoặc nhật ký bé. Truy cập module vẫn qua các policy đã có.

## Dữ liệu và API

Migration 2026_12_16_000030 là bổ sung, không reset/seed. Tài khoản cũ có must_change_password=false; chủ đại gia đình cũ có quyền admin ngầm định, hộ cũ chưa liên kết thì chưa cho phép thêm người.

| Bảng | Khóa, quan hệ |
| --- | --- |
| family_account_admins | PK(family_group_id,user_id); FK(user_id,family_group_id) → family_group_members, cascade delete |
| family_account_households | PK(family_group_id,household_id); approved_by; FK(approved_by,household_id) → household_members, cascade delete; FK family cascade |
| users | must_change_password boolean mặc định false; không nhận từ payload tạo tài khoản |

Mọi API dưới /api/v1/family-administration/{family} yêu cầu session Sanctum/CSRF. Admin không được vượt phạm vi family; kiểm role hiện tại khi ghi, khóa family/membership/hộ và ghi/audit trong transaction. Audit chỉ actor/action/ID/scope/thời điểm.

| Method/path | Quyền, payload |
| --- | --- |
| GET / | Thành viên family; can_admin,is_owner,owned_households,households,members. Người không admin không được directory thành viên, chỉ thấy các phê duyệt hộ do mình làm chủ |
| POST /accounts | Admin; name,email,password,password_confirmation,family_role,household_role; household_id hoặc new_household_name tùy chọn, loại trừ nhau. family_role/household_role chỉ member/viewer. Trả 201 {id}, không mật khẩu |
| POST /assignments | Admin; user_id thuộc cùng family, household_id được phê duyệt, role member/viewer; 204 |
| PUT /admins/{user} | Chủ family; enabled boolean; target phải role member; 204 |
| PUT /households/{household} | Thành viên family đồng thời chủ hộ; enabled boolean; 204 |

Write rate limit 10/phút, assignments 20/phút. 403 thiếu quyền/tự gán; 404 không thuộc scope/hộ chưa cho phép; 409 email hoặc membership có sẵn; 422 dữ liệu sai; 423 cần đổi mật khẩu ban đầu; 429 thao tác nhanh. Phản hồi directory/tạo private,no-store; PWA không cache API.

## Cập nhật và kiểm tra

Giữ .env/APP_KEY/DB, chạy php artisan migrate ở backend rồi build frontend như README. Không seed lại DB có dữ liệu. Không có dependency mới hoặc dịch vụ ngoài.

Theo yêu cầu người dùng ở lần thay đổi này, không chạy PHPUnit/Vitest/Playwright. Đã kiểm cú pháp, format, lint, typecheck, build; smoke local bằng tài khoản/hộ/đại gia đình giả trong một transaction rồi rollback toàn bộ. Chưa kiểm UI tương tác dialog hoặc đăng nhập lần đầu trên thiết bị thật; không coi các suite cũ là bằng chứng đã chạy lại cho tính năng này.

UAT nên thử: chủ cấp admin cho member; admin tạo/chọn hộ; tài khoản mới buộc đổi mật khẩu; viewer và admin nhóm khác bị chặn; chủ hộ dừng cho phép; email/membership có sẵn không bị ghi đè. Dùng dữ liệu giả riêng.
