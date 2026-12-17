# Nhà Mình Nè!

Hướng dẫn nhanh: [Đưa lên hosting miễn phí](docs/HUONG_DAN_HOSTING_MIEN_PHI.md) · [Sử dụng phần mềm](docs/HUONG_DAN_SU_DUNG.md).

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
Đăng nhập bằng tên tài khoản giả demo_a, demo_b hoặc demo_c. Email giả a@example.test/b@example.test/c@example.test chỉ để liên hệ. Đổi không gian bằng nút trên thanh đầu trang. Mở “Tạo không gian mới” để tạo hộ hoặc đại gia đình. Chọn hộ mình quản lý để tạo mã mời. Người đã có tài khoản đăng nhập trước rồi mở Cá nhân → Nhận lời mời. Khách mới chọn “Tôi có mã mời” ở trang đăng nhập. Chỉ dùng địa chỉ giả, không có email thật.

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

## M4 · Thu chi tùy chọn
Khi nâng cấp từ M3, sao lưu trước, giữ nguyên .env và APP_KEY. Chạy `composer install` và `php artisan migrate` trong backend. Tắt dev server trước khi chạy `npm.cmd ci` trong frontend, sau đó build và mở lại như trên. Kiểm tra PHP CLI có trong PATH khi chạy Playwright. Bài thử M4 dùng bản build ở 4173 với API PHP loopback và SQLite tạm cho mỗi trình duyệt.

1. Chọn Cá nhân hoặc Hộ gia đình. Vào **Thu chi** ở thanh bên hoặc **Sổ thu chi** từ Trang chủ hay Tiện ích. Chủ sổ bấm **Bật thu chi**. Sổ hộ dùng chung cho mọi thành viên hộ, kể cả người chỉ xem. Không hiện số tiền ở trang chủ hay trong Đại gia đình.
2. Thêm ví tiền mặt hoặc tài khoản với số dư ban đầu cố định. Thêm danh mục nếu cần. Chọn **Ghi nhanh**, nhập VND liền chữ số, chọn Chi, Thu hoặc Chuyển ví. Mặc định là hôm nay theo giờ Việt Nam. Chuyển cần hai ví khác nhau. Đây là ghi sổ thủ công, không gửi tiền.
3. Chọn lặp hằng tháng cho khoản thu hoặc chi. Mở sổ với quyền ghi để tạo bù kỳ đã đến. Ngày 31 rơi vào tháng ngắn sẽ chuyển sang ngày cuối tháng rồi quay lại ngày 31 khi có. Sửa hoặc xóa một giao dịch chỉ tác động lần đó. Chọn **Dừng lặp** để dừng kỳ sau.
4. Chọn khoảng ngày và bấm **Áp dụng**. Số dư ví tính toàn bộ lịch sử. Ngân sách áp dụng cho cả tháng của ngày kết thúc. Chủ sổ xuất CSV UTF-8 hoặc XLSX cho toàn bộ kỳ đang áp dụng. Giữ tệp tải về ở nơi riêng tư.
5. **Tắt thu chi** giữ dữ liệu và dừng các lịch lặp. Bật lại không tự khởi động các lịch cũ. Không đồng bộ giao dịch khi ngoại tuyến. [Quyền và giới hạn](docs/SECURITY.md) · [API](docs/API.md).

## M5 · Lên kèo và chia tiền
Từ M4, sao lưu rồi chạy `php artisan migrate` ở backend, giữ nguyên .env và dữ liệu. Không thêm thư viện. Build lại frontend bằng `npm.cmd run build`. Chọn **Đại gia đình**, mở **Lên kèo & chia tiền** ở Trang chủ hoặc Tiện ích. Trên máy tính có mục **Lên kèo** ở thanh bên.

1. **Lên kèo** → **Tạo kèo**. Đề xuất ngày, giờ Việt Nam và địa điểm. Mỗi người có quyền ghi được đổi một phiếu đến khi người tạo hoặc chủ đại gia đình chốt. Chọn tình trạng tham dự và đánh dấu việc cần chuẩn bị. Bấm **Làm mới** để tải thay đổi từ người khác.
2. **Chia tiền** → **Tạo nhóm chi**, hoặc **Tạo nhóm chi cho kèo**. Chọn mình và ít nhất một thành viên khác có quyền ghi. Nếu muốn đại diện hộ, trước khi tạo nhóm, chủ hộ mở **Đại diện hộ khi chia tiền** trong tab Chia tiền và chủ động chia sẻ tên hộ. Chọn một phần cho mỗi tài khoản. Danh sách nhóm cố định sau khi tạo.
3. **Thêm khoản chi**, chọn người đã trả và những người hưởng. Chia đều, theo phần trăm, số tiền hoặc trọng số. Nếu ghi sai, mở **Xem phần chia** để hủy rồi ghi lại. Lịch sử vẫn được giữ.
4. Sau khi thực sự thanh toán bên ngoài, người trả chọn **Tôi đã trả** theo đề xuất. Người nhận kiểm tra rồi chọn **Đã nhận đủ** hoặc **Chưa nhận**. Người trả có thể rút yêu cầu còn chờ. Chỉ khoản được xác nhận đã nhận mới thay đổi số dư. Không thực hiện chuyển tiền, không tự động đối soát hay đọc ví riêng.
5. Phần thử M5 dùng **hai tài khoản giả trên cùng một SQLite tạm** và máy chủ PHP chạy riêng. Chạy bộ E2E sau khi build, với PHP CLI trên PATH. Xem [API](docs/API.md) và [nghiệm thu](docs/UAT.md).

## M6 · Sổ gia đình và bộ tính
Sao lưu rồi chạy composer install, php artisan migrate trong backend, build lại frontend. Từ Trang chủ hoặc Tiện ích mở Sổ gia đình. Phạm vi Đại gia đình hiển thị Gia phả. Cá nhân hiển thị Khoản định kỳ. Thêm hồ sơ, chọn các ngày đã biết và có thể bật lời nhắc vào lịch. Không nhập dữ liệu thật, ngày sinh/mất và ghi chú hiển thị cho mọi thành viên của không gian đó.
- Gia phả dùng nút tên và liên kết hai đầu để duyệt từng người, hỗ trợ cha/mẹ → con và vợ/chồng. Ngày giỗ nhập ngày dương đối chiếu rồi chọn nhắc lặp âm nếu cần.
- Tài sản lưu mua, bảo hành, bảo dưỡng, cửa hàng, serial và tối đa 5 hóa đơn PDF/ảnh riêng tư.
- Xe lưu odo, mốc bảo dưỡng theo km, hạn bảo hiểm/đăng kiểm và nhật ký. Đánh dấu đổ đầy để tính giữa hai mốc đầy. Các lần đổ thiếu ở giữa được cộng. Chỉ hiện kết quả khi số km tăng và đủ hai mốc.
- Hóa đơn lưu kỳ dự kiến và lịch sử đã thanh toán. Không ghi vào ví M4. Kỳ hạn và lịch nhắc do người dùng lựa chọn, không tự thu tiền.
- Bộ tính từ Tiện ích có lãi đơn, lãi nhập gốc theo tháng, vay gốc cố định, trả đều và chia chi phí chuyến đi. Kết quả là ước tính theo giả định hiển thị, không lưu đầu vào.

Hoàn thiện M6 bổ sung sơ đồ gia phả theo thế hệ có phóng to, thu nhỏ, chọn người và cuộn. Hồ sơ có tối đa 8 hạn nhắc bổ sung. Với hóa đơn có ngày đến hạn và chu kỳ, mỗi lần ghi đã trả tự chuyển một kỳ. Người dùng phải kiểm tra kỳ đang trả trước khi ghi. Có xóa hồ sơ và sửa chi phí/xóa nhật ký sau xác nhận. Số km hiện tại vẫn là chỉ số đồng hồ của xe khi xóa lịch sử.

## M7a · Căn bếp nhà mình
M7 bắt đầu bằng Hôm nay ăn gì, thực đơn và đi chợ. Các phần Tủ lạnh, Giá lần trước, Đồ cất đâu và Sổ tay chưa triển khai.
Chạy php artisan migrate trong backend sau khi sao lưu, build lại frontend. Chọn Hộ gia đình rồi Trang chủ hoặc Tiện ích → 🍲 Căn bếp nhà mình.
- Bấm Bổ sung món gợi ý hoặc Thêm món, ghi nguyên liệu, lượng, đơn vị, thời gian, khẩu phần và cách làm riêng. Món gợi ý chỉ có danh sách nguyên liệu minh họa, chưa có hướng dẫn nấu.
- Lọc tên/ nguyên liệu không dấu và thời gian. Chọn món giúp tôi lấy ngẫu nhiên trong kết quả lọc. Xem nguyên liệu và đưa vào thực đơn.
- Thực đơn tuần có 7 ngày × 3 bữa, mỗi ô một món chính. Chọn ngày trong tuần rồi Xem tuần. Thành viên sửa bữa của mình, chủ hộ sửa mọi bữa.
- Đi chợ → Tạo từ thực đơn tuần. Lượng nguyên liệu dùng đúng khẩu phần gốc, không tự nhân theo số người hoặc đổi đơn vị. Thêm riêng gia vị và món kèm. Có đánh dấu đã mua, mục tự thêm và xóa. Khi thực đơn đổi cần tạo lại danh sách.
Chỉ dùng dữ liệu giả khi thử. Không nhập thông tin sức khỏe hay dị ứng vào ghi chú dùng chung.

Sau khi ghi thanh toán, hạn nhắc hóa đơn cập nhật cho đúng kỳ kế tiếp, kể cả tháng ngắn. Thanh toán kỳ sau tiếp tục dựa vào ngày gốc của hồ sơ.

## M7b · Tủ lạnh và phần cần mua
Sao lưu, chạy php artisan migrate, build lại frontend. Chọn Hộ → Căn bếp nhà mình → Tủ lạnh.
- Thêm từng lô nguyên liệu, lượng, đơn vị và nơi cất (mát/đông/kệ). Nếu có hạn trên bao bì, bật ngày và chọn nhắc trước 3 ngày vào lịch hộ.
- Tủ hiển thị sắp đến hạn, đã qua hạn, chưa ghi hạn và đã dùng hết theo ngày Việt Nam. Ghi lượng đã dùng theo chính đơn vị của lô, không tự trừ khi xếp món. Các thành viên có quyền ghi cùng quản lý tồn trong hộ.
- Tìm món với nguyên liệu này mở Kho món kèm bộ lọc. Tại Đi chợ, chọn Trừ lượng còn trong tủ trước khi tạo danh sách. Hệ thống xét theo ngày bữa, loại lô hết hạn trước ngày đó và ưu tiên lô gần hạn. Đây là dự tính mua thêm, kho chỉ giảm khi chủ động ghi đã dùng.
- Không tự quy đổi đơn vị hoặc nhận diện tên gần giống. Gạo và gạo cùng đơn vị được gộp, tên có dấu và không dấu không tự coi là cùng một hàng trong tính tồn. Lô không ghi hạn vẫn được tính theo lựa chọn trừ tồn.
Nhắc nền phụ thuộc cờ M3 hiện đang tắt. Inbox lịch hộ vẫn cập nhật khi mở ứng dụng. Chỉ dùng dữ liệu giả trong giai đoạn thử.

## M7c · Giá lần trước và ảnh hóa đơn
Nâng cấp chạy composer install và php artisan migrate sau khi sao lưu. Trong frontend chạy npm ci, npm run prepare:ocr, build và mở lại Vite. Giữ toàn bộ dist/ocr khi dùng bản build.
Chọn Hộ → Căn bếp → Giá lần trước để xem giá theo mặt hàng, đơn vị và cửa hàng. Giá g/ml quy về 100g/100ml; lần trước có thể là cửa hàng khác, hiển thị tên để đối chiếu. Tỷ lệ chênh lệch làm tròn 2 chữ số.
Tại Tủ lạnh có nút Chụp hóa đơn để nhập tủ. OCR trên thiết bị, cần kiểm tra rồi xác nhận trước khi lưu. Có thể thêm dòng thủ công nếu không nhận dạng được. [Hướng dẫn, nguồn và giới hạn OCR](docs/RECEIPTS.md).
Chỉ thử ảnh hóa đơn giả. Không dịch vụ trả phí hoặc AI bên ngoài, không chuyển dữ liệu tự động vào sổ thu chi.

## M7d · Đồ này cất đâu
Sao lưu rồi chạy php artisan migrate, build frontend. Chọn Hộ → Trang chủ hoặc Tiện ích → 🔎 Đồ này cất đâu.
Thêm một đồ hoặc bộ đồ, ghi phòng/khu vực → tủ/kệ → ngăn/hộp. Tìm theo tên hoặc vị trí, lọc phòng và trạng thái. Cho mượn ghi tên người, ngày mượn và ngày hẹn nếu có. Ghi nhận đã trả giữ lịch sử. Muốn đổi nơi cất sau khi nhận lại, chọn Sửa chỗ cất.
Chỉ chủ hộ hoặc người tạo được sửa, cho mượn, nhận lại và xóa đồ. Xóa đồ xóa cả lịch sử, cần xác nhận. Đồ đang cho mượn phải nhận lại trước khi xóa. Chỉ dùng dữ liệu giả, không có gửi tin nhắn hay thông báo tự động cho người mượn.

## M7e · Sổ tay gia đình
Chọn không gian hộ → Trang chủ hoặc Tiện ích → 📒 Sổ tay gia đình. Thêm liên hệ thợ sửa chữa, gara, cửa hàng và dịch vụ; tìm theo tên, đơn vị, số điện thoại, địa chỉ hoặc ghi chú, lọc nhóm và chia sẻ. Liên hệ mặc định riêng trong sổ hộ, chủ động chọn Cả hộ và xác nhận để chia sẻ. Chỉ tác giả đổi chia sẻ; chủ hộ không xem được liên hệ riêng của người khác. Có nút gọi, soạn email và mở website do người dùng bấm; không tự gửi hoặc đồng bộ danh bạ. Chưa thử thiết bị thật hay hosting.

## M7f · Checklist du lịch / về quê
Chọn hộ → Trang chủ hoặc Tiện ích → 🧳 Checklist chuyến đi. Tạo tên, ngày khởi hành, điểm đến và việc chuẩn bị; có mẫu Du lịch, Về quê, Tự soạn. Mẫu là gợi ý có thể sửa. Chủ động xác nhận khi áp dụng mẫu vì sẽ thay việc đang soạn. Cả hộ xem; owner/member cùng đánh dấu đã chuẩn bị, người tạo và owner sửa/xóa chuyến đi. Viewer chỉ đọc. Tiến độ tính theo số việc được đánh dấu. Không liên kết chi phí hoặc tự tạo sự kiện, không tự gửi nhắc. Nếu có người sửa trước, Làm mới rồi mở lại để tránh ghi đè. Chưa thử thiết bị thật hoặc hosting.

## M7g · Tiện ích rộng và đếm ngược
Trang Tiện ích nay là lưới thẻ tận dụng chiều ngang; phần đổi ngày âm dương riêng ở dưới, hai cột trên desktop. Chọn hộ → Tiện ích → ⏳ Đếm ngược ngày. Tạo cột mốc một lần theo ngày dương, chọn nhóm Kỷ niệm/Chuyến đi/Mục tiêu/Ngày khác. Mọi thành viên hộ xem, owner/member tạo, tác giả hoặc owner sửa/xóa. Lọc sắp tới/hôm nay, đã qua hoặc tất cả. Số ngày theo giờ Việt Nam phía server; bấm Làm mới khi qua ngày. Không tự tạo sự kiện, nhắc hoặc lặp năm, chưa có phạm vi cá nhân/đại gia đình cho countdown. Chưa thử điện thoại thật/hosting.

## M7h · Quỹ tiết kiệm
Cá nhân hoặc Hộ → Tiện ích → 🐷 Quỹ tiết kiệm. Chủ sổ chủ động bật thu chi trước khi dùng; sổ tắt ẩn và chặn ghi quỹ. Tạo mục tiêu VND và ngày tùy chọn, ghi góp/rút thủ công, xem tiến độ và lịch sử. Quỹ cá nhân chỉ bạn xem; quỹ hộ chia sẻ toàn hộ kể cả viewer. Member góp vào quỹ, owner hoặc người tạo quỹ rút/sửa; viewer chỉ đọc. Ghi quỹ không thay số dư ví và không thực hiện giao dịch tiền thật. Không rút quá số dư. Khoản ghi giữ nguyên, điều chỉnh bằng khoản ngược chiều có ghi chú; chỉ xóa quỹ chưa có khoản ghi. Nếu mất kết nối hoặc 409, làm mới và xem lịch sử trước khi ghi lại. Chưa thử thiết bị thật hoặc hosting.

Giới hạn bản quỹ hiện tại: 100 quỹ/sổ, 1000 khoản ghi/quỹ; chưa có xuất/import hoặc đóng/xóa quỹ đã phát sinh. File xuất thu chi M4 không chứa khoản quỹ. Không tính lãi hoặc đưa khuyến nghị đầu tư.

## Bố cục Bộ tính và Sổ gia đình
Bộ tính tận dụng chiều ngang với hai cột nhập/kết quả trên desktop, một cột trên mobile. Sổ gia đình dùng danh sách đầy chiều ngang khi chưa chọn; thêm/sửa hồ sơ, ghi nhật ký xe hoặc thanh toán mở bằng dialog rộng cuộn được. Bấm Ghi nhật ký xe hoặc Ghi nhận thanh toán ở chi tiết để mở biểu mẫu. Hủy thêm mới giữ hồ sơ trước đó. Thay đổi chỉ frontend, không cần migration hoặc sửa dữ liệu hiện có.

## M7i · Sổ nợ riêng
Cá nhân → Tiện ích → 📓 Sổ nợ riêng. Chủ động bật thu chi cá nhân trước. Ghi Tôi cho vay/Tôi đi vay, tiền gốc, ngày bắt đầu, ngày hẹn trả tùy chọn và ghi chú; dùng tên giả khi thử. Ghi trả từng phần, xem còn lại và lịch sử. Hủy khoản trả ghi nhầm có xác nhận, giữ dấu Đã hủy và tính lại còn nợ. Chỉ bạn xem, không chia sẻ hộ/đại gia đình, không chuyển tiền hoặc nhắc đòi nợ, không đổi ví.
Sau khi có lịch sử không đổi gốc/chiều vay/ngày bắt đầu hoặc xóa hồ sơ; vẫn sửa tên, hạn và ghi chú. Tối đa 100 khoản nợ và 1000 khoản trả/nợ, chưa export/import, tính lãi hoặc quy trình đóng/xóa lịch sử. Sau lỗi mạng làm mới và kiểm tra lịch sử trước ghi lại. Chưa thử thiết bị thật/hosting.

## M7j · Bé nhà mình
Cá nhân → Tiện ích → 🧸 Bé nhà mình. Tạo tên gọi, ngày sinh và ghi chú, thêm cột mốc, chiều cao/cân nặng, lịch học hoặc lịch tiêm do phụ huynh tự nhập. Số đo dùng dấu chấm, cm tối đa 1 số lẻ/kg tối đa 3 số lẻ. Chỉ bạn xem; chủ hộ/họ hàng không tự được xem. Lịch dự kiến chỉ cho học/tiêm; không chẩn đoán hay tự đề xuất lịch tiêm. Thêm/sửa trong dialog 960px; xóa bé cần gõ lại tên và xóa cả nhật ký. Giới hạn 20 bé/tài khoản, 2000 nhật ký/bé; chưa chia sẻ phụ huynh thứ hai, biểu đồ hoặc xuất sổ bé.

## Hoàn thiện Quỹ và Sổ nợ
Thay thế giới hạn chưa export/đóng/xóa lịch sử ở mô tả M7h/M7i: chủ sổ nay có Xuất JSON từng hồ sơ với toàn bộ lịch sử, Đóng/Mở lại và Xóa toàn bộ lịch sử. Quỹ đóng không rút tiền, nợ phải trả đủ mới đóng. Hồ sơ đóng giữ để xem và khóa ghi; mở lại để sửa. Xóa cần đã đóng, tên chính xác và mật khẩu hiện tại, không có thùng rác, nên xuất trước. JSON là định dạng dữ liệu, chưa có import/CSV/XLSX cho hai module này; không gộp vào export M4, không tính lãi. Hộ chỉ chủ sổ quản lý xuất/đóng/purge, tác giả member vẫn quản lý thao tác thông thường theo quyền cũ.

## M8a · Hardening và vận hành local
Tiện ích → 🛡️ Kiểm tra ứng dụng để xem kết nối/cache và khả năng PWA trên thiết bị hiện tại. Backend migrate 000022/000023, giữ dữ liệu/env/APP_KEY; frontend npm ci rồi build theo quy trình ở trên. CLI php artisan ops:check trả bool và exit 1 khi còn điều kiện chưa đạt; local HTTP/root DB/cookie không Secure là các điểm chưa đạt production, không phải đã nghiệm thu hosting.
Đọc docs/BACKUP_RESTORE.md trước ops:backup hoặc ops:restore-sandbox. Diễn tập lặp lại bằng php tools/m8-rehearsal.php chỉ tạo schema mới giả lập, không reset DB app. Xem docs/M8_LOCAL_REPORT.md cho số đo 100.000 giao dịch và việc còn thiếu. M8 tổng thể chưa hoàn thành; không bật gửi thật hoặc production. npm lock có override build glob/minimatch đã audit/test, cần Node tương thích theo README và không dùng npm audit fix --force tự hạ PWA plugin.

## Menu theo nhóm
Desktop có nhóm Hằng ngày, Tài chính, Gia đình & nhà cửa, Kế hoạch & gặp gỡ, Công cụ và Quản lý. Mục hiển thị theo không gian; có nút mở/thu nhóm và thu gọn toàn sidebar. Menu mở thẳng Bảo hành, Xe cộ, Khoản định kỳ/Gia phả, đồng bộ với lựa chọn phân hệ. Thanh dưới điện thoại giữ nguyên 5 đích. Chỉ chỉnh frontend, không migration hoặc đổi quyền/backend.

## Quản lý trả góp
Cá nhân/Hộ → Tài chính → Trả góp, hoặc Tiện ích → 💳 Quản lý trả góp. Bật Thu chi trước, thêm món và lịch tháng, tích từng kỳ đã đóng, chọn ngày thực đóng; mở Lịch các kỳ để ghi tháng cũ hoặc bỏ tích ghi nhầm. Theo dõi đã đóng/còn lại, kỳ quá hạn, tổng nghĩa vụ tháng và thực đóng theo ngày. VND nguyên, phần lẻ điều chỉnh kỳ cuối; không cộng tháng ngoài hợp đồng. Form rộng, ngày/select Vuetify. Không tự đổi ví hoặc nhập dữ liệu sheet thật. Hướng dẫn/quyền/giới hạn tại [docs/INSTALLMENTS.md](docs/INSTALLMENTS.md); migration 000024. Chưa hỗ trợ đóng một phần kỳ hay import sheet.

## Nội dung lịch và tử vi chi tiết
Lịch → Xem ngày có thông tin tháng âm, lễ sắp tới, ý nghĩa tiết khí và nạp âm ngày. Chi tiết lịch tháng có mục mở rộng kiến thức. Xem tử vi có Can Chi/nạp âm năm sinh và năm xem, tuổi mụ, tam hợp/lục hợp/lục xung và các mốc chu kỳ. Năm nhập không lưu; không có dự đoán vận hạn hoặc lá số đầy đủ. Các câu hỏi nhìn lại năm được ghi nhãn riêng. Nguồn/phương pháp/giới hạn ở docs/ALMANAC.md.

## Hồ sơ tài khoản và gia phả
Menu góc phải → Thông tin tài khoản: ngày sinh tùy chọn, giới tính, biệt danh, avatar riêng và CCCD mã hóa/che số. Chủ động chọn từng trường chia sẻ theo đại gia đình, CCCD luôn riêng. Chủ family vào Gia phả → chọn người → Liên kết tài khoản. Cây có ảnh/initials, các thế hệ/cặp đôi và đường nối, tìm/zoom/Vừa khung. Dữ liệu user cũ giữ nguyên; không tự điền ngày sinh/CCCD hoặc đồng ý chia sẻ. Yêu cầu PHP GD/fileinfo và migration000026; hướng dẫn tại [docs/ACCOUNT_PROFILES.md](docs/ACCOUNT_PROFILES.md).


## Trả góp nhiều kỳ
Không có migration mới. Build frontend, mở Trả góp → Chọn nhiều kỳ → chọn các ô hoặc Chọn tất cả kỳ tháng này → Xác nhận các kỳ đã chọn. Chọn ngày thực đóng một lần trong dialog. Trong Lịch các kỳ có thể chọn các kỳ khác tháng. Các kỳ khác ngày đóng cần ghi thành nhóm riêng; không tự đối soát hoặc đổi ví thu chi. Xem docs/INSTALLMENTS.md.

Tử vi 2026 có liên kết bài tham khảo theo từng con giáp tại nguồn; chưa phát hành toàn bộ nội dung luận giải trong ứng dụng vì chưa có quyền sử dụng. Xem docs/ALMANAC.md.

## Bố mẹ cùng xem Bé nhà mình
Migration 000027 rồi build frontend. Người tạo mở Sửa hồ sơ bé → Ai được xem hồ sơ bé? → chọn hộ. Thành viên chọn Hộ gia đình → Bé nhà mình để xem; chỉ người tạo sửa/xóa. Hồ sơ cũ mặc định vẫn riêng; chọn Chỉ mình tôi để thu hồi. Xem docs/CHILDREN.md.

## Loại xe và biển số riêng
Giữ DB/env, chạy migration 000029 và build frontend. Hộ → Xe cộ → Thêm/Sửa: chọn loại xe và nhập biển số nếu có. Các hồ sơ cũ giữ nguyên, không tự phân tích tên. Xem docs/VEHICLES.md. Bé nhà mình có lựa chọn Chỉ xem/Cùng cập nhật cho từng thành viên trong Sửa hồ sơ; chỉ người tạo quản lý quyền.

## Tạo tài khoản cho người thân
Chọn đại gia đình → **Thành viên & tài khoản** → **Thêm tài khoản**. Chủ đại gia đình có quyền admin và có thể cấp thêm admin cho member. Tạo tài khoản rồi chọn hộ đã được chủ hộ cho phép, hoặc tạo hộ mới cùng tài khoản đầu tiên. Tài khoản mới phải đổi mật khẩu ban đầu khi đăng nhập; luồng tạo mới không ghi đè tài khoản cũ; dùng mã mời hoặc chức năng quản lý riêng. Hướng dẫn và giới hạn ở [Quản trị tài khoản](docs/FAMILY_ACCOUNTS.md). Cập nhật bằng migration 000030, giữ DB cũ, không seed.

## Lời mời cài ứng dụng
Bản build PWA có thẻ **Cài ứng dụng** khi trình duyệt phát beforeinstallprompt. Bấm sẽ mở xác nhận cài của trình duyệt, không cài âm thầm. iPhone/iPad hiện **Hướng dẫn cài** bằng Safari → Chia sẻ → Thêm vào Màn hình chính. **Để sau** hoãn 7 ngày trên trình duyệt; mở ở chế độ app không hiện lời mời. Chỉ chạy ở bản build trong secure context (HTTPS hoặc localhost), không hiện trên Vite dev. Trình duyệt quyết định điều kiện/thời điểm có thể cài; web không bảo đảm hiện nút ngay lần đầu. Thẻ tạm ẩn khi offline/lỗi máy chủ/có cập nhật để ưu tiên trạng thái hệ thống. Không xin quyền Notification và không gửi Push. Cơ chế theo [MDN](https://developer.mozilla.org/en-US/docs/Web/API/BeforeInstallPromptEvent).

## Username và liên hệ (000031)
Sau sao lưu được quản lý riêng, chạy php artisan migrate trong backend và build frontend; không seed/reset DB hiện có. Tên đăng nhập mới cho tài khoản cũ hiện trong hồ sơ/menu/thẻ admin, mật khẩu giữ nguyên. PWA cũ phải Cập nhật, login API chỉ nhận username. Email nullable, liên hệ tự nguyện; CCCD ngừng thu thập, cột encrypted cũ vẫn giữ. Xem docs/USER_IDENTITY.md. Seed môi trường trống in demo_a/demo_b/demo_c và password một lần, sandbox parser đã đồng bộ.
