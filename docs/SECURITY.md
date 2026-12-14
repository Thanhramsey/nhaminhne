# Ranh giới bảo mật
Không phục vụ gốc repo qua HTTP. Chỉ backend/public được công khai. Không log mật khẩu, token, dữ liệu gia đình. HTTPS, Secure, HttpOnly cho session khi lên host. XSRF cookie riêng cho client. Không cho đăng ký công khai. Mỗi thao tác phải kiểm tra membership hiện tại. Chủ DB/hosting có thể đọc dữ liệu, chưa có E2EE. Không nhập dữ liệu thật.
