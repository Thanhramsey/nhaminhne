# M2b • Xem ngày và xem tử vi
Phiên bản 1.0, 14/12/2026. Dữ liệu tham khảo văn hóa. Không khẳng định kết quả trong tương lai. Không dùng để quyết định việc y tế, tiền bạc hoặc việc quan trọng.

## Xem ngày
Vào Lịch, chọn một ngày rồi mở Xem ngày. Có thể nhập ngày khác hoặc chọn Hôm nay. Dùng Mở trong lịch để xem sự kiện và Thêm nhanh để ghi việc nếu có quyền. Khoảng ngày dương 2000–2099 giống [lịch M2](CALENDAR.md).

- Dùng [vietnamese-lunar 2.3.0](https://www.npmjs.com/package/vietnamese-lunar/v/2.3.0) theo giấy phép MIT tại backend/resources/vietnamese-lunar-LICENSE.txt. Mã [thư viện](https://gitlab.com/tandd.packages/vietnamese-lunar-calendar) được đóng gói cục bộ. File calculate.ts lấy kết quả dayInfo từ ngày dân sự, không dùng giờ máy để tính lịch Việt.
- Can Chi ngày theo số ngày Julius J, can (J+9) mod 10, chi (J+1) mod 12, đánh số từ Giáp và Tý. Can Chi tháng theo số tháng âm, tháng Giêng là Dần, tháng nhuận giữ tên và ghi rõ nhuận. Đổi năm theo Tết âm lịch.
- Thư viện dùng vị trí Mặt Trời gần đúng cho 24 tiết khí. Hiển thị tiết của cuối ngày Việt Nam UTC+7. Ngày chứa thời điểm chuyển được gắn tên tiết mới. Sai số có thể đến vài chục phút và làm lệch ngày khi sát nửa đêm. Không hiển thị phút chính xác.
- Phân loại ngày và giờ theo 12 thần Hiệp Kỷ trong dayStar.js của thư viện. Thứ tự bắt đầu từ Thanh Long, các vị trí 1, 2, 5, 6, 8, 11 là hoàng đạo. Giờ lấy chi ngày làm mốc, 12 khoảng hai giờ, giờ Tý 23–01h. Tùy chọn Nguyệt Kiến chỉ ảnh hưởng thần trực ngày. Theo tiết khí (mặc định) đổi chi tháng ở các tiết mở tháng như Lập Xuân. Theo tháng âm đổi lúc mùng một. Ví dụ 04/02/2026 hai cách lần lượt cho Huyền Vũ và Câu Trận. Các hệ khác có thể phân loại khác, không kết hợp điểm số.
- Nút Lưu cách tính chỉ lưu một giá trị theo tài khoản. Không sửa ngày sự kiện, âm lịch hay cách xem của thành viên khác.

## Tìm ngày
Từ ngày đã chọn, duyệt tối đa 30 ngày gồm cả ngày đầu, không vượt 31/12/2099. Chỉ hiện ngày hoàng đạo có ít nhất một giờ hoàng đạo nằm trọn trong khoảng lọc trong ngày. Giờ Tý đi qua nửa đêm chỉ xuất hiện ở phần chi tiết. Có thể giới hạn cuối tuần. Chọn kết quả để xem chi tiết và bắt đầu cửa sổ mới tại ngày đó.

Các khung giờ khởi tạo là lựa chọn thiết kế tiện sắp lịch và đều đổi được. Cưới hỏi 7–17h cuối tuần, khai trương 7–11h, xuất hành 5–11h, nhập trạch 7–15h, động thổ 5–9h. Chưa có bộ quy tắc được xác minh riêng cho từng nghi lễ, không chấm điểm hay suy ra ngày hợp tuổi.

## Xem tử vi
Chọn một trong 12 con giáp hoặc nhập năm sinh âm lịch và năm muốn xem (1900–2099). Nếu sinh trước Tết thì dùng năm âm trước. Chu kỳ 10 can, 12 chi lấy mốc 1984 Giáp Tý và lặp sau 60 năm. Kết quả nêu con giáp, Can Chi, biểu tượng dân gian và lần lặp cùng chi từ năm đang xem trong khoảng hỗ trợ. Không thu thập ngày hoặc giờ sinh. Năm nhập chỉ trong bộ nhớ component, bị loại bỏ khi rời tab. Không có API tử vi, không ghi URL, cookie hay web storage cho các dữ liệu này.

culture.ts chứa ghi chú biểu tượng viết riêng, tham khảo [Báo Tin tức, Quan niệm 12 con giáp trong dân gian, 2015](https://baotintuc.vn/ho-so/quan-niem-12-con-giap-trong-dan-gian-20150204161846688.htm). Không gán tính cách hoặc vận hạn cho người dùng. Chưa có nguồn luận giải có quyền sử dụng phù hợp cho công việc, tài chính, tình cảm, đời sống theo ngày/tháng/năm nên hiển thị trạng thái thiếu dữ liệu. Chưa lập lá số Tử Vi Đẩu Số.

## Đối chiếu
- [Lịch ngày 17/02/2026](https://amlich.edu.vn/lich-am/2026-02-17) và [bảng giờ đối chiếu](https://huyenhoc.vn/lich-am/2026-02-17/) cho ngày Nhâm Tuất, tháng Canh Dần, năm Bính Ngọ. Tư Mệnh, giờ hoàng đạo Dần, Thìn, Tỵ, Thân, Dậu, Hợi.
- [Niên giám thiên văn Hồng Kông 2026, tháng 2](https://www.hko.gov.hk/tc/gts/astron2026/files/HKO_almanac_2026.pdf#page=7) dùng riêng để so ngày tiết khí sau khi trừ một giờ từ UTC+8. Lập Xuân 04/02 và Vũ Thủy 18/02 theo giờ Việt Nam. Không dùng bảng âm lịch nước khác thay lịch Việt.
- Test tự động trong frontend/src/calendar/almanac/calculate.test.ts, frontend/e2e/access.spec.ts và backend/tests/Feature/CalendarBasisTest.php. Các mẫu xác nhận cách triển khai theo quy ước đã chọn, không chứng minh hiệu quả tâm linh.
