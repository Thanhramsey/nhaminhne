# Hàng đợi công việc · 16/12/2026

Thực hiện từng việc và nghiệm thu trước khi mở phần phụ thuộc. Việc độc lập có thể tiếp tục khi một mục chờ xác nhận; không tự suy đoán dữ liệu còn thiếu. Đây là các việc còn mở, không phải danh sách tính năng mới để làm đồng loạt.

| Thứ tự | Công việc | Trạng thái/điều kiện |
|---|---|---|
| 1 | Hoàn tất mốc giỗ âm đã yêu cầu | Đã nhập theo mốc âm người dùng xác nhận, kiểm lặp 5 năm và chống trùng. Lịch dương/sinh nhật giữ nguyên. |
| 2 | Kiểm chứng dữ liệu/quyền sau backup/restore các module mới | Đã đạt local: 69 bảng, fixture giả, mã hóa/ảnh/consent/bé có editor/metadata xe/trả góp. Xem M8_LOCAL_REPORT.md. |
| 3 | Hồi quy và đồng bộ checklist theo phạm vi mới | Đã đạt bộ chung cuối 52/52 E2E, 91 backend, lint/typecheck/build sau hai yêu cầu editor/xe; chi tiết trong IMPLEMENTATION_STATUS.md. |
| 4 | UAT gia đình trên điện thoại thật | Cần người dùng thử theo docs/UAT.md: hai tài khoản phụ huynh, chia sẻ/thu hồi bé, lịch dương/âm, trả góp nhiều kỳ, giao diện tối và DateField. Không nhận đã thử Android/iPhone thật. |
| 5 | Luận giải tử vi đầy đủ trong ứng dụng | Chờ bộ nội dung có quyền phát hành, phương pháp/phiên bản rõ. Hiện chỉ có liên kết nguồn năm 2026. Không tự bịa hoặc sao chép bài báo chưa được phép. |
| 6 | Hosting staging, cron/Push/restore và rollback | Chờ môi trường, quyền truy cập và phạm vi cho phép. Không bật gửi thật hoặc triển khai production theo ủy quyền làm local. |

Không tự nhập năm sinh/biển số/odo/ngày thanh toán chưa được cung cấp. Dữ liệu nhập local và mapping ở .local ngoài Git. M8 tổng thể còn mở dù các kiểm tra local đạt.

## Sau bổ sung admin tài khoản đại gia đình
Đã có luồng tạo/gán và quyền theo family tại local, migration bổ sung và UI. Theo yêu cầu không chạy test BE/FE, chưa nghiệm thu hồi quy/thiết bị cho phần mới. Khi người dùng muốn kiểm chứng tiếp: UAT chủ/admin/viewer và đổi mật khẩu lần đầu; rồi mở rộng fixture diễn tập backup/restore với hai bảng capability/delegation và cờ must_change_password trên dữ liệu giả. Không dùng DB gia đình làm fixture, không chép mật khẩu hoặc thông tin thật vào Git. Không coi kết quả M8 trước đây là đã kiểm tính năng này.
