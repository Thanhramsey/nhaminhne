# Danh sách và lịch sử gọn · 18/12/2026

Web và mobile dùng HistoryControls cho tìm kiếm chủ động bằng nút Tìm/Enter và chuyển trang phía trên; giữ phân trang phía dưới hiện có. Mặc định 12 mục mỗi trang. Nút tạo bản ghi nằm trước lịch sử, tác vụ từng dòng nằm bên phải; nhật ký bé mở/thu chi tiết và chỉ dựng media khi mở. Quỹ có khoản ghi bất biến nên không thêm sửa/xóa lịch sử.

## API đọc lịch sử

| Màn | Tham số bổ sung | Phạm vi tìm kiếm |
| --- | --- | --- |
| Xe/khoản phí | `logs_q`, `logs_page`, `logs_kind` | Ghi chú trong nhật ký đúng hồ sơ |
| Quỹ tiết kiệm | `q`, `page` trên entries | Ghi chú góp/rút trong đúng goal và Book |
| Sổ nợ | `q`, `page` trên payments | Ghi chú trả trong đúng debt và Book cá nhân |
| Trả góp | `q`, `page` trên chi tiết | Ghi chú lịch sử ghi đóng của đúng hợp đồng và Book |
| Bé nhà mình | `q`, `kind`, `year`, `month`, `order`, `page` | Tiêu đề/ghi chú sau kiểm quyền hồ sơ |

Chuỗi tìm tối đa 100 ký tự. Query lọc được nhóm bằng ngoặc khi OR, áp dụng trước paginate và sau giới hạn quyền. Tổng tiền, tiến độ, tiêu hao, số lịch sử dùng để khóa chỉnh hợp đồng không lấy theo trang/kết quả tìm. Không thay schema, dữ liệu hay quy tắc ghi tiền.

## Danh sách có dữ liệu sẵn

- Lịch các kỳ trả góp: phân trang hiển thị 12 mục và tìm số kỳ/ngày hạn/ghi chú, lọc đã/chưa đóng trên lịch đầy đủ hiện có. Chọn nhiều vẫn áp dụng đầy đủ lịch như nhãn nút hiện hành, không giới hạn theo trang đang xem.
- Checklist chuyến đi: mặc định thu gọn, khi mở có tìm nội dung và 12 việc mỗi trang; giữ ID/version và tính tiến độ trên toàn checklist. Đây là dữ liệu JSON trong hồ sơ, không tạo API phân trang việc riêng.
- Nhóm chia tiền: tìm tên khoản/người trả và tìm người gửi/nhận/trạng thái thanh toán, hiển thị 12 mục mỗi trang bằng PagedHistory. API M5 vẫn trả dữ liệu nhóm đầy đủ để tính số dư/đề xuất; phân trang này chỉ giảm số dòng dựng trên giao diện, chưa giảm payload API. Không đổi thuật toán phân chia/xác nhận nhận tiền.
- Hồ sơ liên hệ, đồ cất đâu, đếm ngược và hóa đơn đính kèm không có lịch sử dài tương tự; giữ phân trang hiện có hoặc giới hạn tệp. Gia phả giữ đầy đủ quan hệ để dựng cây.

## Kiểm tra

Đã chạy vue-tsc --noEmit, PHP syntax trên năm controller và build frontend/PWA. Không chạy test/lint theo yêu cầu người dùng. Chưa kiểm tra tương tác hoặc thiết bị thật; cần người dùng review tìm kiếm, chuyển trang, lọc nhóm/trạng thái và thao tác trên dòng. Không deploy production.
