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
