# Đọc ảnh hóa đơn và giá lần trước
M7c dùng Tesseract.js 7.0.0, tesseract.js-core 7.0.0 (Apache-2.0), @tesseract.js-data/eng và vie 1.0.0 (MIT theo package metadata, dữ liệu từ naptha/tessdata). Phiên bản khóa trong package-lock.json. [API chính thức](https://github.com/naptha/tesseract.js/blob/master/docs/api.md) và [cách tự host](https://github.com/naptha/tesseract.js/blob/master/docs/local-installation.md).

## Chuẩn bị
npm ci chạy postinstall để copy worker, core LSTM và hai ngôn ngữ từ node_modules vào public/ocr. npm run build cũng chạy prepare:ocr. Có thể chạy npm run prepare:ocr trước npm run dev. Không tải mô hình từ CDN trong lúc đọc hóa đơn.
Các tệp tạo ra không commit vào Git. public/ocr và dist/ocr phải được triển khai cùng bản frontend, gồm license được script copy. Tổng hiện khoảng 24,8 MB cho các biến thể và ngôn ngữ. Trình duyệt chọn một core phù hợp, không tải cả ba. Service worker không precache thư mục này. Chưa hứa đọc ảnh khi ngoại tuyến.

## Cách dùng
Căn bếp → Tủ lạnh → Chụp hóa đơn để nhập tủ, hoặc Giá lần trước → Thêm lần mua / đọc hóa đơn.
Chọn ảnh rõ, thẳng, có đầy đủ số lượng và tổng từng dòng. Giới hạn JPEG, PNG, WebP dưới 10 MB, tối đa 30 megapixel, thu nhỏ cạnh dài về tối đa 2400 pixel trước OCR.
Ảnh hiển thị để đối chiếu, chữ nhận dạng cũng có thể sửa. Bộ tách gợi ý tối đa 60 dòng. Gạch bỏ dòng không phải hàng hóa, sửa tên, lượng, đơn vị, tổng tiền VND và vị trí. Có đổi kg sang g, lít sang ml nếu đọc rõ số lượng. Khi thiếu đơn vị, gợi ý phần và đánh dấu chưa chắc chắn. Không suy ra hạn dùng từ ngày in hóa đơn.
Chọn ngày mua, cửa hàng, các dòng đưa vào tủ và xác nhận đã đối chiếu. Thay đổi nội dung làm bỏ dấu xác nhận. Tạo lô và lịch sử giá cùng một lần. Hạn dùng ban đầu có thể để trống, muốn nhắc thì mở Sửa lô sau khi nhập.

## Giới hạn
Đã thử OCR thật trên ảnh hóa đơn giả do mã vẽ, ở Chrome desktop và viewport mobile. Chưa thử camera điện thoại thật, hóa đơn nhà bán lẻ thực tế, HEIC, PDF, chữ viết tay hoặc ảnh nhiều cột phức tạp. Không công bố tỷ lệ nhận dạng chính xác.
Các dòng giảm giá, thuế, tổng hóa đơn và cột giá có thể bị đọc nhầm, người dùng cần kiểm tra tổng dòng sau giảm giá. Không tạo giao dịch thu chi M4. Chưa có parser riêng cho từng siêu thị.
Mô hình chạy trên thiết bị, ảnh và toàn bộ OCR text không gửi lên server. Chỉ dữ liệu đã chọn mới POST vào API cùng hash ảnh SHA-256 để phát hiện cùng tệp nhập lặp trong cùng hộ. Ảnh khác cách mã hóa có thể có hash khác. UUID chặn gửi lặp cùng thao tác, không phát hiện mọi trường hợp hóa đơn trùng.
Thử nghiệm chỉ dùng ảnh giả, không đưa hóa đơn thật có thông tin cá nhân vào repo.
