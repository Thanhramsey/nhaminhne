# Biểu tượng Nhà Mình Nè! v2

Logo SVG riêng: mái nhà màu kem/vàng ấm, hình gia đình và tim san hô trên nền xanh ngọc có chiều sâu nhẹ. Không nhúng chữ nhỏ vào icon. Master editable: frontend/public/brand-v2.svg. BrandMark dùng cùng master tại đăng nhập, sidebar và logo mobile. Màu thương hiệu cố định, màu giao diện tài khoản vẫn áp dụng cho các nút/tab/nền như trước.

`npm run prepare:icons` trong frontend dùng @resvg/resvg-js đã khóa sẵn, không thêm dependency/API ngoài. Build chạy bước này tự động. Sinh PNG32/48/favicon,180iPhone nền opaque,192/512purpose any,512maskable nền kín và safe area,96badgealpha đơn sắc, favicon-v2.ico. Tệp cũ giữ để các bản app/worker cũ còn tải được, tệp mới có tên v2 tránh cache URL cũ.

index.html khai báo favicon SVG/PNG/ICO và apple-touch-icon mới; manifest dùng PNG v2 và icon purpose maskable riêng; sw.ts dùng icon/badge mới. SVG/ICO được thêm vào precache để logo dùng được khi shell offline. Không đổi payload, recipient hoặc gửi thử Push.

SVG thiết kế bằng mã vector trong repository, raster hóa local. Đã xem ảnh PNG512 sau render, chưa kiểm logo nhỏ trên mọi màn hoặc icon trên thiết bị thực tế. Android có thể cập nhật icon sau khi nhận manifest; iOS/Home Screen shortcut có thể giữ ảnh cũ và cần người dùng thêm lại app. Không hứa tự thay icon ngoài màn hình chính ngay sau cập nhật SW.
