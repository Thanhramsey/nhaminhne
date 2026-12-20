# M2b • Xem ngày và xem tử vi

## Cập nhật 2.1 · 19/12/2026
Thay phần câu hỏi chung và bảng lặp ở các phiên bản dưới. Năm 2026 có 12 phần giới thiệu ngắn do dự án biên soạn theo chủ đề của từng bài VietNamNet, dẫn đúng bài trong annualSources.ts (đối chiếu 19/12), không nhúng bài gốc. Chỉ để giải trí. Năm khác không dùng lại nội dung 2026. Không lưu năm sinh.

Chọn nhanh năm sinh âm theo chi để đối chiếu hai hành nạp âm theo [vòng sinh khắc](https://se.ueh.edu.vn/wp-content/uploads/STBI-2017-03-02-Thuyet-ngu-hanh-nhu-cau.pdf#page=6). Các tháng âm từ 2000 đến hết 31/12/2099 lấy theo lịch Việt hiện có, tháng nhuận giữ Can Chi tháng, mùng 1 mở Lịch. [Bảng Can Chi HKO](https://www.hko.gov.hk/en/gts/time/stemsandbranches.htm). Không chấm điểm hay dự báo tốt xấu theo tháng.
Phiên bản 1.0, 14/12/2026. Dữ liệu tham khảo văn hóa. Không khẳng định kết quả trong tương lai. Không dùng để quyết định việc y tế, tiền bạc hoặc việc quan trọng.

## Xem ngày
Vào Lịch, chọn một ngày rồi mở Xem ngày. Có thể nhập ngày khác hoặc chọn Hôm nay. Dùng Mở trong lịch để xem sự kiện và Thêm nhanh để ghi việc nếu có quyền. Khoảng ngày dương 2000–2099 giống [lịch M2](CALENDAR.md).

Mặc định trình bày như một tờ lịch giấy; nút “Xem giao diện cũ” vẫn mở bố cục tra cứu trước đó. Tờ lịch chỉ sắp xếp lại dữ liệu đã có, không thay đổi thuật toán hoặc kết luận ngày tốt/xấu.

Lời nhắc mua đồ thắp hương cho mùng 1/rằm bật sẵn trước 3 ngày; có thể tắt hoặc chọn 0–30 ngày. Tính ngày theo lịch âm cục bộ và hiện trong Trang chủ khi người dùng mở ứng dụng trong khoảng nhắc. Tùy chọn lưu theo tài khoản trong trình duyệt hiện tại; không gửi API, không đồng bộ, không tạo sự kiện hoặc gửi Push khi ứng dụng đóng.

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

## Bổ sung nội dung 2.0 · 15/12/2026
Không thay thuật toán đổi lịch hoặc phân loại hoàng/hắc đạo. Xem ngày bổ sung nạp âm/hành của ngày, nhóm địa chi từ dayInfo.compatible/clash; đây là nạp âm ngày, không gọi là Nhật chủ hoặc mệnh năm sinh. Giải thích ngắn đủ 24 tiết, còn bao nhiêu ngày tới tiết kế tiếp (ước tính của thư viện). Tên tiết là tên mùa truyền thống, không dự báo thời tiết nơi ở.

CalendarFacts dùng chung cho Xem ngày và mục mở rộng của chi tiết lịch: ngày đầu/cuối và số ngày 29/30 của tháng âm, cờ nhuận, số ngày còn lại; tối đa 4 ngày lễ trong 60 ngày từ ngày đang chọn và không vượt 2099. Chỉ danh mục lễ phổ biến hiện có, không lịch nghỉ bù. Mở mục mở rộng không gọi API mới, chọn lễ dùng luồng chọn ngày cũ.

Xem tử vi có bảng thông tin năm sinh/năm xem: Can Chi, thiên can, nạp âm, tuổi mụ nếu năm xem không trước năm sinh. Tuổi mụ = năm xem − năm sinh âm + 1, khác tuổi đủ theo sinh nhật. Chọn riêng con giáp không suy ra nạp âm; cần năm sinh cụ thể. Hiện tam hợp/lục hợp/lục xung, đối chiếu hai chi theo đúng một quy ước, không chấm điểm hoặc kết luận quan hệ giữa con người. Tối đa 5 năm cùng con giáp từ năm xem, cách nhau 12 năm, không vượt 2099.

Bảng 60 nạp âm sao từ constants.js của vietnamese-lunar 2.3.0, giữ đầy đủ MIT/copyright trong napAm.ts; quy tắc hợp/xung từ compat.js cùng phiên bản. HKO chỉ dùng đối chiếu chu kỳ và thuật ngữ tiết khí, không dùng âm lịch Trung Quốc thay lịch Việt. Các ghi chú tiết khí ngắn được biên soạn lại từ tên gọi. Nguồn đã kiểm:
- [HKO · Can Chi và bảng giờ](https://www.hko.gov.hk/en/gts/time/stemsandbranches.htm).
- [HKO · 24 tiết khí](https://www.hko.gov.hk/en/gts/time/24solarterms.htm).
- [Báo Tin tức · Biểu tượng con giáp](https://baotintuc.vn/quan-niem-12-con-giap-trong-dan-gian-post501009.html) giữ phần tóm lược ngắn cũ.

Bốn thẻ Công việc/Tài chính/Tình cảm/Đời sống là câu hỏi tự nhìn lại do dự án biên soạn chung, có nhãn rõ, không cá nhân hóa theo tuổi và không gọi là dự đoán. Luận giải vận hạn/ngày/tháng/năm, sao hạn và lá số đầy đủ vẫn chưa có nguồn hợp lệ để phát hành; trạng thái thiếu dữ liệu vẫn hiện. Không có API tử vi, không lưu năm sinh/năm xem, không dùng dịch vụ ngoài. DayView/ZodiacView tải động để giữ bundle chung gọn. UI toàn chiều ngang trên desktop, thẻ nội dung đáp ứng, cùng Be Vietnam Pro/theme.

## Danh mục bài luận giải ngoài ứng dụng · 16/12/2026
annualSources.ts là danh mục 12 đường dẫn bài tổng quan 2026 thuộc [tuyến bài VietNamNet](https://vietnamnet.vn/doi-song/tu-vi-12-con-giap-nam-binh-ngo-2026-tb0000FH.html), theo thứ tự Tý→Hợi, kiểm tra 16/12/2026. Chọn năm 2026 và con giáp/năm sinh sẽ hiện đúng liên kết bài nguồn. Không có dữ liệu đường dẫn cho năm khác; không lấy bài 2026 áp dụng sang năm khác. Giao diện giữ rõ trạng thái chưa có quyền phát hành luận giải trong ứng dụng.

Đây chỉ là liên kết, không nhúng/tải/sao chép ảnh hoặc nội dung bài, không coi danh mục URL là giấy phép nội dung. Nguồn yêu cầu đồng ý bằng văn bản khi phát hành lại; chưa có đồng ý đó. Chỉ khi người dùng bấm mới mở trang ngoài, rel noopener noreferrer và referrerpolicy no-referrer; không thêm năm sinh/tuổi/thông tin tài khoản vào query. Có thể đọc quan niệm giải trí tại nguồn khi có mạng, không có luận giải năm offline, không lập lá số hay khuyến nghị y tế/tài chính. Muốn hiển thị đầy đủ 4 lĩnh vực trong ứng dụng vẫn cần bộ luận giải có quyền sử dụng, phương pháp và phiên bản rõ; chưa nghiệm thu yêu cầu này.

## Thông tin năm ngay trong ứng dụng · 17/12/2026
ZodiacView hiển thị Can Chi và nạp âm của năm xem, quan hệ địa chi với con giáp/năm sinh đang tra, cùng diễn giải ngắn theo đúng nhãn quan hệ đã có trong knowledge.ts. Đây là dữ liệu lịch và tên gọi trong quy ước dân gian, không phải luận đoán cá nhân; riêng con giáp không đủ để suy ra nạp âm cá nhân. Phần này không thay thế hoặc sao chép bài luận giải bên ngoài. Chưa có bộ dự báo có nguồn và quyền sử dụng cho công việc, tài chính, tình cảm, đời sống; giữ riêng phần câu hỏi tự nhìn lại.
