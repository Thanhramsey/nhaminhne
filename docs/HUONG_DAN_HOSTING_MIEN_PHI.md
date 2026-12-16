# Đưa Nhà Mình Nè lên hosting miễn phí

**Bản hướng dẫn dùng thử, chỉ đưa dữ liệu giả lên mạng. Chưa triển khai hoặc nghiệm thu hosting thực tế.** Làm trên bản sao, giữ nguyên dự án và DB gia đình đang dùng ở Laragon.

## 1. Chọn hosting trước

Gợi ý xem **[HelioHost → Johnny miễn phí](https://heliohost.org/signup/)**. Có thể hết lượt đăng ký, cần chờ; không chọn Tommy/Morty hoặc lựa chọn thu phí. Nhà cung cấp có [hướng dẫn Laravel Toolkit](https://wiki.helionet.org/Laravel). Không cài một Laravel khác qua Softaculous.

Trước khi upload, kiểm tra trong panel:

- PHP đáp ứng composer.lock (dự án yêu cầu PHP8.3+), có pdo_mysql, mbstring, openssl, fileinfo, GD/JPEG, zip, DOM/XML/XMLReader, cURL và các extension Composer yêu cầu.
- Có DB riêng, HTTPS và cấu hình **Document root trỏ đúng thư mục public**; Laravel đọc/ghi được storage và bootstrap/cache ngoài public.
- HelioHost dùng MariaDB: phải thử import toàn schema và kiểm FK/CHECK, ngày/tiền/session trên DB thử trước. App vẫn cấu hình driver mysql; đây chưa phải xác nhận tương thích MySQL8.4/MariaDB. Nếu không đạt, dừng và chọn host phù hợp, không tự sửa/xóa constraint để import.
- Đủ dung lượng/file cho vendor và OCR; không có file bị xóa sau upload. Theo dõi giới hạn tài nguyên của tài khoản miễn phí.

**InfinityFree chưa phù hợp để upload nguyên bản hiện tại:** tài liệu nhà cung cấp nêu giới hạn JS1MB, trong khi file OCR .wasm.js của app gần4MB; file quá giới hạn bị tự xóa. Ngoài ra, lưu source ngoài htdocs bị hạn chế. Không đưa .env/vendor/storage vào public để lách cho chạy. Xem [giới hạn file](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308) và [giới hạn htdocs](https://forum.infinityfree.com/t/placing-env-files-ouside-the-htdocs-folder/91524). Muốn dùng InfinityFree cần một phương án tương thích riêng đã kiểm chứng, không chỉ upload rồi sửa đường dẫn.

## 2. Chuẩn bị bản sao trên máy

Mở terminal Laragon có PHP, Composer, Node và Git. Dùng thư mục mới chưa tồn tại:

```powershell
git clone --no-local D:\AI\laragon\www\nhaminh D:\AI\build\nhaminh-hosting-demo
Set-Location D:\AI\build\nhaminh-hosting-demo\backend
Copy-Item .env.example .env
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
php artisan key:generate
```

Đây là khóa mới cho bản demo trống, **không chạy key:generate trong dự án/DB đang có dữ liệu**. Giữ khóa demo riêng, không đăng lên Git hoặc gửi vào chat.

Trong HeidiSQL/phpMyAdmin local, tạo **schema trống mới**, ví dụ nhaminh_hosting_demo; nếu tên đã có, dùng tên khác. Sửa .env của **bản sao** để DB_DATABASE trỏ schema mới, DB_HOST/DB_USERNAME/DB_PASSWORD là tài khoản local có quyền đúng schema. Chưa chạy migrate nếu chưa kiểm đúng đích.

Giữ APP_ENV=local ở bản sao trong bước tạo demo, rồi:

```powershell
php artisan migrate --seed
```

Seed tạo tài khoản giả và mật khẩu ngẫu nhiên, chỉ chạy khi DB trống. Cất thông tin đăng nhập riêng; không chụp màn hình chứa mật khẩu. Không dùng seed/reset trên DB hiện có.

Build giao diện:

```powershell
Set-Location ..\frontend
npm.cmd ci
npm.cmd run lint
npm.cmd run typecheck
npm.cmd run build
Copy-Item -Path .\dist\* -Destination ..\backend\public -Recurse
```

Giữ backend/public/index.php và .htaccess gốc; dist bổ sung index.html, assets, manifest, icon, sw.js và ocr. Không chỉ upload dist vì app còn cần Laravel API.

## 3. Tạo DB và upload

Trong hosting panel:

1. Tạo domain/subdomain thử và bật SSL/HTTPS.
2. Tạo database **mới trống** và user DB riêng; ghi lại host, tên DB, user, mật khẩu từ panel. Không dùng mặc định localhost/root khi panel cung cấp giá trị khác.
3. Xuất **đúng DB demo mới** ở bước2 bằng HeidiSQL/phpMyAdmin: cấu trúc + dữ liệu, gồm bảng migrations. Không xuất DB gia đình đang dùng. Import vào DB hosting mới qua phpMyAdmin; lỗi collation/FK/CHECK thì dừng, giữ nguyên ràng buộc để xử lý tương thích. Không import lên DB đã có dữ liệu.
4. Upload **nội dung backend của bản sao** vào thư mục ứng dụng, ví dụ nhaminh_app. Bao gồm vendor, source, public, storage rỗng, bootstrap và artisan. Loại .env local, .git, .local, tests, node_modules, SQL/backup và storage/logs/cache/session local.
5. Qua Laravel Toolkit nhận diện ứng dụng đã upload hoặc nhờ hỗ trợ cấu hình domain trỏ **nhaminh_app/public**. Không bấm tạo app mới đè thư mục. Tắt mọi auto-deploy/auto-migrate/seed nếu panel đề xuất. Không giữ root .htaccess chặn toàn bộ dự án ở document root public; dùng đúng file backend/public/.htaccess.
6. Kiểm storage/framework/{cache,sessions,views}, storage/logs, storage/app/private và bootstrap/cache tồn tại, được PHP ghi; không chmod777 hoặc tạo storage:link cho file riêng.

Cấu trúc mong đợi:

```text
nhaminh_app/
  .env                 ← riêng tư
  app/ bootstrap/ config/ database/ routes/ vendor/ storage/
  artisan
  public/              ← domain chỉ phục vụ từ đây
    index.php  .htaccess  index.html
    assets/  ocr/  sw.js  manifest.webmanifest  icon-*.png
```

## 4. Tạo .env riêng trên hosting

Dùng .env.example làm mẫu. Điền thông tin panel và **APP_KEY của DB demo** từ bước2; không copy các giá trị DB local:

```dotenv
APP_NAME="Nhà Mình Nè"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ten-web-cua-ban.example
APP_LOCALE=vi
APP_KEY=DIEN_KHOA_DEMO_RIENG
DB_CONNECTION=mysql
DB_HOST=DIEN_HOST_DB_TU_PANEL
DB_PORT=3306
DB_DATABASE=DIEN_TEN_DB
DB_USERNAME=DIEN_USER_DB
DB_PASSWORD="DIEN_MAT_KHAU_DB"
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=ten-web-cua-ban.example
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=array
LOG_CHANNEL=daily
PUSH_ENABLED=false
AUTOMATION_ENABLED=false
```

Các giá trị DIEN_… và tên miền .example là chỗ thay thế, không dùng nguyên mẫu. SANCTUM_STATEFUL_DOMAINS chỉ có host, không https:// hay dấu /. Mở web qua HTTPS nhất quán. APP_ENV=production chỉ tắt debug trên host thử, không có nghĩa đã nghiệm thu production.

Nếu có Artisan trong Toolkit, chạy **config:clear**, **route:clear**, **view:clear** và **migrate:status** trong đúng thư mục ứng dụng. Import đầy đủ DB demo rồi thì không seed lại. Không có CLI thì không upload config/route cache từ máy local và không tạo route/file PHP công khai để chạy Artisan.

## 5. Mở web và thử nhanh

- Mở HTTPS → đăng nhập bằng tài khoản demo bước2. Chọn hộ/đại gia đình, tạo một sự kiện giả và tải lại.
- Mở /api/v1/health trong trình duyệt: phải trả JSON status=ok, không HTML lỗi/challenge.
- Thử bằng tài khoản giả khác: không đọc được dữ liệu riêng của tài khoản đầu. Thử cả viewer.
- Chọn ảnh hóa đơn giả để thử OCR, kiểm file trong ocr không mất sau upload.
- Khi trình duyệt đủ điều kiện, bấm Cài ứng dụng và xác nhận; iPhone dùng hướng dẫn Safari. Chưa có Cron/Push thì nhắc việc được cập nhật khi mở ứng dụng, không hứa báo khi đã đóng app.
- Kiểm /.env, /vendor/autoload.php và /storage: phải bị chặn/không tìm thấy, tuyệt đối không trả nội dung riêng. Xóa mọi file chẩn đoán như phpinfo sau dùng.

Nếu lỗi: **500** kiểm PHP/extension/APP_KEY/quyền ghi; **419** kiểm HTTPS/cookie/host rồi đăng nhập lại; **503 API** kiểm DB và schema; **trắng trang/thiếu OCR** kiểm upload đủ dist, JS/WASM không bị chặn và API không bị rewrite thành HTML. Không bật APP_DEBUG công khai hoặc tắt CSRF/CORS để chữa lỗi.

## 6. Cập nhật lần sau

Giữ nguyên .env/APP_KEY và DB hosting. Sao lưu DB+private file về nơi riêng trước khi cập nhật, tạm dừng người ghi. Build/upload bản mới, chạy migration có kiểm soát trên schema đúng đích qua CLI/Toolkit. Nếu không có công cụ migration, chuẩn bị phương án nâng cấp riêng; **không import lại DB demo đè dữ liệu đang dùng**. PWA chỉ cập nhật sau khi người dùng lưu nội dung và xác nhận.

Bản hướng dẫn này không chuyển dữ liệu local thật, mua dịch vụ, bật Cron/Push hoặc tự triển khai. Hướng dẫn kỹ thuật đầy đủ: [DEPLOYMENT](../DEPLOYMENT.md).
