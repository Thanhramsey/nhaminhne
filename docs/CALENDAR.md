# Lịch gia đình M2

## Xem lịch hộ kèm đại gia đình · 19/12/2026
Mặc định hộ hiển thị thêm sự kiện family mà chính auth còn membership, có nhãn nguồn và VSelect Chỉ hộ/Hộ+đại gia đình. Quyền ghi vẫn scope gốc, không kế thừa chủ hộ; mark là trạng thái riêng auth. Trung tâm Thông báo hộ vẫn kèm family có quyền dù filter view tắt, không copy event hoặc gửi nhắc trùng. Lịch cá nhân/family giữ phạm vi cũ. Chi tiết [COMBINED_CALENDAR.md](COMBINED_CALENDAR.md).

## Push mùng 1/rằm đã bổ sung · 18/12/2026
Thiết lập Xem ngày nay lưu server theo tài khoản, nhắc nền default3ngày08:00,0–30ngày/giờ tùy chọn và đồng bộ thiết bị. Dùng bảng âm lịch backend cũ, tự sinh trước60ngày, cả tháng nhuận, qua Batch/Inbox/Push hiện có. Mở app mới một lần để nhập thiết lập local cũ; mỗi máy cần bật thông báo. Không tự gửi thử/nghiệm thu điện thoại. Chi tiết [LUNAR_PUSH.md](LUNAR_PUSH.md); mục rà code bên dưới ghi trạng thái trước khi bổ sung Push.

## Rà nhắc mùng 1 và rằm · 18/12/2026
Đọc luồng lunarObservances: mặc định bật/trước3ngày,0–30ngày, lấy kỳ gần nhất (cả tháng nhuận), hiện từ ngày nhắc đến đúng ngày, tắt thì không hiện. Thiết lập theo tài khoản trên thiết bị, không đồng bộ server, **không Push nền**. Không thay thuật toán âm dương.

Sửa DayView computed gọi today() không có phụ thuộc thời gian nên có thể giữ kỳ cũ qua nửa đêm: dùng useVietnamToday phản ứng mỗi60giây và focus/visibility. Trang chủ cũng cập nhật ngay khi quay lại app. Chỉ rà code/typecheck/build, không chạy test/lint hoặc kiểm ngày/tháng nhuận trên thiết bị theo yêu cầu; chưa tuyên bố UAT đạt. Nhắc lịch sự kiện/giấy tờ qua server Push là luồng riêng.

## Phạm vi
Dùng ngày dân sự 01/01/2000–31/12/2099, giờ Việt Nam UTC+7. Lưu DATE của ngày bắt đầu, không chuyển ngày cả ngày thành timestamp theo múi giờ máy. Chọn Lịch để xem tháng. Chọn ngày mở trang chi tiết trên điện thoại hoặc panel bên phải từ 960px. Viền xanh là hôm nay, nền xanh là ngày chọn, chữ N là tháng nhuận, dấu thoi vàng là ngày lễ, chấm tròn là sự kiện. Danh sách lễ phổ biến trong dates.ts chỉ ghi tên, không xác định lịch nghỉ bù.

Dùng Tiện ích để đổi hai chiều. Chọn Mở ngày âm, sau đó Thêm sự kiện để đặt giỗ, sinh nhật hoặc lịch hẹn. Chọn phạm vi trước bằng nút Đổi. Không gian cá nhân thuộc đúng tài khoản. Hộ và đại gia đình độc lập. Viewer đọc và cập nhật lời nhắc của chính mình, member thêm và quản lý sự kiện mình tạo, owner quản lý toàn bộ lịch của phạm vi đó. Không đổi phạm vi bằng sửa sự kiện.

## Nguồn và phương pháp
- [vietnamese-lunar 2.3.0](https://www.npmjs.com/package/vietnamese-lunar/v/2.3.0), MIT, mã nguồn [GitLab](https://gitlab.com/tandd.packages/vietnamese-lunar-calendar), giữ giấy phép tại backend/resources/vietnamese-lunar-LICENSE.txt. Module lunar.js giải mã độ lệch Tết, độ dài tháng 29/30 ngày và vị trí tháng nhuận từ bảng năm Việt Nam. Không dùng API bên ngoài. Chưa dùng nội dung tử vi hoặc xem ngày.
- Trong frontend sau npm ci chạy node scripts/lunar.mjs để tái sinh backend/resources/lunar-months.json khi nâng thư viện. Mỗi hàng gồm số ngày từ 1970-01-01 đến đầu tháng, tháng âm, cờ nhuận và số ngày. Bảng có năm đệm 1998–2101. Trình sinh kiểm tra liên tục theo Julian day. Laravel tìm kiếm nhị phân trên bảng, không cần Node ở server. Khi phát hành phải chuyển cả resources và giấy phép. Kiểm tra git diff, chạy PHPUnit và Vitest trước khi đổi phiên bản.
- Mẫu đối chiếu gồm [17/02/2007 là mùng một tại Việt Nam, lệch lịch Trung Quốc](https://www.sggp.org.vn/ngay-mong-mot-tet-dinh-hoi-o-vn-va-tq-post190200.html), [tháng 6 năm 2025 bắt đầu 25/06 và tháng nhuận 29 ngày bắt đầu 25/07](https://vbgh.vn/lich-am/nam-2025/), [17/02/2026 là mùng một Bính Ngọ](https://tphcm.chinhphu.vn/nguoi-dan-va-du-khach-tai-tphcm-han-hoan-du-xuan-101260217164751707.htm). Kiểm tra đổi hai chiều 36.525 ngày đo tính nhất quán nội bộ, không thay thế việc đối chiếu độc lập toàn bộ lịch.

## Lặp và nhắc
- Một lần, ngày, tuần, tháng dương, năm dương hoặc năm âm. Lặp tháng và năm bám ngày gốc, không trôi từ 31 xuống 28 trong các tháng tiếp theo. Ngày thiếu có thể bỏ qua hoặc dùng cuối tháng. Lặp năm âm chọn thường, nhuận hoặc cả hai. Nếu chọn chỉ nhuận, các năm thiếu tháng nhuận tương ứng không sinh lần lặp. Ngày bắt đầu là cận dưới.
- Một mốc nhắc cho mỗi lần, tắt hoặc trước 0–30 ngày. Trang chủ tải lịch khi mở, quay về hoặc đổi ngày tại Việt Nam. Hiện sự kiện từ hôm nay tới 30 ngày sau, nhắc đến hạn và việc chưa xong có ngày diễn ra trong 7 ngày qua. Để mai hoãn tới ngày kế theo giờ Việt Nam, tối đa 30 ngày sau sự kiện. Hoàn thành và mở lại theo từng người và từng lần. Sửa ngày, chu kỳ hay cấu hình nhắc đặt lại trạng thái cả chuỗi sau xác nhận. Xóa áp dụng cho cả chuỗi.
- Tính theo cửa sổ hữu hạn khi đọc, không cần Cron. Chưa có giờ hẹn cụ thể hoặc sửa ngoại lệ từng lần. Xem [M3](../DEPLOYMENT.md) để vận hành hộp thông báo và PWA.

## Tờ lịch và nhắc ngày sóc vọng
Xem ngày mở mặc định dạng tờ lịch, gồm ngày dương lớn, thứ, ngày/tháng âm, Can Chi, tiết khí, ngày hoàng/hắc đạo và giờ hoàng đạo. Nút “Xem giao diện cũ” chuyển sang bố cục tra cứu trước đây; “Xem tờ lịch” quay lại. Không đổi cách tính lịch.

Nhắc mùng 1 và rằm bật mặc định, trước 3 ngày. Mỗi tài khoản có thể tắt hoặc chọn từ đúng ngày đến trước 30 ngày. Ngày sóc vọng được tính bằng bảng âm lịch cục bộ, gồm cả tháng nhuận. Cấu hình lưu trong localStorage theo ID tài khoản trên thiết bị, không gửi API và không đồng bộ thiết bị khác. Khi đến cửa sổ nhắc, Trang chủ hiển thị lời nhắc mua đồ thắp hương; phải mở ứng dụng để thấy nhắc. Không tạo sự kiện lịch, không gửi Push hay chạy Cron.

## Chi tiết kiến thức lịch
Mục “Tháng âm và ngày lễ sắp tới” trong chi tiết ngày mở thêm CalendarFacts; mặc định gọn để không đẩy sự kiện xuống. Xem ngày hiển thị nội dung này đầy đủ. Giữ khoảng 2000–2099 và UTC+7, không đổi recurrence, nhắc việc hoặc API. Xem ALMANAC.md bản nội dung 2.0.

### Trang chủ thêm lịch tháng âm dương · 18/12/2026
- Vùng dưới Cần nhớ/30 ngày tới trên desktop có lịch tháng riêng, dùng lại MiniCalendar/monthDays; mỗi ô hiện ngày dương và ngày âm nhỏ, ghi tháng nhuận N, đánh dấu hôm nay/ngày lễ, chuyển tháng và về Hôm nay. Bấm ngày mở lịch hiện có. Cột phải vẫn tờ lịch ngày và Truy cập nhanh.
- Mobile/PWA giữ lời nhắc ưu tiên; lịch tháng trong khối thu/mở, mặc định thu gọn, không lặp tờ lịch ngày lớn. Không thêm request API hay đổi thuật toán lịch.
- File: CalendarShell.vue, MiniCalendar.vue, shell.css. Build frontend/PWA thành công 73 precache; không chạy test/lint hoặc UAT thiết bị, còn cảnh báo chunk chính >500KB. Không deploy.
