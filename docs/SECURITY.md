# Ranh giới bảo mật
Không phục vụ gốc repo qua HTTP. Chỉ backend/public được công khai. Không log mật khẩu, token, dữ liệu gia đình. HTTPS, Secure, HttpOnly cho session khi lên host. XSRF cookie riêng cho client. Không cho đăng ký công khai. Mỗi thao tác phải kiểm tra membership hiện tại. Chủ DB/hosting có thể đọc dữ liệu, chưa có E2EE. Không nhập dữ liệu thật.

## M1
Dùng middleware web cho session và chống giả mạo request trên nhóm API tài khoản, auth:sanctum kiểm tra phiên. Tắt xác thực bằng bearer. Không có public register. Kiểm tra quyền trên server qua Space::check và Gate manage-space. Owner không thể tự hạ quyền hoặc bị gỡ. ID không thuộc phạm vi trả 404. Lời mời là mã bí mật, chưa xác minh quyền sở hữu địa chỉ email qua SMTP. Chỉ chia sẻ mã riêng với đúng người, thu hồi ngay nếu lộ. Email đích đã có tài khoản phải đăng nhập đúng tài khoản trước khi nhận.

## M3
Service worker chỉ lưu giao diện chung, icon và font. Không lưu API, CSRF hay dữ liệu người dùng trong Cache Storage. Push cần thao tác đồng ý trên từng thiết bị. Máy chủ chỉ chấp nhận HTTPS ở fcm.googleapis.com, updates.push.services.mozilla.com và web.push.apple.com, tắt chuyển hướng. Kiểm tra lại chủ thiết bị, quyền sự kiện, hạn và trạng thái đọc trước khi gửi. Màn hình khóa chỉ báo có lời nhắc. Mở thông báo dẫn đến hộp của không gian đang chọn. Đăng xuất gỡ thiết bị, hết phiên tự nhiên không đồng nghĩa hủy đăng ký. Trên máy dùng chung cần tắt thông báo và đăng xuất.
