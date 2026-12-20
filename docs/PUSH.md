# Nhắc Push khi đóng PWA

## Nhắc sinh nhật và đội yêu thích
- Tùy chọn riêng, mặc định tắt. Batch CLI hiện có kiểm tra 5 phút/lần khi Push sẵn sàng. Sinh nhật từ 08 giờ Việt Nam, đúng ngày và thêm một mốc nếu chọn. Đọc lại membership và ngày sinh được phép trước gửi. 29/02 nhắc vào 28/02 ở năm thường. Bóng đá chỉ gửi khi còn trong khoảng nhắc và trước giờ bắt đầu, TTL giới hạn đến giờ đá. Lỗi nguồn có thể làm lỡ trận.
- Không tạo event hay lịch sử inbox. Chạm thông báo vào màn Thông báo có mục sinh nhật và lối mở lịch đội yêu thích. Cache chống trùng từng thiết bị và lần nhắc trong 24 giờ. Xóa cache có thể gây nhắc lại. Các sự kiện nhập tay độc lập. Không chạy worker thủ công trên dữ liệu thật để thử.

## Hiện nội dung theo lựa chọn người dùng · 19/12/2026
Người dùng đã chọn luôn hiện tiêu đề sự kiện/nhật ký, tên bé và ngày nhắc. Push hiện gửi title/body sau khi resolve recipient từ fingerprint subscription và kiểm lại quyền dữ liệu. Lịch/giấy tờ/mùng1-rằm: tiêu đề + ngày sự kiện/ngày giờ nhắc Việt Nam. Nhật ký: tên bé + tiêu đề + ngày nhật ký. Không ghi chú/số đo/media, không lưu/log payload. Test notification vẫn giữ câu thử chung.

SW đọc title/body có giới hạn độ dài, giữ logo/tag/chạm mở Thông báo và fallback cho payload cũ. Cần cập nhật PWA/SW một lần; thông báo đã nhận không tự đổi. Hệ điều hành có thể ẩn/rút gọn preview theo cài đặt riêng. Quy ước này thay các đoạn payload chung/ẩn nội dung bên dưới, theo yêu cầu mới. Không chạy worker/gửi thử hoặc nghiệm thu thiết bị trong lần sửa.

18/12/2026: đã thêm Push mùng1/rằm theo tài khoản, default trước3ngày08:00, cấu hình ở Xem ngày. Không còn chỉ nhắc local; cần mở app mới để đồng bộ ban đầu và bật Push thiết bị. Tự tạo lịch personal bằng dữ liệu âm lịch sẵn có, unique/chống trùng qua pipeline cũ. Xem [LUNAR_PUSH.md](LUNAR_PUSH.md). Chưa chạy worker/gửi thử/UAT thiết bị.

18/12/2026: thêm Push nhật ký bé mới, qua cùng CLI Batch/VAPID/opt-in nhưng notice/delivery riêng, không giả thành sự kiện lịch. Kiểm share/membership hiện tại trước gửi, payload chung không tên/nội dung, không tự phát khi sửa/media; xem [CHILD_NOTIFICATIONS.md](CHILD_NOTIFICATIONS.md). Chưa gửi thử/nghiệm thu điện thoại trong lần thay đổi. Bước rà mùng1/rằm ban đầu chỉ local; phần Push đã được bổ sung sau đó theo LUNAR_PUSH.md.

## Cập nhật000040 · giờ riêng và nhắc lại

Sự kiện có `reminder_time` HH:mm (mặc định08:00) và `reminder_repeat_days` 0/1/3/7 (mặc định0). Giờ Việt Nam, scheduler xử lý5phút nên có thể trễ. Không còn mốc08:00 chung bắt buộc; inbox/dispatch kiểm giờ từng sự kiện. Nhắc lặp dừng khi hoàn thành, tối đa7ngày sau sự kiện và trước mốc nhắc kỳ kế; đọc không phải hoàn thành. Xem [HOME_FEATURES.md](HOME_FEATURES.md) cho ranh giới, reset và quyền. Các trường cũ/client cũ giữ mặc định; payload thông báo vẫn chung, không chứa nội dung sự kiện.

Ứng dụng gửi từ máy chủ qua Web Push tới thiết bị đã tự đăng ký/cấp quyền. Không cần giữ PWA mở; máy chủ phải đang hoạt động, có mạng và lịch chạy CLI. Payload chỉ có loại thông báo và tag hash; không có tiêu đề sự kiện, tên người, số tiền, nội dung bé hay tenant. Người xem đọc nội dung sau đăng nhập qua API có kiểm quyền.

## Cấu hình local

Windows Laragon: cần đặt `OPENSSL_CONF` trước khi khởi động PHP (README mục M3). Đặt trong cùng cửa sổ chạy `push:setup`, backend PHP và scheduler; không đổi APP_KEY hoặc thay VAPID khi đã có thiết bị. Script launcher thử dùng `extras/ssl/openssl.cnf` cạnh PHP. Nếu Windows chặn chạy `.ps1`, không đổi execution policy; khởi động PHP/API/schedule:work bằng lệnh native có môi trường OpenSSL như README. Chỉ `putenv` sau khi PHP khởi động không đủ trên môi trường local hiện tại. `PUSH_OPENSSL_CONF` lưu đường dẫn cấu hình local để phục vụ chẩn đoán, không bảo đảm thay cho biến môi trường lúc khởi động.

1. Chuẩn bị địa chỉ HTTPS mà điện thoại thực sự mở được, cùng origin API và PWA. HTTP bằng IP Wi-Fi không đủ. iPhone/iPad cần PWA ở Màn hình chính, mở từ biểu tượng để cấp quyền (iOS16.4+).
2. Tại backend, dùng PHP Laragon và chạy `php artisan push:setup --subject=https://TEN-MIEN-APP --enable`. Thay URL bằng địa chỉ app thực; có thể dùng mailto liên hệ vận hành hợp lệ. Lệnh chỉ chạy APP_ENV local, sinh khóa VAPID nếu chưa có và giữ khóa đang có, lưu `.env` riêng, không in secret. Không chạy lại bằng cách tạo khóa khác khi đã có thiết bị; đổi domain origin cần đăng ký thiết bị lại. Không commit .env/khóa.
3. `php artisan push:status` chỉ in bool cấu hình/heartbeat và giờ gửi. `configured/enabled=true` chưa chứng minh scheduler chạy.
4. Chạy `powershell -NoProfile -File .\tools\start-reminders.ps1` tại backend hoặc `php artisan schedule:work`. Script chỉ local, cửa sổ ẩn, trả PID; không tự tạo Scheduled Task, không tự khởi động sau reboot. Giữ máy tính bật/có mạng. Dừng đúng PID đã ghi bằng Stop-Process; không dừng hàng loạt php.exe.
5. Mở PWA → chuông Thông báo → Trên thiết bị này → Bật thông báo. Sau cấp quyền, chọn Gửi thông báo thử. Nút này chỉ gửi tới fingerprint thuộc chính tài khoản đang đăng nhập, rate limit3/phút; không gửi cả hộ/nhóm.
6. Tạo sự kiện có `lead_days`: ví dụ sự kiện ngày mai và nhắc trước1ngày thì đến hạn hôm nay. Chọn giờ riêng, mặc định08:00 giờ Việt Nam, chu kỳ xử lý5phút; hệ điều hành/mạng có thể trì hoãn. Mục nhắc đã đọc không gửi lại, nhưng bật nhắc lặp có thể tạo mục mới ngày sau khi chưa hoàn thành; không còn membership thì không gửi. Các nhắc cục bộ mùng1/rằm chưa là event server nên không thuộc Push này.

Scheduler xử lý10user/25event mỗi user và tối đa5delivery mỗi lượt; hệ thống lớn cần đo tải riêng. Chống trùng theo cặp inbox/thiết bị, retry lỗi mạng/429/5xx tối đa3lượt; 404/410 thu hồi thiết bị. Không tự retry request ghi từ trình duyệt. Đăng xuất xóa đăng ký Push của thiết bị khỏi tài khoản; thiết bị khác không bị thao tác gửi thử/disable ảnh hưởng.

## Shared hosting

Chỉ bật khi có PHP CLI đúng phiên bản/extensions, HTTPS, outbound HTTPS tới push provider và Cron thực sự chạy. Cấu hình VAPID giữ riêng trong env host; không dùng khóa trong Git. Tạo Cron theo đường dẫn PHP/backend thật:

```cron
* * * * * cd /DUONG-DAN/backend && /DUONG-DAN/php artisan schedule:run --no-interaction > /dev/null 2>&1
```

Laravel chỉ chạy reminders:run mỗi5phút khi AUTOMATION_ENABLED=true. Không tạo endpoint web chạy scheduler/đọc khóa. Host không có Cron/CLI/outbound phù hợp thì chưa thể nhận Push tự động từ app khi đóng; inbox vẫn hiện khi mở app. Chưa xác nhận InfinityFree/shared hosting thực tế. Không tự triển khai production.

## Trạng thái và giới hạn

API `/push-subscriptions` trả public key, fingerprints của chính tài khoản và status cấu hình/heartbeat. UI phân biệt HTTP không an toàn, trình duyệt/PWA chưa hỗ trợ, quyền bị chặn, Service Worker chưa hoạt động, server tắt và scheduler không có lượt thành công15phút. Heartbeat là lần batch kết thúc thành công, không phải bằng chứng điện thoại đã nhận Push.

`POST /push-subscriptions/test` kiểm auth/CSRF/first-password, fingerprint ownership và throttle. HTTP202 nghĩa dịch vụ chấp nhận gửi, không bảo đảm đã hiện trên điện thoại. SW nhận payload lỗi vẫn hiện nội dung chung, click ưu tiên focus app đang mở và chuyển inbox qua message, nếu chưa mở thì `/?inbox=1`. Không cache API. Khôi phục đăng ký xử lý key đã đổi và chỉ dọn subscription vừa tạo nếu API đăng ký thất bại; không chiếm đăng ký tài khoản khác.

Chưa chạy suite test theo yêu cầu người dùng. Khi người dùng kiểm tra: hai tài khoản giả/chéo fingerprint, logout/revoke trước retry, ngắt mạng/503/429/410, sự kiện lead0/1/3 và08:00, PWA đóng/lockscreen/click trên Android/iOS. Không dùng nhật ký/tài chính thật làm dữ liệu thử.

Nguồn: [WebKit – Web Push cho Home Screen web apps](https://webkit.org/blog/13878/web-push-for-web-apps-on-ios-and-ipados/), [MDN – Push event/secure context](https://developer.mozilla.org/en-US/docs/Web/API/ServiceWorkerGlobalScope/push_event).

Khi dùng tunnel/custom router local: kiểm tra API qua đúng origin điện thoại, không chỉ CLI hoặc port8000. Tiến trình PHP có thể giữ flags môi trường cũ; khởi động đúng router với PUSH_ENABLED/AUTOMATION_ENABLED và OPENSSL_CONF trước process. Router dùng NHAMINH_SHARE_HOST phải giữ allowlist và cập nhật host khi tunnel đổi. Quick Tunnel đổi origin cần đăng nhập/cấp quyền Push và cài PWA lại theo origin mới; không chuyển được quyền/subscription từ origin cũ.

Nếu gửi thử báo lỗi trên Laragon: kiểm tra curl.cainfo trong php.ini đang được tiến trình API/scheduler dùng. Di chuyển thư mục Laragon có thể để lại đường dẫn CA cũ. CA phải là tệp PEM đọc được và hợp lệ; sửa đường dẫn rồi khởi động lại đúng PHP API và scheduler. Không tắt xác minh TLS. Kết nối HTTPS tới provider thành công chỉ xác nhận tầng TLS; chưa chứng minh thông báo đến điện thoại.
