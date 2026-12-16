# Hàng đợi công việc · 16/12/2026

Thực hiện từng việc và nghiệm thu trước khi mở phần phụ thuộc. Việc độc lập có thể tiếp tục khi một mục chờ xác nhận; không tự suy đoán dữ liệu còn thiếu. Đây là các việc còn mở, không phải danh sách tính năng mới để làm đồng loạt.

| Thứ tự | Công việc | Trạng thái/điều kiện |
|---|---|---|
| 1 | Hoàn tất mốc giỗ âm đã yêu cầu | Chờ người dùng chọn giữa mốc âm đã ghi và mốc quy đổi; không tự thay ngày. Lịch dương và sinh nhật đã nhập, không cần nhập lại. |
| 2 | Kiểm chứng dữ liệu/quyền sau backup/restore các module mới | Đã đạt local: 68 bảng, fixture giả, mã hóa/ảnh/consent/bé/trả góp. Xem M8_LOCAL_REPORT.md. |
| 3 | Hồi quy và đồng bộ checklist theo phạm vi mới | Đã đạt kiểm tra tập trung cuối sau sửa: 12/12 E2E liên quan, 87 backend, lint/typecheck/build; chi tiết và giới hạn lượt chung trong IMPLEMENTATION_STATUS.md. |
| 4 | UAT gia đình trên điện thoại thật | Cần người dùng thử theo docs/UAT.md: hai tài khoản phụ huynh, chia sẻ/thu hồi bé, lịch dương/âm, trả góp nhiều kỳ, giao diện tối và DateField. Không nhận đã thử Android/iPhone thật. |
| 5 | Luận giải tử vi đầy đủ trong ứng dụng | Chờ bộ nội dung có quyền phát hành, phương pháp/phiên bản rõ. Hiện chỉ có liên kết nguồn năm 2026. Không tự bịa hoặc sao chép bài báo chưa được phép. |
| 6 | Hosting staging, cron/Push/restore và rollback | Chờ môi trường, quyền truy cập và phạm vi cho phép. Không bật gửi thật hoặc triển khai production theo ủy quyền làm local. |

Không tự nhập năm sinh/biển số/odo/ngày thanh toán chưa được cung cấp. Dữ liệu nhập local và mapping ở .local ngoài Git. M8 tổng thể còn mở dù các kiểm tra local đạt.
