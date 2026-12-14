# Nhà Mình Nè!
Đọc [trạng thái](IMPLEMENTATION_STATUS.md) trước. Dùng terminal Laragon PHP 8.3 có pdo_mysql, sqlite, mbstring, openssl, zip, Composer 2, MySQL 8.4 và Node 24. Nếu thiếu PATH thêm bin/php/<phiên bản>, bin/composer và bin/mysql/<phiên bản>/bin vào PATH của phiên terminal.

## Cài mới
Tạo schema MySQL trống riêng bằng CREATE DATABASE nhaminh_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci. Nếu tên đã có hãy chọn tên mới. Chỉ cấp quyền trên schema này. Trong backend chạy lần lượt
```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
# Chỉnh DB_* trong .env. Chỉ tạo khóa lần đầu khi APP_KEY trống.
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```
Seed chỉ chạy khi bảng người dùng và không gian trống, in mật khẩu ngẫu nhiên một lần ở local. Không ghi vào Git. Cửa sổ khác trong frontend chạy npm.cmd ci rồi npm.cmd run dev. Mở http://127.0.0.1:5173, giữ đúng host để cookie hoạt động. API_PROXY thay đích proxy nếu đổi cổng backend.

## Kiểm thử
- backend chạy php vendor/bin/pint --test và php artisan test (SQLite memory, cần pdo_sqlite và APP_KEY local). Không dùng migrate:fresh trên MySQL có dữ liệu.
- frontend chạy npm.cmd run lint, npm.cmd run typecheck, npm.cmd test, npm.cmd run build, npm.cmd run e2e (Chrome, hai server đang chạy). Không đưa dist vào Git.
- Xem [triển khai](DEPLOYMENT.md), [thiết kế](DESIGN_SYSTEM.md), [API](docs/API.md), [dữ liệu](DATABASE_DESIGN.md), [UAT](docs/UAT.md).

## M1 • Dùng thử
Đăng nhập bằng tài khoản giả a@example.test, b@example.test hoặc c@example.test. Đổi không gian bằng nút trên thanh đầu trang. Mở “Tạo không gian mới” để tạo hộ hoặc đại gia đình. Chọn hộ mình quản lý để tạo mã mời. Người đã có tài khoản đăng nhập trước rồi mở Cá nhân → Nhận lời mời. Khách mới chọn “Tôi có mã mời” ở trang đăng nhập. Chỉ dùng địa chỉ giả, không có email thật.

Bộ E2E cần seed mới với thứ tự ID mặc định, sử dụng A ở 360px và B ở 1366px, đưa lựa chọn của hai tài khoản về cá nhân. Trong PowerShell đặt E2E_PASSWORD_A và E2E_PASSWORD_B của phiên hiện tại bằng mật khẩu seed. Nếu đã lưu riêng tại .local/demo.txt theo định dạng mỗi dòng email và mật khẩu cách nhau bằng khoảng trắng, chạy trong frontend
```powershell
$demo = Get-Content ../.local/demo.txt
$env:E2E_PASSWORD_A = ($demo[0] -split '\s+')[1]
$env:E2E_PASSWORD_B = ($demo[1] -split '\s+')[1]
npm.cmd run e2e
```
File local này không được tạo tự động khi clone. Không dùng cho dữ liệu thật. Xóa bản lưu mật khẩu sau khi không cần dùng thử nữa.

## M2 • Lịch âm dương
Từ M1 giữ nguyên .env và DB, chạy php artisan migrate trong backend và npm.cmd ci ở frontend khi Vite đã dừng, sau đó mở lại hai server. Bảng tháng âm đã có sẵn trong Git. Xem [cách dùng, dữ liệu và quy tắc lặp](docs/CALENDAR.md). E2E chỉ dùng dữ liệu demo, tạo và xóa sự kiện thử trong lịch cá nhân A và B.

## M2b • Xem ngày và xem tử vi
Từ M2 chạy php artisan migrate trong backend, giữ .env và dữ liệu cũ. Không thêm dependency mới. Mở Lịch và chọn Xem ngày hoặc Xem tử vi. Đọc [nguồn, giới hạn và cách tra cứu](docs/ALMANAC.md).

## Bố cục web và hồ sơ
Sau đăng nhập, chọn không gian ở thanh trên. Mở Cá nhân để tạo nhóm, quản lý thành viên hoặc nhập mã mời. Menu góc phải có hồ sơ, giao diện tối, mật khẩu và đăng xuất. Nút ba gạch và nút cuối menu trái thay đổi chiều rộng. Chế độ màu và trạng thái sidebar được lưu theo trình duyệt. Dùng lại bảng users và sessions, không cần migration bổ sung cho lần chỉnh giao diện này.

## M3 · Thông báo và bản cài
Từ M2b, trong backend chạy `composer install` và `php artisan migrate` sau khi sao lưu. Giữ nguyên .env, APP_KEY và DB cũ. Trước khi chạy `php artisan test` trên Windows Laragon, đặt cấu hình OpenSSL trong chính cửa sổ PowerShell đó. PHP đọc đường dẫn khi khởi động.

```powershell
$env:OPENSSL_CONF = Join-Path (Split-Path (Get-Command php).Source) 'extras\ssl\openssl.cnf'
php artisan test
```

Trong frontend dừng Vite trước khi chạy `npm.cmd ci`, chạy lại dev và `npm.cmd run build` trước E2E. Playwright tự dùng preview cổng 4173. Để xem bản cài thủ công chạy `npm.cmd run preview` rồi mở http://127.0.0.1:4173/ khi API 8000 đang chạy. Cổng 5173 dành cho dev, không đăng ký service worker. Bấm chuông bên cạnh tài khoản, chọn không gian để xem nhắc việc. Xem [cách vận hành](DEPLOYMENT.md) và [các tình huống cần thử](docs/UAT.md).
