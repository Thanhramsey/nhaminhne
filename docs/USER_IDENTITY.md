# Tên đăng nhập và liên hệ cá nhân

Đăng nhập bằng **Tên đăng nhập + mật khẩu**; email chỉ là địa chỉ liên hệ, có thể bỏ trống. Chưa gửi thông báo qua email, xác minh hộp thư, khôi phục qua email hay đồng bộ mạng xã hội.

## Chuyển tài khoản đang có

Migration `2026_12_17_000031` thêm username unique, chuyển email thành nullable và thêm các trường liên hệ. Tên đăng nhập cũ lấy phần trước @ của email, chuyển về chữ thường, bỏ ký tự không hợp lệ, tối đa40ký tự. Nếu quá ngắn dùng user_<id>; nếu trùng thêm _<id> và hậu tố khi cần. Không đổi email, mật khẩu, membership, consent, hồ sơ hoặc lịch sử.

Người đang đăng nhập xem tên mới ở menu tài khoản/hồ sơ; admin xem trên thẻ người thân. Không phải mọi người đều có cùng quy tắc đoán tên vì có xử lý trùng. Tên có thể sửa trong hồ sơ hoặc bởi admin có quyền; cần mật khẩu hiện tại của người đang thao tác. Không đưa danh sách tài khoản thực hoặc mật khẩu vào Git/tài liệu/log.

Cập nhật cả backend, chạy migration sau sao lưu được quản lý riêng, rồi build frontend. PWA cần người dùng xác nhận Cập nhật. Bản frontend cũ gửi email làm thông tin đăng nhập sẽ bị422; không giữ đường đăng nhập bằng email. Phiên đang có không bị xóa bởi migration.

## Trường và quyền

| Trường | Quy tắc |
| --- | --- |
| username | 3–40 ký tự, a-z/0-9/._-, đầu là chữ hoặc số; chữ thường, unique toàn hệ thống |
| email | nullable; nếu có phải đúng định dạng, tối đa255 và unique; không dùng đăng nhập |
| phone_1, phone_2 | nullable, bỏ cách/chấm/gạch/ngoặc; giữ số0đầu, dấu+ đầu tùy chọn, 7–15 chữ số; không xác minh số |
| facebook, zalo, tiktok, instagram | nullable tối đa255; tên tài khoản/số Zalo/liên kết dạng văn bản; không mật khẩu, không tự mở URL/gọi API bên ngoài |
| hometown, occupation | nullable tối đa100 |
| address | nullable tối đa250 |
| bio | nullable tối đa500 |
| birth_on, gender, nickname, avatar | giữ quy tắc hồ sơ/ảnh private hiện tại |

Chính tài khoản đọc/sửa qua /me và /me/profile. Admin chỉ đọc các trường liên hệ của target can_manage, ghi cần mật khẩu admin + revision và phân cấp hiện tại. Owner không sửa chính mình/chủ khác ở màn admin; delegated admin không quản lý owner/admin khác. Không đưa liên hệ/username/email vào DTO gia phả; chia sẻ vẫn chỉ ngày sinh/giới tính/biệt danh/avatar theo consent.

Đổi username hoặc email kết thúc session DB cũ, rotate remember_token. Tự đổi giữ phiên đang thao tác qua regenerate; đổi email xóa email_verified_at. Contact-only không tự đăng xuất. Revision admin bao gồm tất cả trường mới, chặn snapshot cũ409. Không tự retry mutation.

CCCD đã ngừng thu thập: UI bỏ ô nhập, /me không trả cả masked, self/admin API từ chối national_id/clear_national_id. Cột encrypted cũ giữ nguyên và hidden, không tự xóa hoặc giải mã khi trả /me; APP_KEY vẫn cần giữ để bảo toàn dữ liệu cũ. Không thêm CCCD vào luồng mới.

## API

- POST /api/v1/login: {username,password}. Không nhận email làm thông tin đăng nhập.
- GET /me: user có username,email nullable và các trường liên hệ của chính mình.
- PUT /me/profile: name bắt buộc; username/email/contact/birth/gender/nickname gửi khi muốn đổi; key vắng giữ giá trị, null xóa trường tùy chọn. Khi đổi username/email cần current_password.
- POST /family-administration/{family}/accounts: name,username,password,password_confirmation,family_role,household_role và các trường tùy chọn. Email có thể null/vắng; username bắt buộc. Không thay tài khoản trùng tên/email; validation422, unique race không ghi đè.
- POST accounts/{user}/profile: cùng nhóm trường, revision/current_password bắt buộc; avatar multipart như cũ.
- Mã mời hiện vẫn gắn email: chủ nhập email người nhận; tài khoản hiện có cần email liên hệ khớp, chưa có email phải bổ sung trước hoặc dùng admin tạo/gán theo quyền. Khách mới nhận mã gửi thêm username. Email client không thay thế danh tính phiên khi accept.

Migration down chặn nếu users còn dữ liệu, tránh bỏ mất username/liên hệ hoặc phục hồi NOT NULL khi email rỗng. Hoàn tác cần phương án dữ liệu được duyệt; không DROP/reset/seed local.

## Kiểm tra lượt này

Đã kiểm nhanh29điểm bằng controller/DB thật trên SQLite memory hoàn toàn tách dữ liệu thật: migration/trùng tên/bảo toàn cũ/login/nullable email/contacts/CCCD từ chối/admin/viewer/chéo family/revision/invite/DTO. Migration local kiểm fingerprint trường cũ trước/sau khớp. Nguồn AccountIdentityTest và các selector/login fixture hồi quy được cập nhật; chưa chạy suite PHPUnit/Vitest/E2E theo yêu cầu hiện có. Rà UI Chrome dùng API giả, không ghi người thật; thiết bị/hosting cần UAT riêng.
