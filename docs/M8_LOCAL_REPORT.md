# M8a · Kết quả local ngày 15/12/2026

M8 tổng thể chưa nghiệm thu. Phạm vi local gồm bảo vệ HTTP, cấu hình, backup/restore, đo dữ liệu lớn, PWA đổi phiên bản và UI kiểm tra thiết bị. Không production, Cron/Push thật hoặc dữ liệu cá nhân thật.

## Dữ liệu và đo báo cáo

PHP 8.3.30, MySQL 8.4.3, Node 24.14.0, Apache 2.4.66 Windows Laragon. Script tools/m8-rehearsal.php tạo 100.000 giao dịch giả nhiều năm: A 90.000, B 10.000, tổng báo cáo/20 dòng mỗi trang phải đúng và không lộ sổ B.

Trước tối ưu: median 5 lượt 1640,73 ms. Sau phân trang ID trước khi join, gộp tổng thu/chi và thêm hai covering index: lần đo sau median 575,97 ms; lần xác nhận tiếp theo median 552,89 ms, các lượt [548,42; 551,16; 552,89; 582,42; 606,37] ms. Đây là phép đo CLI local với dữ liệu giả và cache máy, không phải SLA hosting hoặc tải đồng thời. Export dùng truy vấn cũ theo batch, vẫn kiểm quyền; test phân trang/chuyển ví/tổng tiền giữ đúng.

Lần cuối backup 1286,90 ms, restore 6440,10 ms, archive 814.588 bytes, peak PHP 44.040.192 bytes. Khôi phục 63 bảng, checksum private file đúng, APP_KEY khớp, mật khẩu sai và schema đã tồn tại bị từ chối. Đăng nhập API trên bản restore thành công; A đọc sổ B trả 404. Tên schema và chi tiết từng lần chạy ở .local/m8/*/report.json; artifacts/khóa không commit.

## Biện pháp bảo vệ

- Middleware API no-store, nosniff, DENY frame, Referrer/Permissions Policy và CSP tối thiểu frame/base/object; HSTS chỉ HTTPS production. Đây chưa phải CSP strict script/style.
- CORS mặc định cùng origin, không cho origin tùy ý. Tắt URL phục vụ trực tiếp disk private.
- QueryException trả lỗi gọn, log SQLSTATE thay vì SQL/bindings. Bảo vệ quyền nghiệp vụ vẫn do Book/membership/profile.
- Apache public chỉ cho nội dung public, chặn dotfile/archive nhạy cảm/storage, headers cho static. HTTP local health qua Apache 200; .env/.local và storage mẫu 403. Không thay vhost toàn hệ thống.
- CLI ops:check chỉ bool, không in keys/password. Local còn root DB, HTTP/cookie không Secure và môi trường local; các mục này phải đổi và thử ở staging, không che trạng thái chưa sẵn sàng.
- Sao lưu ZIP AES-256 chuẩn libzip, checksum, từ chối symlink/traversal/quá hạn mức; restore local vào schema/thư mục mới, tài khoản nhập SQL chỉ được quyền schema thử.

## Dependency

Composer audit không advisory/abandoned; composer.json validate đạt. Composer CLI 2.9.4 trong Laragon được registry báo cần nâng cấp bảo mật, binary dùng chung chưa thay; cần nâng cấp công cụ trước build phát hành. npm audit ban đầu có 4 moderate ở chuỗi Workbox glob/minimatch. Override riêng workbox-build → glob 14.0.6 và glob → minimatch 11.0.13, không hạ framework/PWA plugin; npm audit full và runtime đều 0 sau cập nhật. Test glob dưới đường dẫn có ngoặc, build và PWA/offline/cập nhật phải đạt trước chốt. Theo dõi upstream để bỏ override khi dependency chính hỗ trợ.

Nguồn advisory: [glob](https://github.com/advisories/GHSA-c6wh-w8c3-cv3g), [minimatch](https://github.com/advisories/GHSA-c859-jr93-m5j4). Phiên bản/audit là kết quả tại thời điểm kiểm tra, không bảo đảm không có lỗ hổng mới.

## Điều kiện M8 còn thiếu

UAT gia đình trên Android/iPhone thật; HTTPS/cookie/quyền tệp/rate limit trên hosting; cron, Push khi đóng app và quyền thiết bị; lịch backup độc lập và retention; thử restore đúng môi trường staging; diễn tập rollback và giám sát quota. Chưa có xác nhận của gia đình hoặc hosting, không đánh dấu M8/production hoàn thành.

Bộ kiểm tra cuối đạt Pint, PHPUnit 69/69 (1160 assertions), ESLint, vue-tsc, Vitest 16/16 và Playwright 42/42 (4 worker, Chrome 360/1366px). Build PWA 56 mục, JS chính 497,53 kB; audit npm full/runtime 0. PWA cập nhật được thử với server loopback hai phiên bản byte thực: Để sau/hủy xác nhận giữ form, đồng ý mới reload. Một lỗi helper test gửi header trước khi đọc tệp thiếu đã được sửa, không phải lỗi ứng dụng. Apache syntax OK, API 200 với headers không lặp và không CORS wildcard, .env/.local/storage trả 403. Chưa có kiểm thử thiết bị/hosting thật.

## Xác nhận lại sau các module mới · 16/12/2026
Đã chạy diễn tập thật lại với 100.000 giao dịch giả, schema nguồn/đích mới và 68 bảng sau migration 000027. Report cuối trong .local/m8/<id>/report.json, không dùng DB/tệp gia đình. Cả sáu nhóm module_checks đều true: encrypted_profile, avatar_file_and_privacy, profile_consent, child_sharing_and_revoke, installment_undated_history, installment_batch_and_retry. APP_KEY fingerprint khớp, checksum đúng, mật khẩu sai/schema đã tồn tại bị chặn, API login và IDOR đạt; helper storage đã cách ly khỏi app.

Lượt cuối backup 1961,94ms, restore 9709,03ms, archive 817.229 bytes, peak PHP 44.040.192 bytes. Báo cáo median 1532,66ms (5 lượt: 898,03;1497,44;1532,66;1535,50;1579,77ms). Lượt này chạy đồng thời với bộ E2E, không so trực tiếp với benchmark ít tải ở báo cáo trước và không kết luận SLA/hiệu năng hosting. Mục tiêu lượt này là tính toàn vẹn/phân quyền sau restore.

Lỗi đầu khi mở rộng helper: đăng nhập lại cookie jar đã có phiên bị API từ chối 409 đúng quy tắc; đã dùng phiên A hiện có và jar B mới. Fixture/khóa/artifact chỉ giả lập ngoài Git. Không thay cấu hình APP_KEY/DB đang phục vụ app. Composer audit không advisory/abandoned; npm audit full không lỗ hổng tại thời điểm chạy. M8 tổng thể vẫn chờ thiết bị/hosting/UAT thật; không production, không Cron/Push thật.

## Sau quyền editor và metadata xe · 16/12/2026
Diễn tập nguồn/restore mới với 100.000 giao dịch giả, 69 bảng sau 000028/000029, 8 module_checks đều true (thêm child_editor_after_restore và vehicle_metadata_and_scope). Editor trên bản restore ghi nhật ký được, không quản lý hồ sơ; metadata xe khôi phục đúng và member khác không sửa được. Backup1855,07ms, restore10066,09ms, archive817.568 bytes; chạy đồng thời E2E nên không so benchmark khác điều kiện. Không chạm DB/storage/APP_KEY thật hoặc tự xóa schema thử; artifacts ở .local. M8 tổng thể còn mở.
