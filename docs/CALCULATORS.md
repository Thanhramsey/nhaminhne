# Bộ tính toán · 20/12/2026

Giao diện dùng nhóm Bảo hiểm, Tiền bạc, Đời sống. Desktop chọn thẻ công cụ, mobile dùng VSelect; kết quả cạnh form ở desktop và bên dưới ở mobile. Thông tin nguồn mở theo yêu cầu, các ô năm/tháng BHXH ghép cặp để bớt cuộn.

Chín công cụ gồm trợ cấp thất nghiệp, BHXH một lần, lãi tiết kiệm, vay trả góp, mục tiêu tiết kiệm, chia tiền, giảm giá liên tiếp, so đơn giá và tiền xăng chuyến đi. Các số ban đầu là minh họa. Chỉ tính trong trình duyệt, không ghi thu chi, lưu form hoặc gửi đầu vào lên API.

## BHTN

Theo [hướng dẫn của BHXH về Điều 38–39 Luật Việc làm 2025](https://baochinhphu.vn/bon-dieu-kien-huong-tro-cap-that-nghiep-tu-2026-102260116155112955.htm), lấy 60% bình quân 6 tháng đã đóng gần nhất, giới hạn 5 lần lương tối thiểu vùng áp dụng ở tháng đóng cuối. 12–36 tháng đóng tương ứng 3 tháng hưởng, sau đó mỗi đủ 12 tháng thêm 1 tháng, tối đa 12 tháng hưởng. Nhập số tháng chưa hưởng, không tự quyết định điều kiện hồ sơ.

Mức lương tối thiểu vùng 2026 là 5.310.000 / 4.730.000 / 4.140.000 / 3.700.000 đồng theo [Nghị định 293/2025](https://baochinhphu.vn/chi-dao-dieu-hanh-cua-chinh-phu-thu-tuong-chinh-phu-ngay-10-11-2025-102251110184225621.htm). UI ghi rõ năm 2026; cần cập nhật khi quy định đổi, không áp dụng dự thảo 2027.

## BHXH một lần

Theo [hướng dẫn năm 2026 của BHXH](https://baochinhphu.vn/dieu-kien-va-muc-huong-bhxh-mot-lan-102260413155753513.htm) về Luật BHXH 2024. Công cụ cho BHXH bắt buộc, nhận mức bình quân tiền lương đã điều chỉnh do người dùng cung cấp, chưa tính hỗn hợp tự nguyện/khoản hỗ trợ.

Mỗi năm trước 2014 nhân 1,5 tháng bình quân, từ 2014 nhân 2 tháng. Tháng lẻ 1–6 tính nửa năm, 7–11 tính một năm theo [giải đáp của BHXH](https://baohiemxahoi.gov.vn/hoidap/Pages/default.aspx?ItemID=316088). Khi có cả hai giai đoạn, chuyển tháng lẻ trước 2014 sang sau. Nếu chỉ có trước 2014, quy đổi trong giai đoạn trước. Tổng dưới 12 tháng yêu cầu nhập tổng đã đóng quỹ hưu trí/tử tuất thực tế, giới hạn 2 tháng bình quân, không mặc định tỷ lệ 22% cho mọi giai đoạn.

Kết quả chỉ ước tính số tiền khi đủ điều kiện hưởng, không kết luận được rút sau bao lâu. Không thu thập tuổi, tình trạng sức khỏe hoặc hồ sơ thật.

## Giới hạn kiểm tra

Giữ calculate.ts cũ để dùng cho tiết kiệm/vay. Trip chia riêng để không phụ thuộc ô lãi/thời hạn. Hàm bảo hiểm và kiểm đầu vào tách trong benefits.ts/lifeCalculators.ts. Chưa chạy test/lint theo yêu cầu, chưa nghiệm thu trên thiết bị.
