# Thời tiết Trang chủ · 18/12/2026

## Nguồn miễn phí

Chọn Open-Meteo vì không cần tài khoản/API key, dùng trực tiếp HTTPS từ trình duyệt. Theo [điều khoản](https://open-meteo.com/en/terms) và [bảng giá](https://open-meteo.com/en/pricing) kiểm ngày 18/12/2026, Free API chỉ cho phi thương mại, dưới 10.000 lượt/ngày, 5.000/giờ, 600/phút và 300.000/tháng; không bảo đảm uptime. Phù hợp ứng dụng gia đình hiện tại. Nếu chuyển sang thương mại phải kiểm lại điều kiện, không tự mua gói.

- [Forecast API](https://open-meteo.com/en/docs): nhiệt độ, cảm giác như, độ ẩm, gió, mã WMO, dự báo ba ngày min/max và xác suất mưa. Đơn vị °C/km/h, múi giờ Asia/Ho_Chi_Minh. Nhãn WMO được dịch tiếng Việt, nhiệt độ làm tròn khi hiển thị; không phải số đo cảm biến tại nhà.
- [Geocoding API](https://open-meteo.com/en/docs/geocoding-api): tìm tỉnh/thành Việt Nam với countryCode=VN, tối đa tám kết quả. Địa danh có thể chưa khớp tên hành chính mới; có thể tìm không dấu/tên thành phố khác.
- UI ghi nguồn Open-Meteo, giấy phép dữ liệu CC BY 4.0 và GeoNames cho địa danh. Icon dùng @mdi/js đã có, không ảnh/CDN ngoài.

## Luồng và riêng tư

WeatherCard được lazy-load trên Trang chủ web/PWA. Theo yêu cầu mới, mặc định Pleiku/Gia Lai (GeoNames 1569684: 13.98333,108), tải dự báo mặc định trước rồi tự xin vị trí trên Trang chủ. getCurrentPosition dùng enableHighAccuracy=false, maximumAge15phút, timeout8giây; tọa độ được làm tròn hai chữ số thập phân trước gửi. Thành công đổi nhãn thành Gần vị trí hiện tại; thất bại/từ chối/HTTP không an toàn giữ Pleiku và nút Đổi nơi. Có Dùng vị trí hiện tại để xin lại bằng thao tác rõ ràng. Không watchPosition/định vị nền. Permissions-Policy ở Laravel và public/.htaccess chuyển geolocation từ () sang (self), không cấp iframe ngoài; người dùng vẫn phải cấp quyền trình duyệt.

Trình duyệt gọi hai host cố định api.open-meteo.com và geocoding-api.open-meteo.com với credentials omit, no-referrer, cache no-store; nhà cung cấp vẫn thấy IP mạng và tên địa điểm/toạ độ gần đúng được tra cứu. Không gửi tên tài khoản, cookie/token, dữ liệu gia đình hay tài chính. Không dùng axios instance có auth của app.

Không lưu tọa độ tự động hoặc lựa chọn mới vào localStorage, DB hay log. Lựa chọn tỉnh/thành thủ công dùng trong lần mở hiện tại; lần sau lại Pleiku rồi định vị. Preference thành phố cũ từ phiên bản trước không còn được đọc. Không lưu dự báo trong storage/Service Worker; cache RAM tối đa mười khu vực, khóa theo tọa độ, TTL 15 phút, giảm lượt gọi khi mở lại/nhấn cập nhật. Không polling nền. Có nút cập nhật, mốc dữ liệu theo giờ Việt Nam, timeout 12 giây, hủy khi unmount, lỗi mạng/429 hiển thị thông báo và không thay số liệu bằng giá trị giả. Chưa hỗ trợ offline dự báo.

Không migration, secret, backend proxy, cron, Push thời tiết hay dịch vụ trả phí. Không phát sinh yêu cầu PHP outbound mới, phù hợp cách phục vụ static hiện tại; khả năng trên thiết bị/hosting thật chưa nghiệm thu.

## Kiểm tra đã làm

vue-tsc --noEmit và build frontend/PWA thành công. Gọi đọc API thật với một thành phố công khai: geocoding có kết quả, forecast đủ trường current và ba ngày; GET cả hai API trả Access-Control-Allow-Origin *. Không chạy test/lint theo yêu cầu; chưa thử tương tác web/iPhone/Android/PWA thật. Cần người dùng kiểm chọn địa điểm, đổi nơi, mất mạng và bố cục mobile. Không nhập dữ liệu cá nhân hay triển khai production.
