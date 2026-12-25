# Quản trị tài khoản theo đại gia đình

## Đổi tên đại gia đình và hộ
Theo yêu cầu mới, chủ/admin tài khoản của đại gia đình được đổi tên đại gia đình hiện hành và tên các hộ đã liên kết qua family_account_households, phê duyệt còn do chủ hộ hiện hành nắm giữ. Chỉ mở quyền sửa nhãn name, không kế thừa quyền đọc/ghi tài chính/hồ sơ riêng hoặc tự gia nhập hộ. Chủ hộ vẫn đổi tên hộ trực tiếp qua không gian của mình. Member/viewer không có capability không được đổi tên.

- PATCH /api/v1/spaces/{household|family_group}/{id}/name: {name,expected_name},1–80ký tự; hộ chỉ owner, family owner/admin hiện tại. PATCH /api/v1/family-administration/{family}/households/{household}/name: cùng body, chỉ admin family và liên kết hộ còn hiệu lực.
- Khóa family/hộ/membership trong transaction, kiểm capability/link/role chủ phê duyệt lúc ghi;409 nếu expected_name khác tên hiện hành.204 khi lưu, throttle10/phút, auth/CSRF/no-store, không tự replay thao tác ghi. Audit chỉ action/actor/scope/ID, không tên. Không đổi ID/membership/dữ liệu, không migration hoặc tự đổi tên hộ thật.
- Thành viên & tài khoản có Đổi tên cạnh không gian hiện tại; FamilyAccounts có Quản lý tên các hộ thu/mở và nút bút chì. VDialog480px, sau lưu tải lại directory và /me để cập nhật shell/sidebar/menu. Đổi tên hộ ảnh hưởng nhãn hộ ở mọi không gian.

## Xóa mềm và khôi phục · 18/12/2026

- Menu ⋯ có **Xóa mềm tài khoản**; mục **Đã xóa mềm** có **Khôi phục tài khoản**. Cả hai cần tên đầy đủ chính xác, mật khẩu admin và revision hiện tại trong VDialog xác nhận.
- POST `accounts/{user}/state`: `deleted` boolean, `confirm_name`, `current_password`, `revision`; throttle6/phút, auth/CSRF và phân cấp ManagedAccount như sửa/reset. Không tự xóa bản thân/chủ family; target là chủ bất kỳ đại gia đình nào cần chuyển quyền trước. Delegated admin không quản lý admin khác. Khôi phục chỉ qua family đã xóa, với membership/quyền hiện tại hợp lệ.
- Migration000041 bổ sung users.deleted_at, deleted_in_family_id (FK restrict), account_session_version. Trạng thái tường minh, không dùng global SoftDeletes scope để tránh mất tham chiếu lịch sử. Không hard-delete, không xóa share/membership/nhật ký/tài chính/tệp; username/email giữ unique. Dữ liệu đã chia sẻ vẫn đọc theo policy hiện tại.
- Xóa mềm chặn login toàn hệ thống; mỗi API authenticated kiểm DB trạng thái và epoch phiên. Xóa/khôi phục tăng epoch, rotate remember_token, xóa session/subscription; phiên đang chạy ghi lại sau đó bị epoch chặn. Khôi phục cần đăng nhập và bật lại Push, dùng mật khẩu hiện có/cờ bắt đổi cũ. Batch bỏ qua user đã xóa, kiểm lại trước gửi. Thao tác mạng đã gửi không thể thu hồi.
- Không sửa/reset/gán hộ/cấp admin cho tài khoản đã xóa trước khi khôi phục. Directory admin tách hai mục nhưng giữ tên tác giả/tham chiếu lịch sử ở module khác. Không có purge tài khoản toàn hệ thống.
- Migration đã áp dụng local; syntax PHP, TypeScript, route:list và build PWA đạt. Không chạy test/lint hoặc xóa/khôi phục tài khoản thật. Cần UAT auth, chéo family/delegated admin, cookie cũ sau restore và thiết bị.

Chọn đại gia đình ở thanh trên → **Thành viên & tài khoản** (điện thoại: **Thành viên**) → **Thêm tài khoản**. Đây là luồng tạo có phân quyền, không mở đăng ký công khai.

## Quyền và cách dùng

- Chủ mỗi đại gia đình luôn có quyền admin tài khoản trong nhóm đó. Chủ có thể cấp/thu hồi quyền admin cho thành viên có role member. Viewer không được làm admin; việc hạ role hoặc rời nhóm vô hiệu quyền ngay.
- Admin tạo tài khoản mới bằng họ tên, tên đăng nhập, email liên hệ tùy chọn, mật khẩu ban đầu và quyền member/viewer trong đại gia đình. Có thể chỉ thêm vào đại gia đình, chọn hộ đã cho phép, hoặc tạo một hộ trống mới. Khi tạo hộ mới, người mới là chủ hộ; admin không tự gia nhập hộ.
- Hộ hiện có: chủ hộ đồng thời là thành viên đại gia đình mở màn hình trên và chọn **Cho phép đại gia đình thêm người**. Sự cho phép áp dụng cho mọi admin tài khoản hiện tại của đại gia đình. Người được gán có thể đọc/cập nhật dữ liệu dùng chung của hộ theo member/viewer và policy từng module. Không cấp owner hộ qua API gán.
- Admin có thể gán thành viên hiện có của đúng đại gia đình vào hộ đã cho phép. Không tự gán chính mình; không ghi đè membership đã có, không đổi/gỡ quyền thành viên cũ. Những thay đổi đó vẫn qua chủ không gian ở **Quyền thành viên & mã mời**.
- Thu hồi cho phép dừng các lần thêm tiếp theo, không gỡ người đã thêm. Người phê duyệt phải còn là chủ hộ khi thực hiện mỗi lần gán. Các hộ được liên kết tường minh, không suy ra từ tên, gia phả hay hộ đang chọn.
- Trong luồng tạo mới, email đã có bị từ chối 409; không tự đặt lại mật khẩu. Dùng mã mời do chủ không gian cấp cho tài khoản toàn hệ thống đã có; admin được ủy quyền chỉ gán trực tiếp người đã thuộc đại gia đình mình.
- Mật khẩu ban đầu do admin nhập (12–72 ký tự, xác nhận), hash phía server; không trả lại, lưu trình duyệt, gửi email hay ghi audit. Người nhận phải đổi mật khẩu khi đăng nhập lần đầu. Chia sẻ riêng với người nhận; admin có thể biết mật khẩu ban đầu đến khi người nhận thay đổi. Không có chức năng xem mật khẩu hiện có. Reset tài khoản có sẵn dùng endpoint riêng và xác nhận admin như mục bên dưới.
- Đổi mật khẩu yêu cầu mật khẩu hiện tại, thay cờ must_change_password về false và hủy các session cũ. Khi cờ còn bật, chỉ /me, /me/password, /logout được phép trong API đăng nhập; các module và nhận lời mời bị chặn 423.
- Directory giữ id/tên/email/role và membership của các hộ liên kết. Theo yêu cầu bổ sung, các tài khoản được phép quản lý có thêm hồ sơ cơ bản/avatar/revision cho admin sửa. CCCD ngừng thu thập, lựa chọn chia sẻ vẫn do tài khoản quản lý; không cấp thêm policy tài chính/bé cho phiên admin. Reset là quyền nhạy cảm vì admin biết mật khẩu tạm và có thể kiểm soát tài khoản đến khi người nhận đổi lại.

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
| POST /accounts | Admin; name,username,email tùy chọn,password,password_confirmation,family_role,household_role; household_id hoặc new_household_name tùy chọn, loại trừ nhau. family_role/household_role chỉ member/viewer. Trả 201 {id}, không mật khẩu |
| POST /assignments | Admin; user_id thuộc cùng family, household_id được phê duyệt, role member/viewer; 204 |
| PUT /admins/{user} | Chủ family; enabled boolean; target phải role member; 204 |
| PUT /households/{household} | Thành viên family đồng thời chủ hộ; enabled boolean; 204 |

Write rate limit 10/phút, assignments 20/phút. 403 thiếu quyền/tự gán; 404 không thuộc scope/hộ chưa cho phép; 409 email hoặc membership có sẵn; 422 dữ liệu sai; 423 cần đổi mật khẩu ban đầu; 429 thao tác nhanh. Phản hồi directory/tạo private,no-store; PWA không cache API.

## Cập nhật và kiểm tra

Giữ .env/APP_KEY/DB, chạy php artisan migrate ở backend rồi build frontend như README. Không seed lại DB có dữ liệu. Không có dependency mới hoặc dịch vụ ngoài.

Theo yêu cầu người dùng ở lần thay đổi này, không chạy PHPUnit/Vitest/Playwright. Đã kiểm cú pháp, format, lint, typecheck, build; smoke local bằng tài khoản/hộ/đại gia đình giả trong một transaction rồi rollback toàn bộ. Chưa kiểm UI tương tác dialog hoặc đăng nhập lần đầu trên thiết bị thật; không coi các suite cũ là bằng chứng đã chạy lại cho tính năng này.

UAT nên thử: chủ cấp admin cho member; admin tạo/chọn hộ; tài khoản mới buộc đổi mật khẩu; viewer và admin nhóm khác bị chặn; chủ hộ dừng cho phép; email/membership có sẵn không bị ghi đè. Dùng dữ liệu giả riêng.

## Sửa hồ sơ và reset mật khẩu · 17/12/2026
Trong thẻ người thân chọn **Sửa hồ sơ**; mở menu **⋯** để **Đặt lại mật khẩu**, cấp hoặc thu hồi admin. Chủ family quản lý member/viewer, gồm admin được ủy quyền; delegated admin chỉ quản lý người thường. Không ai sửa/reset chính mình hoặc chủ family từ màn này, delegated admin không quản lý admin khác. Bản thân dùng Hồ sơ/Đổi mật khẩu ở menu góc phải. Server kiểm scope/role hiện tại ở mỗi lần đọc/ghi, kể cả avatar.

Sửa gồm họ tên, email, ngày sinh tùy chọn, giới tính, biệt danh và avatar (thay/xóa). Phải nhập mật khẩu hiện tại của **admin**, không phải người nhận. Ngày dùng DateField, giới tính VSelect, dialog960px. Avatar JPEG/PNG/WebP≤2MB/2048px, tái mã hóa JPEG≤512px qua AvatarFile dùng chung với tự sửa hồ sơ, private/no-store. Không bật consent hoặc sửa CCCD, quyền hộ, gia phả, bé/tài chính. Sửa thông tin là sửa profile toàn tài khoản ở mọi family, không phải bản sao trong từng nhóm. Đổi tên đăng nhập hoặc email hủy session cũ và rotate remember_token.

Reset: gõ đúng tên người nhận, nhập mật khẩu admin và mật khẩu tạm12–72 ký tự hai lần. Cấm dùng lại mật khẩu hiện có; không gửi email/hiện lại mật khẩu sau lưu. Hash + rotate remember_token + must_change_password=true + xóa session của target trong cùng transaction. Người nhận bắt buộc đổi lại; người admin biết mật khẩu tạm cho đến lúc đó, vì vậy quyền reset có khả năng kiểm soát toàn tài khoản, không chỉ group đang chọn. Không có tính năng impersonate tự động.

| Route dưới /api/v1/family-administration/{family} | Payload/quyền |
| --- | --- |
| POST accounts/{user}/profile | Admin có can_manage; name,username,email nullable,birth_on nullable,gender nullable,nickname nullable,revision,current_password; multipart avatar tùy chọn hoặc clear_avatar=1; 204 |
| POST accounts/{user}/password | Cùng quyền; revision,current_password,password,password_confirmation,confirm_name; 204 |
| GET accounts/{user}/avatar | Cùng quyền quản lý hiện tại, không public URL; ảnh JPEG/no-store |

Write throttle6/phút. 403 self/owner/admin được bảo vệ;404 ngoài tenant;409 revision cũ;422 dữ liệu/mật khẩu admin/tên xác nhận/email trùng;401/423 theo auth hiện tại. Revision là HMAC-SHA256 các trường profile/password hash + APP_KEY, chỉ concurrency token, không quyền truy cập. Khóa user và kiểm revision trước lưu, không trả hash/path/CCCD. Giữ nguyên các ràng buộc DB sẵn có, không cần migration. Tự đổi mật khẩu/nhạy cảm hồ sơ cũng kiểm lại password với user được lock để tránh yêu cầu cũ ghi sau reset.

31 kiểm tra giao dịch giả rollback và disk avatar giả riêng đạt; không chạy suite PHPUnit/Vitest/Playwright theo yêu cầu. Chưa kiểm file picker/DateField/dialog trên điện thoại hoặc nghiệm thu hosting, phải cập nhật cả backend/frontend.

API xác thực và nhận lời mời có Sanctum AuthenticateSession kiểm password hash phiên để chặn phiên cũ được ghi lại bởi request chạy dở khi reset. Tự đổi mật khẩu cập nhật guard web với user mới trước khi trả response, giữ phiên hiện tại hợp lệ. Không lưu hash vào frontend hoặc log.

## Định danh và liên hệ mới
Thẻ hiển thị username thay email. Email liên hệ có thể bỏ trống; admin tạo/sửa username, hai điện thoại, Facebook/Zalo/TikTok/Instagram, quê quán/nơi ở/nghề nghiệp/giới thiệu theo can_manage hiện tại. Revision bao gồm các trường mới. Không CCCD/consent hoặc quyền module mới. API/validation hiện hành tại USER_IDENTITY.md; username/email trùng trả422, không ghi đè.
