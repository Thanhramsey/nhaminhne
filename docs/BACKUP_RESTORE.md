# Sao lưu và diễn tập khôi phục M8 local

Đã diễn tập thật với 100.000 giao dịch giả và tệp riêng tư, schema nguồn/đích mới, đối chiếu 63 bảng, checksum file, đăng nhập API bản khôi phục và chặn tài khoản khác. Không khôi phục vào nhaminh_local hoặc schema đã tồn tại. Chưa xác nhận hosting hay thiết bị thật; không xem đây là backup của dữ liệu production.

## Tạo bản sao

PHP zip/libzip phải hỗ trợ AES-256, MySQL CLI mysqldump/mysql cùng PATH với PHP. Dùng mật khẩu ngẫu nhiên ít nhất 20 ký tự (khuyến nghị 32+ từ trình quản lý mật khẩu), lưu riêng trong nơi giữ bí mật. Không đưa mật khẩu vào Git, tham số CLI hoặc log. PowerShell có thể nhập không hiện ký tự:

```powershell
$backupSecret = Read-Host "Mật khẩu backup" -AsSecureString
$env:NHAMINH_BACKUP_PASSWORD = [Net.NetworkCredential]::new('', $backupSecret).Password
php artisan down
php artisan ops:backup --directory="D:/PRIVATE/nhaminh-backups"
php artisan up
Remove-Item Env:NHAMINH_BACKUP_PASSWORD
```

Nếu backup lỗi vẫn phải chủ động chạy artisan up sau kiểm tra. Không tự bật maintenance khi đang có người nhập dữ liệu. Maintenance phải kết hợp dừng mọi writer/cron/queue; cờ maintenance một mình không dừng job đang chạy hoặc tiến trình ngoài ứng dụng. Backup từ chối khi không maintenance, ngoại lệ --demo chỉ schema nhaminh_m8_* trong môi trường local. Rehearsal không thay trạng thái maintenance của ứng dụng thật.

Dùng mysqldump single-transaction, không trigger/routine/event; từ chối schema có các đối tượng đó để tránh thiếu dữ liệu. Archive gồm database.sql, manifest.json và file dưới disk local private. Mỗi entry mã hóa AES-256 bằng ZipArchive/libzip, không tự thiết kế thuật toán. Tên entry ZIP vẫn có thể nhìn thấy, nội dung cần mật khẩu. Thư mục đích không dưới public, tên archive ngẫu nhiên không ghi đè. Giới hạn 512 MiB dữ liệu gốc/5000 tệp, kiểm SHA-256 từng tệp và số dòng bảng. Bản ZIP có thể chiếm ít chỗ hơn dung lượng gốc. Không tự xóa bản cũ.

.env và APP_KEY không nằm trong archive; cần cất APP_KEY và cấu hình cần thiết riêng, cùng mật khẩu backup nhưng không đặt chung trên hosting. APP_KEY mất thì các dữ liệu đã mã hóa của Laravel không phục hồi được chỉ bằng SQL. Manifest chứa fingerprint của khóa, không chứa khóa hoặc credentials. Không backup logs, cache, node_modules, vendor; dependencies khôi phục từ lockfile. Windows Explorer có thể không giải được AES ZIP; dùng công cụ PHP đã kiểm thử, không hạ về ZipCrypto.

## Khôi phục an toàn

Chỉ CLI local trên MySQL loopback. Đặt đúng APP_KEY trong môi trường CLI tương ứng backup (không đổi .env đang phục vụ người dùng); công cụ kiểm fingerprint. Nhập mật khẩu như trên rồi chạy trong backend:

```powershell
php artisan ops:restore-sandbox "D:/PRIVATE/nhaminh-backups/<archive>.zip" --target=nhaminh_restore_<12_hex_moi> --directory="D:/PRIVATE/restore-<ten_moi>"
```

Cả schema và thư mục phải chưa tồn tại. Công cụ không DROP schema, không chép vào storage hiện tại và không tự đổi DB_DATABASE. Sau kiểm archive/mật khẩu/entry đường dẫn/checksum, tạo schema mới cùng tài khoản MySQL tạm chỉ có quyền trên schema đó để nhập SQL; tài khoản tạm được xóa trong finally. Cần tài khoản vận hành có CREATE DATABASE/CREATE USER/GRANT trên máy local. Không dùng tài khoản này cho web production.

Đối chiếu số dòng tất cả bảng, SHA-256 tệp, APP_KEY, đăng nhập, quyền khác tenant và file riêng trước khi cân nhắc chuyển ứng dụng. Tệp khôi phục ở <directory>/private; SQL/config tạm được xóa sau thành công. Nếu lỗi, schema/thư mục thử có thể còn để kiểm tra; giữ kín và chỉ dọn đúng đích do lần chạy tạo, không chạy xóa hàng loạt theo prefix. File SQL tạm có nội dung chưa mã hóa, cần quyền thư mục riêng và xử lý thủ công sau lỗi. Không đảm bảo xóa vật lý khỏi SSD.

## Lặp lại diễn tập

```powershell
php tools/m8-rehearsal.php
```

Chỉ tạo mới nhaminh_m8_<hex> và nhaminh_restore_<hex>, không reset DB hiện tại. Tạo dữ liệu giả 100.000 dòng ở hai sổ, đo báo cáo 5 lượt, sao lưu mã hóa, từ chối mật khẩu sai/schema đã có, khôi phục và kiểm API qua helper loopback rồi dừng helper. Kết quả ở .local/m8/<hex>/report.json và archive/private fixtures ngoài Git. Mặc định khóa/password của bản diễn tập chỉ ở RAM, không dùng lại archive sau khi script kết thúc; chạy lại để tái tạo. Hai schema giả được giữ để kiểm tra, chỉ dọn chúng sau khi xác nhận đúng tên trong report. Không chạy script này trên hosting.

## Giữ bản sao và rollback

Khi có vận hành thật, người vận hành lên lịch sao lưu trước migration và hằng ngày, chuyển bản mã hóa ra nơi độc lập; chính sách đề xuất 7 bản ngày + 4 bản tuần. Chưa bật lịch tự động hoặc retention xóa. Theo dõi quota và thử khôi phục định kỳ. RAID không thay backup. Backup APP_KEY/config và private files cùng mốc dữ liệu, không lưu key trong ZIP hoặc public.

Rollback: giữ nguyên code/build trước đó và DB nguồn. Dừng ghi, kiểm tương thích migration; dùng schema restore mới đã xác minh và cấu hình riêng khi cần, không migrate:rollback/drop/fresh trực tiếp DB có dữ liệu chỉ để thử. Chỉ chuyển DB/file/build sau UAT và quyền triển khai. InfinityFree/AZDIGI không có CLI/quyền user MySQL phù hợp thì dùng phpMyAdmin/File Manager với tài khoản chỉ có quyền trên schema mới; quy trình hosting chưa diễn tập và không được đánh dấu hoàn tất M8.

Nguồn phương pháp: [PHP ZipArchive AES](https://www.php.net/manual/en/ziparchive.setencryptionname.php), [MySQL mysqldump 8.4](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html).

MySQL import chạy non-interactive với binary-mode và local-infile tắt; không cấp FILE/toàn server cho tài khoản tạm. Không dùng archive từ nguồn không tin cậy hoặc đổi sang mysql root để vượt lỗi quyền.

## Kiểm chứng module mới · 16/12/2026
Diễn tập hiện nạp thêm fixture giả từ tools/rehearsal-fixtures.php: CCCD mã hóa, avatar JPEG hình học, consent hồ sơ, bé chia sẻ một hộ/nhật ký và trả góp có kỳ đã tích chưa rõ ngày. Sau restore kiểm qua API bằng hai cookie jar độc lập: mask/không plaintext, checksum avatar và từ chối người không có consent, người cùng hộ chỉ đọc bé/thu hồi chia sẻ, khoản góp chéo tài khoản bị chặn, undated không vào actual, ghi nhiều kỳ và gửi lại UUID bị chặn.

Máy chủ PHP loopback có storage riêng trong helper-storage và router gán LARAVEL_STORAGE_PATH trước bootstrap; không dùng storage của app đang chạy. Chỉ sao chép hai tệp fixture đã biết từ restored/private vào cây helper mới; bản tệp restore gốc vẫn giữ nguyên. Source/target schema đều mới, không reset hoặc khôi phục vào DB app. Test guard từ chối nạp fixture vào connection không có tên schema diễn tập. Tạo thư mục chỉ khi chưa tồn tại; thất bại ghi report.json rút gọn không chứa message SQL/credentials. Không tự dọn schema/artifact.
