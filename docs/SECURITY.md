# Ranh giới bảo mật
Không phục vụ gốc repo qua HTTP. Chỉ backend/public được công khai. Không log mật khẩu, token, dữ liệu gia đình. HTTPS, Secure, HttpOnly cho session khi lên host. XSRF cookie riêng cho client. Không cho đăng ký công khai. Mỗi thao tác phải kiểm tra membership hiện tại. Chủ DB/hosting có thể đọc dữ liệu, chưa có E2EE. Không nhập dữ liệu thật.

## M1
Dùng middleware web cho session và chống giả mạo request trên nhóm API tài khoản, auth:sanctum kiểm tra phiên. Tắt xác thực bằng bearer. Không có public register. Kiểm tra quyền trên server qua Space::check và Gate manage-space. Owner không thể tự hạ quyền hoặc bị gỡ. ID không thuộc phạm vi trả 404. Lời mời là mã bí mật, chưa xác minh quyền sở hữu địa chỉ email qua SMTP. Chỉ chia sẻ mã riêng với đúng người, thu hồi ngay nếu lộ. Email đích đã có tài khoản phải đăng nhập đúng tài khoản trước khi nhận.
