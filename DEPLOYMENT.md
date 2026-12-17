# Triển khai

## Push khi đóng PWA · cập nhật 17/12/2026
Xem [PUSH.md](docs/PUSH.md): Web Push cần HTTPS trên điện thoại, VAPID riêng, thiết bị chủ động cấp quyền và scheduler CLI chạy thật. Có `push:setup --subject=URL_HTTPS --enable` (chỉ local, không in secret), `push:status` và backend/tools/start-reminders.ps1 chạy worker local ẩn sau cấu hình. Shared hosting dùng Cron schedule:run theo đường dẫn thật nếu host hỗ trợ; không tạo endpoint web chạy cron. Người dùng đã cung cấp URLHTTPS và Push local đã bật, worker chạy có heartbeat. Windows cần OpenSSL trước khởi động PHP; PS1 bị policy chặn thì dùng lệnh native như bàn giao, không đổi policy. Chưa xác nhận điện thoại nhận thông báo, chưa production. Các đoạn cũ ghi chưa bật Push là trạng thái lịch sử.

Bắt đầu với [hướng dẫn hosting miễn phí từng bước](docs/HUONG_DAN_HOSTING_MIEN_PHI.md). [Hướng dẫn sử dụng](docs/HUONG_DAN_SU_DUNG.md) dành cho người nhà.

Lưu ý tương thích mới: InfinityFree giới hạn JS1MB trong khi OCR hiện có file .wasm.js gần4MB và hạn chế source ngoài htdocs; chưa đủ điều kiện upload nguyên bản. Xem nguồn/điều kiện và phương án thử HelioHost trong hướng dẫn mới, không dùng các bước bên dưới như xác nhận InfinityFree đã chạy được.

Chỉ đã chạy local. [InfinityFree thông báo PHP 8.4](https://forum.infinityfree.com/t/free-hosting-is-now-upgraded-to-php-8-4/120906), [Laravel 13 yêu cầu PHP 8.3+](https://laravel.com/php/docs/releases). Kiểm tra lại PHP, extension, InnoDB, quota inode, HTTPS và rewrite trên tài khoản cụ thể.

## Laragon
Theo README. Có thể thay artisan serve bằng Apache vhost có DocumentRoot và Directory trỏ đúng backend/public, AllowOverride All, Require all granted và mod_rewrite. Cấu hình API_PROXY tương ứng. .htaccess tại gốc chặn truy cập qua www. Không bỏ bảo vệ gốc.

## Gói phát hành riêng
Dùng bản sao sạch. Trong frontend chạy npm ci và npm run build. Trong backend chạy composer install --no-dev --optimize-autoloader và composer check-platform-reqs. Đưa dist vào public cạnh index.php, giữ .htaccess. Upload qua File Manager hoặc FTPS, không cần Node hay SSH. Chỉ public trong web root, phần còn lại ngoài web, cập nhật đường dẫn autoload, maintenance và bootstrap trong index.php nếu tách thư mục. Cấp quyền ghi storage và bootstrap/cache. Tạo .env riêng, khóa mới cho lần đầu, APP_ENV=production, APP_DEBUG=false, APP_URL HTTPS, SANCTUM_STATEFUL_DOMAINS đúng host, SESSION_SECURE_COOKIE=true, DB riêng. Không seed.

## InfinityFree thử nghiệm
Chỉ dùng dữ liệu giả. Dừng nếu không cô lập được source và env hoặc thiếu extension. Tắt PUSH_ENABLED và AUTOMATION_ENABLED, QUEUE_CONNECTION=sync. Không có CLI thì migrate vào schema local trống tương thích và import cấu trúc kèm bảng migrations bằng phpMyAdmin cho lần đầu. Không tạo route chạy artisan. Thử challenge trình duyệt, cookie CSRF, reload SPA, API 404, kiểm soát upload. M3 kiểm tra SW, cài PWA và nhắc khi mở ứng dụng không Cron.

## AZDIGI dự kiến
Xác minh PHP, SSL, LiteSpeed rewrite, outbound HTTPS, giới hạn 3 GB và Cron trước. Backup trước khi chạy php artisan migrate --force trong release đã duyệt. M3 cấu hình Cron chạy php artisan schedule:run theo chu kỳ được hỗ trợ, queue database theo đợt giới hạn, khóa chống chồng. Giám sát dung lượng và lỗi. Khi lỗi chuyển maintenance, phục hồi release trước và cấu hình tương thích, nếu cần [restore vào DB mới](docs/BACKUP_RESTORE.md), kiểm tra quyền rồi mở lại.

## M3 · Chạy cục bộ và điều kiện vận hành sau này
- Xem README về OPENSSL_CONF của Laragon. Cài dependency theo lock. Dùng gốc / cùng origin, HTTPS hoặc loopback. Phục vụ dist/sw.js, manifest.webmanifest và index.html với kiểm tra phiên bản khi tải lại, chỉ cache lâu assets có hash. Không rewrite API, Sanctum hoặc file SW về HTML. Trình duyệt hỏi trước khi tải lại bản mới. [Vite PWA](https://vite-pwa-org.netlify.app/guide/prompt-for-update.html).
- Local và InfinityFree giữ PUSH_ENABLED=false và AUTOMATION_ENABLED=false. Không cần worker. Khi mở ứng dụng, đổi phạm vi hoặc vào chuông, máy chủ tính bù từ hôm nay lùi 7 ngày theo UTC+7. Không có Cron thì chỉ giới hạn hiển thị 30 ngày, bản ghi cũ chưa tự dọn.
- Nếu sau này AZDIGI đã được duyệt, kiểm tra CLI, OpenSSL, cache chung có khóa và HTTPS ra ngoài. Bật AUTOMATION_ENABLED và đặt Cron gọi `php artisan schedule:run` trong backend mỗi phút, lịch xử lý mỗi 5 phút. Chạy riêng một đợt bằng `php artisan reminders:run`. Mỗi đợt tối đa 10 người × 25 sự kiện, 100 cặp chờ, 5 lần gửi, dọn 200 thông báo quá 30 ngày. Có con trỏ xoay vòng và khóa. Chỉ gửi từ 08 giờ Việt Nam cho hạn hôm nay chưa đọc. Khối lượng lớn có thể trễ hoặc bỏ qua khi sang ngày.
- Web Push cần cả hai cờ, VAPID_SUBJECT dạng mailto hoặc HTTPS, VAPID_PUBLIC_KEY và VAPID_PRIVATE_KEY. Chỉ tạo khóa ở môi trường riêng đã được duyệt qua Minishlink WebPush VAPID::createVapidKeys(), lưu riêng phía server, bảo vệ khóa và APP_KEY khi backup. Không đưa vào bundle hay log. Trình duyệt chỉ nhận khóa công khai. Sau đổi cấu hình làm mới config cache. Không cấu hình gửi thật trong MVP local.
- Theo dõi số lượng theo status, attempts, http_status trong notification_deliveries. Khi lỗi mạng, 429 hoặc 5xx thử lại sau 5 rồi 10 phút, tối đa 3 lần. 404/410 thu hồi thiết bị. Đánh dấu trước khi gọi dịch vụ để tiến trình bị ngắt không tự gửi lại. Khi mất phản hồi, dịch vụ có thể đã nhận, không bảo đảm đúng một lần trên mạng. Dùng cùng tag để gộp trên thiết bị. Khi có sự cố tắt hai cờ, giữ inbox và DB, khôi phục ứng dụng tương thích. Không rollback xóa bảng đang có dữ liệu.

## M4 · Điều kiện bổ sung
Cài OpenSpout theo composer.lock, kiểm tra PHP 8.3, dom, fileinfo, filter, libxml, xmlreader, zip và thư mục tạm có quyền ghi ngoài public. Kiểm tra quota, thời gian chạy và dọn tệp tạm còn lại sau tiến trình bị ngắt. Các lần xuất lớn giữ khóa sổ trong khi tạo tệp. Chạy migration 000006 sau khi sao lưu. Không rollback xóa bảng đã có dữ liệu. Build frontend theo lock có ECharts. Không cần cài worker cho lịch ghi sổ. Chỉ triển khai local ở mốc này.

## M5
Giữ cấu hình M4, sao lưu và chạy php artisan migrate cho migration 000007. Build lại frontend và kiểm tra bản cập nhật PWA. Không cần Cron, dịch vụ thanh toán hoặc thông tin ngân hàng. Không rollback xóa nhóm, phiếu hoặc giao dịch đã có dữ liệu.

## M6
Chạy migrations 000008 và 000009. Giữ storage/app/private ngoài document root và có quyền ghi. Backup cả DB lẫn hóa đơn riêng tư. Không tạo public symlink cho hóa đơn. Kiểm tra quota 2 MB mỗi tệp và 5 tệp mỗi tài sản. Lời nhắc dùng cấu hình M3 hiện tại. Không cần dịch vụ trả phí.

## M7a
Không thêm dependency hoặc dịch vụ. Sao lưu và chạy migration 000011, build frontend theo lock. Kiểm tra quota món/nguyên liệu và danh sách đi chợ. API chỉ chạy trong hộ có membership. Không cần Cron cho căn bếp.

## M7b
Chạy migration 000012 và build lại frontend. Không thêm thư viện hoặc dịch vụ. Nhắc hạn dùng sự kiện và inbox M3 hiện có. Kiểm tra quota 500 lô mỗi hộ, không nhập dữ liệu thật hay bật gửi Push trong đợt local.

## M7c
Thêm migration 000013. Frontend npm ci sẽ chuẩn bị tài nguyên OCR, build chuẩn bị lại để bảo đảm đủ. Dùng cùng origin, giữ worker JS, core JS/WASM và traineddata.gz dưới /ocr. Không rewrite các file thiếu thành index.html. Kiểm tra Content-Type JS/WASM/gzip và quyền public chỉ cho mô hình. Không cache dữ liệu riêng, OCR không được SW precache. Dung lượng static tăng khoảng 25 MB. Không cần PHP OCR hoặc API bên ngoài.

## M7d
Migration 000014, không thêm dependency hoặc storage ảnh. Build frontend và kiểm tra cập nhật PWA. Không cần Cron hoặc dịch vụ bên ngoài.

## M7e · Sổ tay
Không có dependency hoặc dịch vụ mới. Laragon chạy php artisan migrate bổ sung 000015 rồi build frontend như README; dữ liệu hiện có được giữ nguyên. InfinityFree/AZDIGI dùng cùng migration và bản build theo hướng dẫn ở trên, chưa kiểm thử hosting thực tế. Không cache API contacts trong PWA. Sau cập nhật kiểm tra hai tài khoản giả: private bị ẩn, shared xuất hiện đúng hộ, thu hồi chia sẻ và viewer không ghi được. Không đưa danh bạ thật vào môi trường thử.

## M7f · Checklist chuyến đi
Không thêm dependency hay dịch vụ. Laragon chạy php artisan migrate (000016) rồi build frontend; giữ .env, APP_KEY và DB hiện tại. InfinityFree/AZDIGI dùng cùng schema và build static theo quy trình ở trên, chưa triển khai thử trên hosting. Không cần Cron, không gửi nhắc, không cache API chuyến đi trong PWA. UAT hai tài khoản giả cùng hộ và một tài khoản khác hộ, kiểm tra phiên sửa cũ trả 409.

## M7g · Đếm ngược và Tiện ích
Không thêm dependency. Laragon chạy php artisan migrate (000017) và build frontend, giữ DB/env/APP_KEY. Múi giờ tính số ngày luôn Asia/Ho_Chi_Minh. InfinityFree/AZDIGI dùng cùng migration/static build theo hướng dẫn trên; chưa triển khai thử hosting. Không cần Cron hoặc dịch vụ ngoài; không tự gửi nhắc và không cache API countdown trong PWA. Kiểm tra hub ở 360/1366/1920px và quyền khác hộ bằng dữ liệu giả sau cập nhật.

## M7h · Quỹ
Laragon chạy php artisan migrate (000018) rồi build frontend; giữ env/APP_KEY và DB hiện tại, không cài dependency mới. InfinityFree/AZDIGI cùng migration/static build theo hướng dẫn, chưa thử hosting. Quỹ chỉ chạy khi sổ cá nhân/hộ đã chủ động bật; tắt thu chi cũng ẩn/chặn ghi quỹ. Không Cron, thanh toán, chuyển khoản hay đồng bộ ví. Không cache API quỹ, kiểm tra personal/household và phiên version cũ trước dùng thử. Chỉ dữ liệu giả.

## M7i · Sổ nợ
Laragon chạy php artisan migrate bổ sung 000019 và build frontend, không thêm dependency hoặc dịch vụ. Giữ env/APP_KEY/DB. InfinityFree/AZDIGI dùng cùng migration và static build theo hướng dẫn; chưa thử hosting. Chỉ sổ cá nhân đã bật được dùng; tắt ẩn/chặn ghi. Không Cron hoặc thông báo thật. UAT bằng dữ liệu giả, kiểm tra B không đọc nợ A dù biết ID. API không cache PWA.

## M7j · Bé và vòng đời tài chính
Laragon migrate 000020/000021 rồi build frontend, giữ DB/env/APP_KEY, không thêm dependency. Các cờ closed mặc định false, không sửa số dư hoặc lịch sử cũ. InfinityFree/AZDIGI dùng cùng migration/static build, chưa thử hosting. Bé không cần sổ thu chi bật, chỉ tài khoản tạo có quyền. Không Cron/API y tế/đồng bộ bên ngoài. JSON tải xuống chứa dữ liệu riêng của người xuất, cất giữ ở nơi phù hợp; file không lưu vào public server. Chỉ dùng hồ sơ giả khi UAT.

## M8a · Trước staging
Migration 000022/000023 thêm nhật ký CLI/index, không reset DB. Chạy kiểm thử và ops:check, backup mã hóa + thử restore theo docs/BACKUP_RESTORE.md trước migration dữ liệu thật. Composer CLI Laragon 2.9.4 có cảnh báo cần nâng cấp công cụ; app dependencies audit sạch tại thời điểm thử. npm ci/build từ lock có override build đã kiểm thử; không hạ plugin tự động.
Apache document root vẫn backend/public và SPA đúng origin; .htaccess public cho phép riêng vùng public, chặn dotfile/storage và gắn headers. Dữ liệu/source ngoài public vẫn bị root .htaccess chặn. Không expose URL file private trực tiếp, API auth download vẫn dùng. CORS cùng origin, no-store API, minimum CSP/frame/permissions; HTTPS/cookie Secure/HSTS cần kiểm trên hosting thật. Không tự bật trusted proxy wildcard hoặc CORS wildcard để chữa cấu hình sai.
Local backup yêu cầu maintenance và dừng mọi writer, secret key ngoài artifact/Git, disk riêng; restore sandbox không phải script production. Hosting thiếu CLI/quyền tạo MySQL user cần thủ tục thủ công least privilege trong tài liệu. Chưa tự cài cron/backup retention/Push hoặc mua hosting; chưa có staging/AZDIGI nghiệm thu. M8_LOCAL_REPORT.md là kết quả local và các điều kiện còn thiếu, không là chấp thuận phát hành.

## Bổ sung trả góp
Laragon: giữ env/APP_KEY/DB, chạy php artisan migrate --no-interaction tại backend để thêm 000024 (ba bảng), không seed/reset dữ liệu đang có. Frontend npm ci, npm run lint, npm run typecheck, npm test và npm run build từ lock; phục vụ lại dist theo cấu hình hiện tại. Sau migrate kiểm trạng thái 27 migration và thử bằng dữ liệu giả. Chưa có cron hoặc dịch vụ ngoài mới.
InfinityFree/AZDIGI vẫn theo hướng dẫn hiện có, cần kiểm MySQL FK ghép và quy trình migration/backup trên hosting riêng trước phát hành; không tuyên bố đã triển khai. Không nhập dữ liệu sheet thật hoặc restore đè schema app. Module mới đi theo backup toàn DB hiện tại; đọc docs/INSTALLMENTS.md và UAT trước dùng.

## Migration 000025
Sao lưu theo quy trình hiện có rồi chạy migrate để cho phép paid_on NULL của lịch sử trả góp nhập thiếu ngày; local hiện 28 migration. Không dùng migration down khi có dòng thiếu ngày: thao tác bị chặn, không tự điền ngày giả. Không upload .local/credentials/source/ảnh kiểm tra chứa dữ liệu người dùng. Không triển khai production trong lượt nhập local này.

## Hồ sơ tài khoản · migration 000026
Giữ env/APP_KEY, backup DB+file theo quy trình, chạy migrate --no-interaction (local 29 migration), npm ci/lint/typecheck/test/build. Không seed hoặc sửa dữ liệu cá nhân cũ. Cần PHP GD/JPEG và fileinfo để kiểm/tái mã hóa avatar, storage local writable ngoài public, post_max_size/upload_max_filesize đủ 2MB cùng multipart overhead. Không storage:link thư mục avatar, không tải .local lên hosting.
APP_KEY bảo vệ CCCD; không key:generate trên dữ liệu đang có, lưu key backup riêng và giữ nguyên khi restore. Backup/restore bao gồm storage private và DB. Trước rollback 000026 phải đánh giá/backup các cột profile/consent/link mới, không tự xóa dữ liệu đã nhập. Chưa triển khai InfinityFree/AZDIGI hoặc nghiệm thu HTTPS thực tế. Xem docs/ACCOUNT_PROFILES.md.

## Cập nhật quản trị tài khoản đại gia đình
Giữ DB, .env và APP_KEY. Chạy php artisan migrate để thêm migration 2026_12_16_000030, build frontend cùng phiên bản backend và cập nhật PWA như quy trình hiện có. Không seed/reset. Chủ family cũ có quyền admin ngầm định; hộ cũ cần chủ hộ cho phép thêm người, không tự liên kết theo tên. Tài khoản cũ không bị buộc đổi mật khẩu, chỉ tài khoản mới tạo từ admin mới có cờ must_change_password. Chi tiết ở docs/FAMILY_ACCOUNTS.md. Lần thay đổi này chỉ chạy local; chưa triển khai InfinityFree/AZDIGI hoặc production.

## Admin sửa/reset tài khoản
Không đổi schema hoặc seed lại DB. Cập nhật đồng bộ các controller/profile helpers/routes mới và frontend build; cần GD như upload avatar hiện tại. Giữ env/APP_KEY. API thêm Sanctum AuthenticateSession để kiểm phiên sau password reset; không xóa toàn bộ session người dùng để triển khai. Gói ZIP chuẩn bị trước trong .local chưa tự cập nhật ở lần sửa này, hosting chưa được upload lại. Luồng local/Quick Tunnel dùng source + dist mới.

## Nâng cấp username/contact (000031)
Giữ APP_KEY/env/private uploads, sao lưu riêng trước migration, cập nhật backend + chạy migrate rồi build/copy frontend cùng đợt; không seed/reset DB có dữ liệu. PWA cần xác nhận Cập nhật trước đăng nhập: bản cũ gửi email sẽ422. Migration không đổi mật khẩu hoặc trường hồ sơ cũ; username mới xem trong hồ sơ/thẻ admin. Email optional nhưng unique nếu có. Down bị chặn khi users còn dữ liệu: rollback phải có phương án dữ liệu riêng. Gói ZIP hosting trước lượt này không chứa nâng cấp mới. Xem docs/USER_IDENTITY.md.
