# Nguồn bảng giá và lịch sử · 20/12/2026

Đã xác nhận DuLieu.dev trả HTTP 503 ở cả gold, coffee, fuel. Luồng bảng giá/biểu đồ đã chuyển sang GET /api/v1/market/{product} qua Laravel, giữ kiểm auth và private no-store, không cache API trong service worker. Không cần API key hoặc thay DB.

## Nguồn

- Vàng lấy API công khai [Vang.today](https://vang.today/vi/api), hiện tại /api/prices và lịch sử /api/prices?type=SJL1L10&days=30. Trong nước VND/lượng, biểu đồ giá bán SJC 9999 cùng nguồn bảng giá, không còn nhãn DOJI cho chuỗi SJC. API chỉ cung cấp tối đa 30 ngày.
- Cà phê lấy các trang tỉnh Giacaphe.com, đọc bảng ngày/giá công khai. Gia Lai, Lâm Đồng, Đắk Nông đang trả được 7 mốc mỗi tỉnh. Đắk Lắk có phần giá phụ thuộc JavaScript, không tự giải mã hoặc suy diễn, giữ partial=true.
- Xăng dầu lấy bảng Webgia/Petrolimex theo hai vùng, VND/lít. Liên kết lịch sử 2025/2026 trả trang không có nội dung nên chưa dùng. Mốc giá thực quan sát lưu trong cache backend với khóa tên/vùng/ngày, giới hạn tuổi 5 năm, không tạo ngày trung gian. Cache bị dọn thì lịch sử quan sát có thể mất, không coi đây là kho lịch sử dài hạn.

HTTP nguồn cố định, không nhận URL client, không redirect, giới hạn body 2 MB và timeout. Retry một lần chỉ với lỗi kết nối của thao tác GET. Cache nguồn 10 phút, cà phê 1 phút; dùng bản thành công gần nhất tối đa 7 ngày khi nguồn lỗi, có stale và ngày giá giữ nguyên. Cà phê đọc tuần tự, không để một tỉnh lỗi làm mất các tỉnh khác.

## DTO

GET market/{product}, product thuộc gold/coffee/fuel, history=1 để lấy chuỗi. Giới hạn 40 lượt/phút/auth.

Trả items với name, date ISO, price VND nguyên, zone (0 hoặc 1/2), buy/change nếu có. Kèm source, label, note, checked, stale, partial. Client có bộ nhớ 10 phút cho dữ liệu công khai và dùng lại request đang chạy, không lưu localStorage hoặc IndexedDB.

Ngày/Tháng/Năm trên biểu đồ là cách nhóm các mốc thực có. Luôn ghi khoảng ngày thật; không hứa 12 tháng/5 năm khi nguồn chỉ có 30 ngày hoặc một mốc. Đã chẩn đoán provider bằng dữ liệu nguồn công khai, chỉ ghi metadata số dòng/trạng thái, không dùng tài khoản hoặc dữ liệu cá nhân. Chưa nghiệm thu trình duyệt/điện thoại thật.
