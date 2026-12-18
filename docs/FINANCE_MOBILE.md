# Thu chi trên mobile

18/12/2026: chỉ chỉnh BookView.vue và phần điều hướng trang trong ledger.ts; không đổi API/schema/quy tắc tiền, Book hay phân quyền.

- Dưới960px: Ghi nhanh là nút chính, chức năng owner ít dùng trong menu Quản lý. Ví có dòng thu/mở gọn; tổng quan thu/chi/chênh lệch compact, sau đó là giao dịch. Ngân sách, biểu đồ và định kỳ thu gọn bên dưới, biểu đồ chỉ mount khi mở. Cảnh báo vượt hạn mức vẫn thấy ở summary ngân sách. Desktop giữ hai cột/mở các khối phụ.
- Tìm Từ ngày/Đến ngày ngay đầu giao dịch bằng DateField/VDatePicker hiện có, nút Tìm giao dịch/Tháng này cao44px. Ngày trống hoặc ngược bị chặn và có thông báo. Bấm áp dụng mới thay khoảng đang xem, về trang1. Khoảng áp dụng được ghi rõ; bộ lọc dùng chung tổng quan và xuất CSV/XLSX như API hiện tại. Số dư ví vẫn toàn bộ lịch sử, ngân sách theo tháng của ngày kết thúc.
- Server vẫn20giao dịch/trang, không tải toàn bộ rồi cắt client. Thanh trên ghi vị trí mục/tổng và trang trước/sau, thanh dưới có nút tiếp tục. Giữ khoảng ngày khi chuyển trang, cuộn về đầu giao dịch để không phải kéo từ đáy. Nếu người khác xóa làm trang vượt last_page, nạp lại trang cuối hợp lệ. Không đổi đồng bộ định kỳ sẵn có trong useLedger.load.
- Dòng giao dịch gọn: loại/danh mục và số tiền, ngày/ví/người ghi/ghi chú; giữ đầy đủ nội dung và VND, không rút gọn/cắt tiền. Sửa/xóa bằng icon ở phải với title/aria-label và vùng chạm44px. Quyền canEdit giữ nguyên. Xuất CSV/XLSX trong menu tải xuống; bổ sung danh mục gợi ý chuyển vào quản lý danh mục, không bỏ chức năng.
- Nhớ kiểu cấu hình Vuetify/Vietnamese/Be Vietnam Pro hiện có; không đổi DateField dùng chung hoặc backend. Hộ/cá nhân đang bật mới xem sổ, không mở cho đại gia đình.

TypeScript và build frontend/PWA đã qua (85precache, còn cảnh báo main/PDF chunk>500KB). Theo yêu cầu không chạy test/lint, không thao tác dữ liệu thật, chưa UAT responsive/DatePicker/dialog trên iPhone/Android hoặc desktop. Cần người dùng kiểm lọc khoảng, đổi trang khi nhiều giao dịch/xóa trang cuối, quyền viewer/member/owner, mở các khối phụ và menu trên màn hẹp. Không commit/deploy.
