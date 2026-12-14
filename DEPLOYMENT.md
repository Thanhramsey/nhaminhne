# Triển khai
Chỉ đã chạy local. [InfinityFree thông báo PHP 8.4](https://forum.infinityfree.com/t/free-hosting-is-now-upgraded-to-php-8-4/120906), [Laravel 13 yêu cầu PHP 8.3+](https://laravel.com/php/docs/releases). Kiểm tra lại PHP, extension, InnoDB, quota inode, HTTPS và rewrite trên tài khoản cụ thể.

## Laragon
Theo README. Có thể thay artisan serve bằng Apache vhost có DocumentRoot và Directory trỏ đúng backend/public, AllowOverride All, Require all granted và mod_rewrite. Cấu hình API_PROXY tương ứng. .htaccess tại gốc chặn truy cập qua www. Không bỏ bảo vệ gốc.

## Gói phát hành riêng
Dùng bản sao sạch. Trong frontend chạy npm ci và npm run build. Trong backend chạy composer install --no-dev --optimize-autoloader và composer check-platform-reqs. Đưa dist vào public cạnh index.php, giữ .htaccess. Upload qua File Manager hoặc FTPS, không cần Node hay SSH. Chỉ public trong web root, phần còn lại ngoài web, cập nhật đường dẫn autoload, maintenance và bootstrap trong index.php nếu tách thư mục. Cấp quyền ghi storage và bootstrap/cache. Tạo .env riêng, khóa mới cho lần đầu, APP_ENV=production, APP_DEBUG=false, APP_URL HTTPS, SANCTUM_STATEFUL_DOMAINS đúng host, SESSION_SECURE_COOKIE=true, DB riêng. Không seed.

## InfinityFree thử nghiệm
Chỉ dùng dữ liệu giả. Dừng nếu không cô lập được source và env hoặc thiếu extension. Tắt PUSH_ENABLED và AUTOMATION_ENABLED, QUEUE_CONNECTION=sync. Không có CLI thì migrate vào schema local trống tương thích và import cấu trúc kèm bảng migrations bằng phpMyAdmin cho lần đầu. Không tạo route chạy artisan. Thử challenge trình duyệt, cookie CSRF, reload SPA, API 404, kiểm soát upload. M3 kiểm tra SW, cài PWA và nhắc khi mở ứng dụng không Cron.

## AZDIGI dự kiến
Xác minh PHP, SSL, LiteSpeed rewrite, outbound HTTPS, giới hạn 3 GB và Cron trước. Backup trước khi chạy php artisan migrate --force trong release đã duyệt. M3 cấu hình Cron chạy php artisan schedule:run theo chu kỳ được hỗ trợ, queue database theo đợt giới hạn, khóa chống chồng. Giám sát dung lượng và lỗi. Khi lỗi chuyển maintenance, phục hồi release trước và cấu hình tương thích, nếu cần [restore vào DB mới](docs/BACKUP_RESTORE.md), kiểm tra quyền rồi mở lại.
