# Màu giao diện tài khoản

Menu ảnh đại diện → Màu giao diện: xanh ngọc, xanh dương, tím, hồng, cam, nâu. Chọn xem trước, Hủy/đóng khôi phục màu đã lưu, Mặc định chọn xanh ngọc và cần Lưu màu để đồng bộ. Thiết bị khác nhận màu qua /me lần tải tiếp theo, chưa đồng bộ thời gian thực.

Migration 000049 thêm users.color_theme VARCHAR16 mặc định jade. PUT /api/v1/me/appearance chỉ chấp nhận color_theme thuộc sáu key jade|blue|purple|rose|orange|brown. Auth Sanctum/CSRF/middleware đổi mật khẩu lần đầu, throttle20/phút. Chỉ update ID từ auth dưới khóa user; không nhận ID/tenant hay trường khác. GET /me thêm user.color_theme. Response ghi private/no-store; không cache API hoặc ghi cấu hình hồ sơ vào localStorage.

appearance.ts cập nhật màu primary của hai theme home/night hiện có và CSS variables trên v-app cho nền điểm nhấn/sidebar; đổi không gian không đổi màu. Reset preview khi đổi tài khoản/logout. Giữ font, logo/ảnh/biểu đồ dữ liệu và màu phân loại riêng của các tiện ích. Giao diện tối hiện tại vẫn lưu theo thiết bị; màu chủ đạo lưu theo tài khoản. Không thay theme trong manifest hoặc biểu tượng cài đặt theo từng người.

Bổ sung rà soát: tokens cũng đặt trên document để popup teleport nhận palette, --account-soft đồng bộ nền điểm nhấn sáng/tối. Banner/sidebar/player/đọc tiếp/thể loại/thanh tiến độ/Xem ngày và chuỗi đầu biểu đồ chi theo màu tài khoản. Các chuỗi phân loại khác vẫn có màu riêng, trạng thái thu/chi/thanh toán giữ nghĩa. PDF, bìa sách và tranh/scene không đổi màu theo giao diện.

Thu chi giữ màu thu xanh/màu chi đỏ; error/warning/success không đổi. Chỉ sáu palette đã chọn, chưa hỗ trợ mã màu tùy ý. Không có request gửi dữ liệu ra ngoài. PHP syntax/TypeScript/build đã kiểm tra, chưa UAT đủ 12 tổ hợp sáng/tối trên Android/iOS. Không chạy test/lint theo yêu cầu session.
