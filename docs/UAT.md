# Kiểm tra thủ công
1. Mở ở 360 và 1366px. Xác nhận Be Vietnam Pro, không tràn ngang. Ngắt API rồi thử lại, khởi động API và bấm trạng thái để phục hồi.
2. Đăng nhập A. Thấy Nhà Mây và Nhà Lá, không có Nhà Nắng dù A quản lý đại gia đình. Chọn Nhà Lá, không được mời. Chuyển về cá nhân và tải lại.
3. Tạo hộ mới và đại gia đình mới. Chủ hộ mời một địa chỉ @example.test chưa dùng. Sao chép mã một lần, mở cửa sổ ẩn danh, chọn Tôi có mã mời và đặt mật khẩu mới. Xác nhận chỉ thấy hộ được mời và cá nhân. Không gửi mã ra ngoài.
4. Chủ hộ đổi viewer thành member rồi gỡ. Bên vừa bị gỡ tải lại phải mất quyền. Thu hồi lời mời khác và thử mã cũ. Đổi mật khẩu, đăng xuất rồi kiểm tra mật khẩu cũ thất bại.
5. GET /api/v1/me không cookie phải trả 401 JSON, route sai 404. Kiểm tra không thể tải .env, vendor hoặc log từ web.

## M2
- Dùng Tiện ích đổi 1/6 nhuận 2025 thành 25/07/2025, thử 30/6 nhuận phải báo không hợp lệ. Kiểm tra giao thừa và Tết 16–17/02/2026, chuyển năm và chi tiết ngày trên hai kích thước.
- Tạo việc ở cá nhân A. B không được thấy hoặc sửa kể cả biết ID. Trong Nhà Mây thử đổi quyền B và kiểm tra sau tải trang. Đặt nhắc trước ba ngày, hoãn và hoàn thành riêng từng người. Xóa chuỗi thử bằng tài khoản có quyền.
