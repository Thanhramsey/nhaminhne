# Tổng quan Thu chi tại Trang chủ

**Cập nhật sau:** Người dùng đã bỏ Góc bình yên3D khỏi Home; cảnh chỉ còn trong Nghe & thư giãn. Cần nhớ/sự kiện30ngày/nhắc mùng1-rằm/sinh nhật gom vào Bản tin hôm nay, thu gọn mặc định, header có số lượng. Khối riêng agenda/lunar/birthdays và bản tin buổi sáng cũ được thay bởi brief mới; cấu hình layout cũ gộp về brief, chỉ ẩn brief khi toàn bộ các khối được gộp trước đây đều ẩn. Thu chi/Thời tiết vẫn riêng. Mô tả Góc3D Home bên dưới là lịch sử triển khai, không còn UI/import ở Home.

Người dùng đồng ý hiển thị số liệu tài chính tại home của cá nhân/hộ hiện hành, có cấu hình ẩn trong Tùy chỉnh Trang chủ. Đại gia đình không có khối hoặc endpoint đọc tiền. Không cộng nhiều sổ hoặc dùng quyền chủ đại gia đình để xem hộ khác.

GET `/api/v1/finance/{personal|household}/{space}/home-summary` đi qua Book::resolve trong transaction, Sanctum/CSRF middleware hiện có, throttle60/phút, private/no-store. Sổ tắt trả enabled:false. Sổ bật trả enabled:true, today, month_from và sáu tổng tiền chuỗi VND nguyên: income_today/expense_today, income_yesterday/expense_yesterday, income_month/expense_month. Ngày lấy server Asia/Ho_Chi_Minh từ cùng một clock, tháng từ ngày1 đến hôm nay. Chỉ kind income/expense, không chuyển ví hoặc dòng received; không bị ảnh hưởng bộ lọc giao dịch trên màn Thu chi. Một truy vấn tổng hợp có giới hạn ngày, dùng index book/date hiện có.

Không tự sync recurring, không thay ví hoặc ghi dữ liệu khi mở khối. Số liệu chỉ khoản đã ghi. Chênh lệch dùng BigInt client, so với hôm qua (ngày cuối tháng cũ vẫn được tính khi hôm nay ngày1). Hôm qua0 không chia0 hoặc gắn tỷ lệ giả. Viewer của hộ chỉ đọc, không nút ghi; ID ngoài quyền trả404. Tổng trả chuỗi, không log số tiền/note.

HomeBlock mặc định thu gọn, count chỉ là số mục lời nhắc/lịch; mở bằng button có aria-expanded. Cần nhớ/30ngày/Thu chi/Góc3D unmount nội dung khi đóng. Thu chi chỉ fetch khi mở, hủy request lúc rời/ẩn; không localStorage/APIcache. Thời tiết dùng lazy=false để giữ hành vi tải dự báo/tự xin vị trí đã chốt, dù nội dung thu gọn. Header hiển thị tóm tắt thời tiết khi có. Lịch tháng cũng thu gọn mặc định.

HomeLayout giữ tùy chỉnh thứ tự/ẩn cũ, thêm finance/relax vào danh sách, lọc finance khỏi đại gia đình. Góc bình yên tái sử dụng RelaxScene/RelaxSceneCanvas, không audio, không dùng số liệu tài chính cho cảnh, chỉ tải Three.js khi người dùng mở (và cảnh được bật). Pause/dispose/reduced-motion giữ theo component hiện có. Ngoại lệ phạm vi được ghi AGENTS.md.

Chưa kiểm thử chéo tenant/thiết bị, không chạy suite/lint hoặc dùng dữ liệu thật theo yêu cầu. Chưa có số dư ví, ngân sách, biểu đồ tháng, realtime hoặc tổng hợp khoản chưa ghi trong khối này.
