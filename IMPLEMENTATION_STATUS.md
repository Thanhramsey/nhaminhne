# Tiến độ Nhà Mình Nè!

## 26/12/2026 · Tùy chỉnh đọc truyện chữ
- Chuyển cài đặt sang bảng nổi có thể cuộn; thêm nền trắng, cỡ chữ đến 40px, độ đậm, căn trái/đều, lề và khoảng cách đoạn. Giữ tùy chọn cũ, tốc độ cuộn và tiến độ; cố giữ vị trí nội dung khi đổi bố cục. PDF là ảnh trang nên chỉ hiện tùy chọn phù hợp và lưu mức phóng trên thiết bị. Nút mặc định không xóa tiến độ.
- Tham khảo Google Play Books và Kobo; không dùng dịch vụ ngoài hoặc đổi dữ liệu sách/API. Typecheck và build Vite/PWA đạt; không chạy test/lint. Chưa nghiệm thu điều khiển, vị trí đọc, PDF hoặc giao diện trên thiết bị thật.
- Đã cập nhật web/PWA qua tunnel, giữ asset cũ; HTML và service worker công khai tham chiếu bundle mới, các bundle trình đọc và entry trả HTTP 200. PWA đã cài có thể cần nhận bản cập nhật.

## 26/12/2026 · Nhập Đội Quân Nhí Nhố
- Nhập 39 MOBI thành 39 mục/6.653 trang WebP, đặt nhãn tập 1–39 theo tên tệp; không bỏ ảnh lỗi. Dữ liệu đầu ra 1.364.714.544 byte (~1,27 GiB). Các tệp gốc vẫn còn, không sửa DB hay tiến độ đọc.
- Đã đối chiếu manifest, số trang, tất cả đường dẫn ảnh và ảnh đầu/cuối, rồi công bố nguyên bộ từ vùng tạm; danh mục chính nhận đủ 39 mục. Endpoint không đăng nhập trả 401. Không chạy test/lint; chưa kiểm tra đọc trên web/PWA hoặc thiết bị thật.

## 26/12/2026 · Thêm hai sách EPUB
- Nhập Tâm Lý Học Về Tiền (4 phần, 63 lượt ảnh) và Sử ký Tư Mã Thiên (10 phần, 1 lượt ảnh) vào thư viện truyện chữ private. Tên hiển thị sách sử ký được lấy theo tên tệp vì metadata gốc sai; tác giả metadata không rõ. Giữ nguyên hai EPUB nguồn và không sửa DB.
- Danh mục có 55 sách; đã đối chiếu metadata, số phần và các ảnh được tham chiếu. Endpoint danh mục qua tunnel trả 401 khi chưa đăng nhập. Không chạy test/lint; chưa kiểm tra trải nghiệm đọc trên thiết bị thật.

## 26/12/2026 · Làm mới tủ truyện mobile
- Truyện chữ và bộ truyện tranh dùng thẻ hai cột trên mobile; tập truyện tranh ba cột, dưới 360px hai cột. Bìa tranh giữ nguyên tỷ lệ; sách chữ không có bìa dùng biểu tượng. Giữ tìm kiếm, tiến độ, phân trang và luồng đọc; bộ lọc tập thu gọn trên mobile và báo khi có lựa chọn đang áp dụng.
- Frontend typecheck và build Vite/PWA đạt; không chạy test/lint theo yêu cầu hiện hành, không sửa dữ liệu sách hoặc DB. Chưa nghiệm thu hiển thị và thao tác trên mobile, desktop hoặc PWA thực tế.
- Đã cập nhật bản web/PWA qua tunnel, giữ asset cũ; HTML và service worker công khai tham chiếu bundle mới, các bundle truyện và entry trả HTTP 200. PWA đã cài có thể cần nhận bản cập nhật.

## 26/12/2026 · Tám lối tắt Trang chủ
- Truy cập nhanh mặc định tối đa 8 mục và cho chọn/sắp xếp 4–8 mục theo user/phạm vi trên thiết bị. Giữ thứ tự lựa chọn cũ; khi đã chọn đủ 6 mục, thêm tối đa 2 mục được phép một lần, còn lựa chọn ít hơn giữ nguyên. Thiết lập phiên bản mới lưu riêng, giữ bản cũ.
- Lưới 4 cột, dưới 360px còn 3 cột; không đổi quyền hoặc API. Typecheck và build Vite/PWA đạt, 156 mục precache. Không chạy test/lint theo yêu cầu hiện hành; chưa kiểm tra tương tác hoặc giao diện trên thiết bị thật.
- Đã cập nhật bản build qua tunnel đang có và giữ asset cũ; HTML công khai trỏ bundle mới, service worker chứa chunk lối tắt mới và chunk trả HTTP200. PWA đã cài có thể cần nhận bản cập nhật.

## 26/12/2026 · Nhập Itto và Doraemon bóng chày
- Itto - Sóng gió cầu trường: 27 MOBI/4.996 ảnh, 940.342.581 byte WebP, hiển thị tập 1–26 và phụ lục tệp 27; nhãn tập 24 dựa trên tên tệp vì trang đầu không có số. Doraemon bóng chày: 21 MOBI/3.888 ảnh, 716.495.602 byte WebP; nguồn thiếu tệp 6–7 và tệp 8 bắt đầu từ trang in số 8, đã ghi rõ trong nhãn.
- Đã xem trang đầu từng tệp, đối chiếu số ảnh/manifest và kiểm danh mục `Library` cùng đường dẫn trang đầu/cuối. Nhập trong vùng riêng rồi đưa vào thư viện; giữ 48 tệp gốc, dọn liên kết/mẫu tạm, không ghi DB/migration hoặc sửa tiến độ, không thay bộ khác.
- Không chạy test/lint theo yêu cầu hiện hành; chưa kiểm tra thao tác web/PWA hoặc thiết bị thật. Thư viện truyện không nằm trong `ops:backup`.

## 26/12/2026 · Nhập Jindodinho
- Theo yêu cầu người dùng, giữ cách đọc ảnh tối ưu theo trình đọc truyện tranh hiện có. Đã nhập 68 PDF tập 1–68 thành 68 tập/9.531 trang WebP trong bộ Jindodinho - Đường dẫn đến khung thành (Bộ 3); đầu ra 2.005.912.847 byte (~1,87 GiB). Nguồn 68 PDF (3.702.101.713 byte) vẫn nguyên, ảnh JPG tạm đã dọn.
- Đối chiếu từng manifest và toàn bộ tên ảnh với số trang PDF; kiểm danh mục qua `Library` có đủ 68 tập đúng thứ tự và đường dẫn trang đầu/cuối. Nhập trong vùng riêng rồi chuyển cả bộ vào thư viện; không ghi DB/migration hoặc sửa tiến độ, không thay bộ khác.
- Không chạy test/lint theo yêu cầu hiện hành; chưa kiểm tra hiển thị hoặc thao tác đọc trên web/PWA và thiết bị thật. Thư viện truyện không nằm trong `ops:backup`.

## 26/12/2026 · Cuộn liên tục PDF và khung đọc
- PDF trong Truyện chữ chuyển sang cuộn dọc liên tục, chỉ tải metadata và ảnh quanh vị trí xem; giới hạn ba request metadata đồng thời và tối đa 90 request/phút trong một phiên mở, có trạng thái lỗi/thử lại theo trang. Giữ chọn trang, phóng 100–300%, tự cuộn, ẩn thanh công cụ và tiến độ theo trang/vị trí trên thiết bị; EPUB vẫn đọc theo từng phần.
- Khung đọc toàn màn hình trên mobile, desktop rộng tối đa 1440px và gần toàn chiều cao; văn bản EPUB vẫn giới hạn chiều rộng. Không đổi API, dữ liệu sách hoặc DB.
- `npm.cmd run typecheck` và Vite build/PWA đạt; build 156 mục precache. Không chạy test/lint theo yêu cầu hiện hành; chưa kiểm tra hành vi cuộn, khôi phục tiến độ, chọn trang, phóng to hoặc giao diện trên mobile/desktop thực tế.
- Đã cập nhật bản build qua tunnel đang có, giữ asset cũ; HTML công khai trỏ bundle mới, service worker chứa chunk trình đọc mới và bundle trả HTTP200. PWA đã cài có thể cần nhận bản cập nhật; chưa nghiệm thu thao tác cập nhật hoặc trình đọc trên thiết bị.

## 26/12/2026 · Link ngoài cho tệp giấy tờ
- Theo lựa chọn người dùng: chỉ người quản lý tạo/thu hồi link riêng từng tệp, hết hạn 24 giờ, người có link không cần đăng nhập; tối đa 10 link chưa hết hạn/tệp. Tạo link một lần, cho sao chép/chia sẻ và thu hồi; trang mở tệp hoạt động ngoài phiên đăng nhập. Tệp vẫn private/no-store, token chỉ hiện khi tạo và server lưu hash.
- Migration000056 bổ sung bảng link và FK tới tệp/membership; kiểm lại quyền người tạo, account epoch và hạn khi mở, chặn HTTP. HTTPS sau reverse proxy cần Laravel nhận diện đúng proxy đáng tin cậy; chưa xác nhận cấu hình tunnel hiện tại.
- PHP syntax và route:list, frontend typecheck, build Vite/PWA đạt. Theo xác nhận và cho phép của người dùng, đã áp dụng migration000055 và000056 lên DB hiện hành (lần lượt batch54/55); người dùng xác nhận đã có sao lưu, chưa tự kiểm tra khôi phục.
- Đã công bố bản build qua tunnel đang có, giữ asset cũ; HTML công khai tham chiếu bundle mới, service worker chứa chunk trang chia sẻ và asset chính trả HTTP200. PWA đang cài có thể cần nhận bản cập nhật.
- Đã bổ sung ca kiểm thử giả cho hết hạn, thu hồi và quyền, nhưng **chưa chạy test/lint** theo yêu cầu hiện hành. Chưa kiểm tra tạo/mở/thu hồi link, HTTPS qua proxy, Zalo/Facebook, web/PWA hoặc thiết bị thật; không tải hay gửi giấy tờ thật. Router tunnel thiết lập HTTPS theo header proxy, cần xác minh ranh giới tin cậy của cấu hình vận hành trước khi dùng giấy tờ nhạy cảm.

## 26/12/2026 · Chỉnh form giấy tờ
- Sắp xếp lại form theo thông tin, tệp, hạn/nhắc và chia sẻ; mobile một cột, desktop hai cột khi phù hợp. Nêu rõ phạm vi xem và việc thay đổi lịch nhắc. Thay điều khiển hạn chưa được import bằng VSwitch import trực tiếp; giữ logic lưu, quyền và dữ liệu hiện có.
- Frontend typecheck và build Vite/PWA trong thư mục phiên riêng đạt; không chạy test/lint, không tải tệp hay thay đổi dữ liệu/DB. Chưa kiểm tra giao diện thực tế trên mobile/desktop và chưa cập nhật bản đang phục vụ; migration000055 vẫn cần được chủ dự án cho phép trước khi áp dụng.

## 26/12/2026 · Hai sách có hình trong Truyện chữ
- Nhập Ma quỷ dân gian ký tập 2 từ EPUB: 38 phần, 153 ảnh riêng và 485 vị trí ảnh; đọc văn bản dàn lại cùng ảnh minh họa, không hứa giữ bố cục gốc. Đắc Nhân Tâm PDF được render 322 trang WebP rộng 1500px (~56,9 MiB) để giữ cả các trang ít hoặc không có chữ; đọc từng trang trong Truyện chữ và phóng đến 300%.
- Ảnh nằm trong disk novels private, API ảnh auth/no-store, không public hoặc cache PWA. `novels:import` nay giữ ảnh EPUB nhập mới và catalog phân biệt EPUB/PDF; PDF này được xử lý riêng, chưa hỗ trợ nhập PDF chung. Giữ nguyên nguồn và sách cũ, không sửa DB. Catalog hiện 53 sách; đã kiểm đủ 322 ảnh PDF và mọi tham chiếu ảnh EPUB, endpoint ảnh chưa đăng nhập trả401.
- PHP syntax, frontend typecheck và build PWA đạt; không chạy test/lint theo yêu cầu hiện hành. Đã cập nhật build qua tunnel hiện có: HTML trỏ bundle mới, service worker chứa chunk trình đọc và chunk trả200. Chưa nghiệm thu hiển thị hoặc cập nhật PWA trên thiết bị thật.

## 26/12/2026 · Gỡ danh mục truyện chữ cũ
- Tủ Truyện chữ chỉ hiển thị EPUB nhập vào thư viện gia đình; bỏ các bộ lọc và nhãn nguồn cũ. Giữ nguyên tệp truyện, dữ liệu và tiến độ đã lưu; không ảnh hưởng tab Truyện tranh. Có thông báo tải lỗi và trạng thái thư viện rỗng.
- Typecheck và build PWA đạt; không chạy test/lint theo yêu cầu hiện hành. Đã cập nhật bản build qua tunnel hiện có tại nhaminhne.click: asset chính, chunk trình đọc và service worker công khai khớp build, health API trả200. HTML công khai có nội dung khác byte nhưng tham chiếu đúng asset mới. Giữ các asset hash cũ cho phiên đang mở; không migration, không thay dữ liệu. Chưa kiểm tra cập nhật PWA trên thiết bị thật hoặc triển khai hosting riêng.

## 26/12/2026 · Tệp giấy tờ hộ và chia sẻ đọc với đại gia đình
- Bổ sung tệp PDF/JPG/PNG private (tối đa5 tệp,10MiB/tệp), upload/gỡ trong form, xem/tải qua endpoint xác thực; không lưu hoặc trả tên tệp gốc/đường dẫn. Household share mặc định tắt, chọn tối đa một family group đã liên kết; nhóm chỉ đọc, kiểm tra lại membership và phê duyệt liên kết hiện tại. Gỡ link thu hồi share, không xóa tệp hộ. Hỗ trợ giấy tờ không hạn với nhắc tắt.
- Migration000055 thêm metadata tệp/share, FK ghép và nullable expires_on; không áp dụng lên MySQL local có dữ liệu. `DocumentFilesTest` chạy trên SQLite memory: 4/4 test,54 assertions, gồm upload giả, file private/no-store, family read-only, scope share, link revoke, household viewer và validation count/type.
- Đã sửa tương thích multipart `lead_days_json`; frontend dùng DateField/VSelect và API family_group chỉ đọc. PHP syntax/route:list, frontend typecheck, ESLint các file đổi và build PWA đều đạt; full lint còn8 lỗi ở HolidayEffects.vue, ChildrenView.vue, BookEditor.vue, StoryPodcasts.vue, pageGestures.ts, SavingsView.vue (không nằm trong các file giấy tờ). Build precache154 mục, còn cảnh báo chunk lớn hơn500kB.
- Chưa UAT mobile/desktop, không tải giấy tờ thật, không áp dụng migration lên DB người dùng, không deploy/commit.
- Tệp chính: `backend/app/Http/Controllers/DocumentDeadlineController.php`, `backend/app/Documents/DocumentAccess.php`, `backend/app/Http/Controllers/DocumentFileController.php`, migration000055, `frontend/src/documents/DocumentView.vue`, `docs/DOCUMENTS.md`.

## 26/12/2026 · Thần Đồng Đất Việt
- Nguồn `backend/books/thandongdatviet` gồm 72 thư mục ảnh/6.320 JPG và 4 PDF tập 42, 51, 52, 53/372 trang; có 68 sidecar `.db` không phải ảnh. Đã nhập 76 tập, 6.692 trang WebP, 0 ảnh lỗi/bỏ qua; catalog tự nhiên từ Tập 1 đến Tập 81, thiếu 20, 23, 29, 74, 80 theo nguồn hiện có.
- PDF được render cục bộ thành 372 JPG trong staging, nhập vào cùng series `thandongdatviet`, sau đó xóa staging. Nguồn gốc giữ nguyên 6.392 tệp/458.511.397 byte. Storage có 6.692 WebP/76 manifest, tổng 466.655.227 byte (~445 MiB), Git bỏ qua; không ghi DB/migration.
- Mở rộng `comics:import --source=<thư_mục_ảnh> --title=<tên_bộ>` để nhận một thư mục ảnh đơn. `ImporterTest` đạt 5/5 test, 23 assertions; kiểm catalog xác nhận 76 tập/6.692 trang và đường dẫn trang đầu/cuối của từng tập. Chưa deploy hosting hoặc UAT thiết bị.

## 26/12/2026 · Truyện cổ tích Việt Nam MOBI
- MOBI có 623 ảnh trang nhưng gần như không có văn bản truyện tách rời; tích hợp như một bộ/một tập ở tab Truyện tranh để giữ nguyên cách trình bày bằng ảnh. Đã nhập 623/623 ảnh WebP, không bỏ/lỗi, khoảng 93,8 MiB; nguồn 186.955.056 byte vẫn nguyên.
- Bổ sung `comics:import --source=<tệp> --title=<tên>` cho một MOBI/AZW/CBZ/ZIP đặt ngoài thư mục bộ; tên được dùng cho bộ và tập. Dữ liệu ở `storage/app/comics/truyen-co-tich-viet-nam`, Git bỏ qua, không ghi DB/migration. Catalog được đọc qua API truyện tranh hiện có.
- Test với MOBI giả 1/1 đạt, 5 assertions; PHP syntax và route list đạt. Chưa deploy hosting hoặc UAT thiết bị.

## 26/12/2026 · Thư viện truyện chữ EPUB
- Đã tích hợp danh mục EPUB động vào tab Truyện chữ, tải từng phần theo spine, lưu tiến độ trên thiết bị theo tài khoản. Import chạy cục bộ từ `backend/books/novel`: 51 EPUB hợp lệ thành 51 sách/2.272 phần, tổng 49.801.537 byte trong `backend/storage/app/private/novels`; tệp EPUB rỗng được báo và bỏ qua. Giữ nguyên 52 file nguồn, không đổi DB/migration.
- API danh mục và phần đọc yêu cầu Sanctum, throttle và `private, no-store`; lưu trữ không public, không phát EPUB gốc, không đưa nội dung vào service worker hoặc gắn nhãn giấy phép chưa xác minh. Lệnh bổ sung/cập nhật là `php artisan novels:import` (`--source`, `--force` tùy chọn). Tài liệu tại docs/API.md và docs/CONTENT_SOURCES.md.
- PHPUnit fake EPUB/API 4/4 test, 25 assertions; typecheck và ESLint các file trình đọc đạt; build PWA đạt 154 mục precache (~5.28 MiB). Full `npm.cmd run lint` còn 8 lỗi ngoài thay đổi tại calendar/HolidayEffects.vue, children/ChildrenView.vue, finance/BookEditor.vue, listen/StoryPodcasts.vue, reader/pageGestures.ts, savings/SavingsView.vue. Build còn cảnh báo chunk JavaScript >500 kB. Chưa deploy lên hosting hoặc UAT thiết bị.

## 26/12/2026 · Cập nhật Black Jack từ PDF
- Nguồn `backend/books/BLACK JACK` có 182 PDF, đủ số 1–181; 2 tệp 50.pdf cùng SHA-256, nhập một bản. Dùng PyMuPDF local để render, 181 PDF/4.090 trang không lỗi. Importer WebP tạo đủ 181 manifest và 4.090 ảnh, 0 ảnh bỏ qua, tổng 555.067.452 byte; số trang mỗi tập 14–49.
- Catalog `series.json` đã đổi sang Tập 1–181; gọi `Library::series/volume/pageFile` bằng PHP xác nhận đủ 181 mục và resolve trang đầu/cuối. Sau xác minh, đã xóa đúng 5 thư mục WebP nguồn MOBI cũ (715.708.436 byte), giữ nguyên toàn bộ PDF người dùng trong `backend/books/BLACK JACK`. Không ghi DB/migration: tiến độ cũ còn nguyên nhưng không ánh xạ; nguồn mới bắt đầu trang 1 theo lựa chọn của người dùng.
- JPG staging và log nhập được dọn sau khi xác minh. Chỉ kiểm tra catalog/manifest/tệp import local, không chạy suite test/lint/E2E hoặc thao tác DB thật; chưa deploy/hosting/UAT thiết bị. `series.json` nằm trong vùng Git ignore, cần chép storage lên hosting riêng nếu triển khai.

## 26/12/2026 · Danh sách truyện theo bộ
- ComicShelf nay mở bằng danh sách bộ truyện (tên, số tập, tiến độ); chạm bộ mới xem danh sách tập. Tìm kiếm chia theo ngữ cảnh: tên bộ tại thư viện, tên/mã tập cùng lọc tiến độ và thứ tự tự nhiên trong chi tiết. Trở về danh sách bộ bằng nút điều hướng rõ ràng.
- Đã phân đoạn catalog Black Jack theo mốc đã duyệt: 17 mục có cả số tập và khoảng trang chắc chắn, cùng các phần Chưa phân loại riêng. Catalog chỉ tham chiếu khoảng trang trong 5 manifest nguồn; không sao chép/đổi tên WebP, không sửa manifest nguồn, không xóa/ghi lại tiến độ DB. Tiến độ nguồn cũ được ánh xạ khi đọc và vẫn còn nguyên trong DB. Nguồn 4 từ trang 307 giữ Chưa phân loại dù có trang mở đầu Tập 38 vì chưa xác định được điểm kết thúc; chưa khẳng định đủ toàn bộ các tập. Phạm vi và khoảng trang được liệt kê tại docs/COMICS.md.
- Kiểm tra catalog: `LibraryTest` 1/1 đạt, 9 assertion với manifest/ảnh giả; kiểm tra tĩnh xác nhận 25 đoạn phủ liên tục đúng 3.742 trang trên 5 nguồn, không gap/overlap. Không dùng DB local. `storage/app` bị Git ignore; muốn đưa catalog lên hosting phải chép `series.json` cập nhật cùng thư mục truyện, chưa deploy hoặc UAT thiết bị thật.
- Typecheck đạt; Vitest 13 file / 28 test đạt; ESLint các file ComicShelf/helper/test/E2E đạt; E2E với dữ liệu giả + SQLite tạm 2/2 đạt ở mobile/desktop (danh sách bộ → chi tiết → lọc/sắp tập → trình đọc → quay lại). Build PWA đạt 154 precache (~5,16 MiB); cảnh báo chunk >500 kB vẫn còn. Full `npm run lint` vẫn có 9 lỗi ngoài phạm vi tại calendar/HolidayEffects.vue, children/ChildrenView.vue, finance/BookEditor.vue, listen/StoryPodcasts.vue, reader/library.ts, reader/pageGestures.ts và savings/SavingsView.vue. Chưa deploy hoặc UAT điện thoại thật.

## 26/12/2026 · Tối ưu tủ truyện và nhập Black Jack
- Tủ truyện tranh có tìm theo bộ/tập/mã tập, lọc Chưa đọc/Đang đọc/Đã tới trang cuối, sắp số tập tự nhiên tăng/giảm; ảnh bìa hiển thị trọn trang. Cài đặt đọc trên mobile là bảng cuộn từ dưới lên, có nút Xong; giữ nút khôi phục cài đặt khi thanh đọc bị ẩn. Tiêu chí UI được ghi tại docs/COMICS.md và DESIGN_SYSTEM.md.
- Người dùng xác nhận quyền sử dụng nguồn cho thư viện tài khoản đăng nhập. Đã nhập 5 MOBI Black Jack không dùng --force thành 5 mục theo file nguồn (chưa xác minh mỗi mục là một tập thật), tổng 3.742 trang (957/890/914/939/42), 715.663.192 byte WebP, 0 ảnh lỗi/bỏ; manifest khớp số ảnh. Tệp gốc vẫn còn đủ 5 trong backend/books/Black Jack; không có thư mục staging sót lại, không đổi DB/migration.
- E2E Playwright với tài khoản giả, SQLite tạm và endpoint truyện mock: 2/2 đạt ở viewport mobile và desktop (tìm, lọc, thứ tự tập, bảng cài đặt, không tràn ngang); ESLint riêng e2e/comics.spec.ts đạt. Typecheck, 27 unit test và build PWA 154 precache (~5,15 MiB) đã đạt trong lượt triển khai cùng tính năng.
- Full npm run lint đã báo lỗi có sẵn ngoài phần truyện tại calendar/HolidayEffects.vue, children/ChildrenView.vue, finance/BookEditor.vue, listen/StoryPodcasts.vue, reader/library.ts, reader/pageGestures.ts và savings/SavingsView.vue; không sửa ngoài phạm vi. Build chỉ ở local, chưa deploy frontend hoặc storage lên hosting, chưa UAT điện thoại thật. Bước tiếp: triển khai frontend build mới và thư mục storage/app/comics lên môi trường đích rồi kiểm tra trên thiết bị.

## 25/12/2026 · Nhập truyện Jindo
- Người dùng xác nhận có quyền đưa truyện vào thư viện dùng cho các tài khoản trong app. Nguồn gồm 69 PDF (khoảng 3,01 GB); PDF chưa được importer hỗ trợ nên render tạm thành ảnh JPG theo thứ tự trang, sau đó dùng `comics:import`. Giữ nguyên 69 PDF gốc và đã dọn ảnh staging.
- Đã nhập `Jindo` vào `backend/storage/app/comics/jindo`: 69 tập, 8.521 trang WebP, 1.725.067.488 byte; đối chiếu manifest và đủ file trang, 0 ảnh lỗi/bị bỏ. Không dùng `--force`, không sửa bộ khác, không thay đổi DB/migration.
- Tập 46 có 240 trang, gần gấp đôi các tập còn lại; giữ nguyên một tập theo file nguồn, chưa tự tách. Bộ Jindo chiếm khoảng 1,61 GiB; cộng Doraemon khoảng 0,8 GB sẽ gần 2,5 GB nội dung truyện trước khi tính source/app/DB. Chưa chép lên hosting hoặc kiểm tra dung lượng hosting.

## 25/12/2026 · PWA và nút cài đặt trong trình đọc
- Trình đọc chữ/tranh dùng lớp phủ thấp hơn thông báo PWA, để banner cập nhật và lời mời cài ứng dụng không bị hộp đọc toàn màn hình che. Trình đọc tranh có nút Cài đặt đọc riêng khi thanh công cụ ẩn; chạm nút sẽ hiện tùy chọn đọc ngay.
- Nguyên nhân chưa có thông báo bản truyện tranh: source mới chưa được build thành PWA nên `sw.js` đang phục vụ không đổi. Đã chạy typecheck và build production, Service Worker mới precache 154 mục (~5,15 MiB); cảnh báo chunk JavaScript lớn hơn 500 kB vẫn còn.
- Thông báo chỉ xuất hiện khi cùng origin đang phục vụ `frontend/dist` mới và trình duyệt kiểm tra Service Worker (mở/đưa app về foreground, có mạng; tối đa khoảng 5 phút khi đang mở). Chưa xác nhận thông báo trên điện thoại hoặc hosting; không deploy production. Không chạy test/lint theo yêu cầu hiện hành.

## 25/12/2026 · Đọc truyện tranh
- Tiện ích Đọc truyện có hai tab Truyện chữ / Truyện tranh. Người dùng chốt: mọi tài khoản đăng nhập được đọc, thêm truyện bằng lệnh `comics:import` (MOBI/CBZ/thư mục ảnh), ảnh WebP 1080px. Trình đọc ưu tiên mobile: mặc định như sách Việt (trang đầu bên trái, vuốt sang trái để qua trang, theo yêu cầu người dùng), chụm/chạm đúp phóng to, cuộn dọc, tự dùng vừa chiều rộng khi xoay ngang, đọc tiếp theo tài khoản.
- Ảnh ở storage/app/comics (ngoài bản sao lưu private), backend/books thêm vào .gitignore. Migration000054 comic_progress đã áp dụng local, chỉ thêm bảng.
- Bộ Doraemon tải về là 7 phần cắt theo dung lượng chứa tập 1–28; đã tách tay thành 28 tập (không nhập lại ảnh, đủ 5.920 trang). Đã soi trang đầu/cuối từng tập; chưa UAT trên điện thoại.
- Chế độ Từng khung (tự nhận dạng khung trong trình duyệt, thứ tự manga phải→trái) là tùy chọn; người dùng thử rồi chọn giữ mặc định lật từng trang vì đọc từng khung phải vuốt quá nhiều. Đã soi nhận dạng trên 24 trang và thử giả lập 390px/844x390; chưa UAT điện thoại thật.
- Đã kiểm: TypeScript, PHP syntax, route-list; thử trình duyệt giả lập 390px/844x390/1366px bằng SQLite tạm và tài khoản giả (vuốt, chạm, phóng to, cuộn, xoay, tiếp tục đọc). Không chạy test/lint, chưa build PWA, chưa UAT điện thoại thật hoặc hosting. Xem docs/COMICS.md.

## 22/12/2026 · Shortcut quản lý kết nối trên Desktop
- Đã tạo shortcut Quản lý Nhà Mình Nè trên Desktop Windows/OneDrive, icon ứng dụng, mở WinForms qua PowerShellẩn console. Bảng điều khiển có trạng thái web/Tunnel/cổng DB, Bật/sửa kết nối, Khởi động lại có xác nhận ngắt ngắn, mở website và xem lại trạng thái. Đóng cửa sổ giữ dịch vụ chạy; không thêm tự chạy lúc đăng nhập.
- Helper private .local/manage-fixed-share.ps1 dùng launcher hiện có. Chỉ dừng agent/gateway/tunnel của bản share cố định qua PID+executable+commandline+creationtime kiểm lại; không dừng MySQL hoặc tiến trình khác, cổng bị chiếm bởi tiến trình không nhận diện thì báo lỗi. Mutex chống hai thao tác đồng thời, xử lý được gateway còn nhưng Tunnel dừng. Không đưa token vào shortcut/tài liệu.
- Đã kiểm cú pháp PowerShell, status-only trả3trạng thái true, kiểm nội dung shortcut qua bản sao đường dẫn ASCII do COM đọc tên Unicode không đúng, mở cửa sổ quản lý có handle. Không bấm bật/restart/dừng, không gián đoạn kết nối hiện hành, không kiểm thao tác khôi phục thật hoặc suite test/lint. Trạng thái tiến trình/cổng không bảo đảm Tunnel healthy hoặc DB query thành công. Helper/token/state vẫn trong .local ignored, không commit.

## 22/12/2026 · Đổi tên đại gia đình và hộ
- Build frontend/PWA thành công150precache; còn cảnh báo chunk>500kB hiện có.
- Thêm PATCH spaces/{type}/{id}/name cho owner hộ/owner hoặc admin family; PATCH family-administration/{family}/households/{household}/name cho admin và hộ liên kết còn hợp lệ. Chỉ cập nhật tên1–80ký tự, không dữ liệu/membership/ID. Khóa family/hộ/membership trong transaction, kiểm capability và chủ phê duyệt hiện hành; expected_name409 chống ghi đè. Auth/CSRF/no-store/throttle10phút, audit metadata không tên; không mở quyền module riêng.
- Spaces có Đổi tên cạnh nhãn không gian; FamilyAccounts mục Quản lý tên các hộ thu/mở, bút chì bên phải; RenameSpaceDialog480px với báo lỗi/quyền/xung đột, không tự replay ghi. Sau lưu reload /me và directory để cập nhật shell. Không migration hoặc tự đổi tên dữ liệu thật.
- Typecheck và PHP syntax3file đạt. Không chạy test/lint/UAT hoặc ghi giả rollback trên DB thật. Chưa kiểm hồi quy chéo family/viewer/revoke/concurrency trên thiết bị; tài liệu API/FAMILY_ACCOUNTS/DATABASE_DESIGN đã cập nhật. Giữ thay đổi workspace khác, không commit.

## 22/12/2026 · Bỏ Đọc cùng bé và chú thích RSS
- Build frontend/PWA thành công150precache; còn cảnh báo chunk>500kB hiện có.
- ListeningCollection mở thẳng StoryPodcasts khi chọn Truyện đọc; gỡ thanh chuyển chế độ Đọc cùng bé, phần nội dung chữ, khởi tạo giọng thiết bị và CSS tương ứng. collections.ts bỏ sáu truyện TTS khỏi catalogue. Gợi ý hôm nay và truyện thu sẵn giữ nguyên.
- StoryPodcasts gỡ đoạn chú thích RSS cuối danh sách theo ảnh; tên kênh vẫn ở selector/metadata, nguồn trong tài liệu. Không thay API/quyền/dữ liệu. Không chạy test/lint hoặc UAT thiết bị.

## 22/12/2026 · Chill cùng thiên nhiên và Truyện hôm nay
- Thư giãn/nhạc chill có bật/tắt phối tiếng thiên nhiên, âm lượng riêng35% mặc định, preset/13slider và Áp dụng trong phần thu/mở. Lớp nền Web Audio chỉ decode WAV cục bộ, giữ audio nhạc remote như cũ (không đòi CORS hoặc tải nhạc về server). Đổi bài chill giữ bật phối; pause/stop/hẹn tắt/chuyển loại/logout release/close context và chặn callback muộn. Thu nhỏ giữ phát; không tự phát lúc mở trang, lỗi lớp nền không thay nhạc.
- KidsStoryController trả today:{date,items≤3} từ toàn catalogue kênh đã lọc, ổn định theo ngày Việt Nam+ID, không theo query/page hay dữ liệu bé. StoryPodcasts hiện gợi ý trước danh sách, chạm nghe/tạm dừng, next/prev trong3gợi ý. Không thêm DB/cache riêng hoặc Push; giữ auth/no-store và nguồn cố định.
- vue-tsc --noEmit, PHP syntax controller và build PWA150precache đạt; cảnh báo chunk>500kB cũ. Không chạy test/lint hoặc nghe/UAT Android/iOS; chưa xác nhận playback nền/khóa màn thực tế, nguồn nhạc Incompetech vẫn có hạn chế mạng đã ghi trước. Không sửa dữ liệu thật/commit. API/LISTEN_COLLECTIONS cập nhật.

## 22/12/2026 · Mở rộng truyện thu sẵn, động vật và nhạc chill
- Cho bé mặc định Truyện kể thu sẵn từ3RSS tiếng Việt Cô Ủn Ỉn/An Nguyen/VNPodcast, tại lúc kiểm157/192/285tập (không khẳng định không trùng). Tìm không dấu theo kênh, phân trang12tập, audio gốc + vị trí nghe/hẹn tắt/player chung;6truyện tự biên soạn giữ ở Đọc cùng bé. Thêm KidsStoryController auth/no-store/throttle40, nguồn cố định/XML giới hạn/không entity ngoài/whitelist enclosure/lọc explicit; chỉ cache metadata công khai30phút, không DB/migration/Push hoặc proxy bản thu.
- Thêm6tiếng động vật CC0 thành10loại, giữ3tiếng xe cộ; credits/preview ở public/listen/kids/CREDITS.md. Nhạc chill4→34metadata chính chủ,8nhạc ru ngủ, lọc piano/ambient/strings/jazz và tìm/phân trang10; next/prev theo kết quả lọc. Tác giả/license gắn từng bản, không dịch vụ trả phí hoặc giọng cá nhân.
- Bằng chứng:3RSS tải được và audio mẫu mỗi kênh HTTP206/audio-mpeg Range1KB;6preview CC0 tải thành công. Incompetech catalogue tải được nhưng MP3 kiểm mới timeout, chưa xác nhận phát đủ34bản; cần kiểm nguồn nhạc lại nếu không phát. Không nghe đánh giá bằng tai/UAT điện thoại; không tuyên bố giọng mọi kênh đều người thật. Podcast giữ bản quyền tác giả, phát RSS gốc, không rehost/trích lời/bỏ quảng cáo.
- vue-tsc --noEmit và npm build đạt (150precache); PHP syntax controller/routes đạt. Còn cảnh báo chunk>500kB. Không chạy test/lint, gửi Push, chỉnh dữ liệu thật hoặc commit. docs/LISTEN_COLLECTIONS.md, CONTENT_SOURCES.md, API.md đã cập nhật.

## 22/12/2026 · Cho bé / nhạc chill trong Nghe & thư giãn
- ListenPlayer có4tab, mới Cho bé với4nhóm:6truyện Việt tự biên soạn/2bản không lời êm trước giờ ngủ/4tiếng động vật/3tiếng xe cộ. ListeningCollection thẻ gọn, soundboard2cột, nội dung truyện mở khi cần, ghi công nguồn thu gọn. Thư giãn thêm phân nhóm Nhạc chill với4bản gốc Kevin MacLeod có CC BY4.0.
- usePlayer mở rộng music/sound/story, một nguồn tại một thời điểm. Nhạc phát lặp, seek/volume/hẹn tắt/MediaSession chung. Tiếng động phát một lần, không tự chuyển. SpeechSynthesis chỉ chọn giọng Việt của thiết bị, đọc theo câu, cancel/generation khi đổi/dừng, timeout12s nếu không khởi động; thiếu giọng báo rõ, vẫn đọc chữ. Không lấy dữ liệu hồ sơ bé hoặc micro, không API TTS/DB/Push mới.
-6MP3 CC0 công khai từ Freesound đã tải thành công (không endpoint tải yêu cầu login), chim dùng Blanket hiện có. Catalogue và4MP3 incompetech kiểm HTTP Range206; không bundled/download toàn bộ nhạc. Credits tại public/listen/kids/CREDITS.md, docs/LISTEN_COLLECTIONS.md và CONTENT_SOURCES.md. Giữ API/no-store/prefs hiện có, không precache API hoặc giọng đọc.
- TypeScript/build PWA đạt150precache. Không test/lint/phát âm thật thay người dùng; chưa nghe đối chiếu bằng tai hoặc UAT Android/iOS, không khẳng định TTS đọc khi khóa màn trên mọi máy. Còn cảnh báo chunk>500kB của dự án.

## 22/12/2026 · Chạm cả thanh QR Trang chủ
- PaymentQr home dùng native button phủ toàn thanh (padding chuyển vào button), icon cuối chỉ trang trí, hỗ trợ Enter/Space/focus/aria-haspopup. Chưa có QR thì mở hồ sơ để thêm; editor giữ thao tác riêng, không lồng button.
- Dialog fade opacity160ms thay chuyển động scale mặc định; có vùng chờ ổn định, browser decode ảnh blob trước hiện, giữ ảnh trong memory cho lần mở lại/revoke khi rời. Không prefetch ảnh trước chạm, không cache API/localStorage hoặc thay quyền/upload/backend. Giữ reduced-motion.
- TypeScript/build PWA đạt150precache, còn warning chunk>500kB. Không test/lint/đọc QR thật hay UAT điện thoại; chưa đo độ mượt thiết bị.

## 22/12/2026 · Xác thực lại iNET và kiểm tra lưu DNS
- Lần kiểm trước phát hiện iNET vẫn giữ nameserver cũ: thao tác thay DNS cần re-auth riêng, không hoàn tất chỉ bằng bật Passkey. Kết luận lưu thành công ở mục trước là quá sớm. Người dùng đã xác thực và bấm lưu; lần này reload iNET xác nhận vẫn giữ đúng cặp Cloudflare và nhãn quản lý Cloudflare.
- Cloudflare Check nameservers now đã gửi kiểm tra; DNS-over-HTTPS Cloudflare/Google vẫn trả NS iNET cũ và chưa có A tại thời điểm kiểm. HTTPS công khai chưa resolve, không tuyên bố sử dụng được hoặc hứa thời điểm cố định.
- Gateway18865/tunnel còn chạy nhưng database health503 vì MySQL dừng. Khởi động MySQL bằng helper private hiện có, health DB200; không seed/reset/migrate/đọc dữ liệu người dùng hoặc đổi tài khoản. Còn chờ DNS, kiểm HTTPS/CSRF và để người dùng tự đăng nhập.

## 22/12/2026 · QR bị vùng xám sau upload
- Chẩn đoán đọc pixel ảnh QR private hiện có cho thấy vùng xám đã nằm trong tệp đã lưu, không phải CSS overlay. Không giải mã QR/đọc nội dung ngân hàng, không sao chép ảnh vào artifacts/Git hoặc chỉnh dữ liệu thật. Không còn ảnh gốc để đối chiếu trực tiếp.
- Thêm paymentQrImage: browser decode + canvasPNG lossless cùng kích thước/nền trắng trước gửi, revoke URL/dọn canvas. Backend không còn bỏ qua cảnh báo decoder: GD trả ảnh dù JPEG thiếu vùng vẫn bị reject422 trước ghi DB/tệp. Giữ giới hạn5MiB64–3072px, private/version/quyền/cleanup.
- PHP syntax, TypeScript/build PWA đạt150precache; còn cảnh báo chunk>500kB. Không test/lint/upload thật thay người dùng. Ảnh đã mất pixel cần người dùng chọn lại ảnh gốc sau cập nhật; chưa nghiệm thu lại trên điện thoại.

## 22/12/2026 · Đổi màn chờ khôi phục phiên
- Thay thanh progress ngang và header lớn bằng SessionSplash đặt giữa viewport: logo76px chuyển động4px nhẹ, tên app, dòng trạng thái ngắn và ba chấm theo màu chủ đạo. Home chỉ hiện header đăng nhập sau khi hết restoring, không tạo loader thứ hai hoặc thêm độ trễ giả.
- Giữ logic /health /me, lỗi mạng/401/419, thử lại và PWA hiện hành. CSS chừa safe-area/dựa visible viewport, reduced-motion dừng chuyển động. Không test/lint hoặc đăng nhập thay người dùng; TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; chưa UAT điện thoại.

## 22/12/2026 · QR nhận tiền trong tài khoản và Trang chủ
- PaymentQr editor trong ProfileForm cho upload/thay/gỡ ảnh, preview mở dialog fit/contain và tải PNG. Trang chủ thêm block paymentQr trong HomeLayout mặc định ẩn, tùy chỉnh bật/tắt/sắp xếp; ảnh chỉ tải khi mở. Mobile vùng chạm44px và dialog co theo màn hình. Sửa profile-basics theo class thay nth-of-type để giữ bố cục khi thêm khối.
- API self-only GET/POST/DELETE me/payment-qr và GET image; auth/soft-delete/CSRF/version/khóa user/no-store, ảnh5MiB≤3072px JPG/PNG/WebP tái mã hóa PNG không crop/rescale. Không chia sẻ family/admin/Push hoặc đọc QR. Migration000053 chỉ thêm path nullable/version0 vào users, đã áp dụng local, không thay dữ liệu hồ sơ cũ; path/version hidden. Dọn mới rollback/cũ sau commit, rollback migration chặn khi có ảnh.
- PHP syntax/controller/migration/routes, TypeScript và build PWA đạt150precache; còn chunk>500kB. Không test/lint/upload ảnh thật hoặc chuyển tiền; chưa UAT điện thoại hay hồi quy quyền. docs/API.md, ACCOUNT_PROFILES.md, DATABASE_DESIGN.md cập nhật.

## 22/12/2026 · Thanh thao tác trả góp một hàng
- Gom số khoản đã lọc/tổng, chọn nhiều kỳ và đổi Thẻ/Danh sách vào cùng hàng qua slot toolbar-start của RecordView. Mobile rút số lượng thành X/Y khoản, chọn nhiều dùng CompactAction icon44px có title/aria-label/aria-pressed; desktop vẫn có chữ.
- Khi bật chọn nhiều, nút Chọn tất cả kỳ tháng này nằm trong thanh xác nhận bên dưới, tránh làm hàng chính tràn. Không đổi dữ liệu, quyền, chu kỳ21/15, batch/version/UUID hay logic tích.
- TypeScript và build PWA đạt150precache; còn cảnh báo chunk>500kB. Không test/lint hoặc thao tác khoản thật; chưa UAT điện thoại vật lý.

## 22/12/2026 · Tên miền cố định / chờ DNS
- Theo xác nhận của người dùng, đổi nameserver tại iNET sang cặp Cloudflare được cấp, tạo named tunnel nhaminhne-office và published route HTTPS tên miền riêng tới gateway loopback18865. Dashboard xác nhận tunnel Healthy, route added successfully và CNAME được tạo.
- Gateway chỉ phục vụ frontend/dist và Laravel API qua router private hiện có; APP_URL/Sanctum/secure cookie theo tên miền mới bằng env riêng của process. Giữ Quick Tunnel cũ song song; không đổi DB/.env hay gửi Push. Khóa chỉ lưu .local bị ignore, dùng token-file, không in/commit khóa.
- Helper private .local/named-share.cjs, start-fixed-share.ps1 và state riêng. Gateway /up200 khi gửi đúng Host. Trình duyệt tên miền mới còn ERR_NAME_NOT_RESOLVED; DNS-over-HTTPS lúc kiểm vẫn trả nameserver iNET cũ, cần chờ propagation. Chưa xác nhận HTTPS công khai/đăng nhập/PWA điện thoại. Không test/lint hoặc tự tạo dữ liệu thật; chưa cài tự khởi động Windows.

## 22/12/2026 · Sửa JSON không gian trong form Thu chi
- BookEditor có biến space dạng object dùng tạo URL media trùng tên prop space dạng nhãn, khiến Vue render object ở đầu dialog. Đổi biến nội bộ thành activeSpace và render props.space rõ ràng, dùng lại nhãn từ BookView.
- Áp dụng mọi form Thu chi dùng BookEditor (thêm/sửa/nhân bản/ví/danh mục/ngân sách), không đổi payload/API/tiền hay dữ liệu hiện có. TypeScript/build PWA đạt150precache; còn cảnh báo chunk>500kB. Không test/lint hoặc sửa giao dịch thật, chưa UAT điện thoại.

## 22/12/2026 · Khôi phục kết nối local/PWA
- Chẩn đoán ban đầu PHP/MySQL đã dừng và tunnel cũ còn process nhưng hostname NXDOMAIN; DNS-over-HTTPS Cloudflare xác nhận tên miền tạm cũ không còn. Lần kiểm tiếp dịch vụ đã dừng hết ngoài Codex; không phải bằng chứng tài khoản bị logout.
- Khởi động MySQL theo my.ini hiện có, Laravel8000, Vite5173 và gateway static18765, tạo Quick Tunnel HTTPS mới. Helper private .local/recover-services.cjs và live-share.cjs/state.json; không sửa .env, mật khẩu, dữ liệu, cấu hình production hoặc tự gửi Push. Link tạm chỉ lưu trong .local và gửi riêng người dùng.
- HTTP thực tế: localhost/up200, Vite/me401 khi không có cookie; HTTPS mới /200, /up200, /api/v1/me401 chưa đăng nhập, /sanctum/csrf-cookie204. Không đăng nhập thay người dùng hoặc xem dữ liệu tài khoản; chưa nghiệm thu điện thoại. Không chạy test/lint/build vì không thay source app. App cài từ origin cũ cần mở/cài lại từ link mới; Quick Tunnel không bảo đảm URL cố định hoặc uptime khi máy local dừng.

## 22/12/2026 · Thao tác hồ sơ trả góp cùng hàng
- Bỏ details Thêm trên thẻ/list trả góp, đặt RecordLifecycle inline cùng Lịch các kỳ/Sửa/Xóa. Đóng/Mở lại hồ sơ màu error, ẩn Xuất JSON riêng trả góp; giữ quyền owner và điều kiện đóng/xóa phía server.
- RecordLifecycle thêm prop inline/hideExport/stateColor tùy chọn, mặc định giữ giao diện Sổ nợ. Không đổi API/state/purge/phiên bản hoặc dữ liệu. TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint/đóng hồ sơ thật thay người dùng.

## 22/12/2026 · Sửa vỡ dòng lịch kỳ trên mobile
- Ảnh người dùng cho thấy nội dung bị ép vào cột checkbox, tiền đè ngày, checkbox rơi xuống cuối. Thay installment-period-row bằng schedule-item riêng, bọc VCheckboxBtn trong ô cố định và đặt grid-column/row tường minh; phần còn lại minmax(0,1fr), tiền ở header mép phải, sao kê/hạn thành hai nhãn không ngắt giữa ngày.
- Bỏ override kích thước input checkbox nguyên bản trong dialog và CSS period-row mới chồng cũ; giữ vùng chạm và Vuetify tự quản lý checkbox. Không đổi chu kỳ21/15, số tiền, dữ liệu, quyền, tích/bỏ/batch hoặc phân trang.
- TypeScript/build PWA đạt150precache; còn cảnh báo chunk>500kB. Không test/lint hoặc UAT thiết bị thay người dùng.

## 22/12/2026 · Chốt kỳ11→sao kê21/12→hạn15/1
- Người dùng làm rõ hạn thanh toán. InstallmentCycle derive tháng kỳ/ngày sao kê/hạn: M→21/(M+1)→15/(M+2); không rewrite due_on/paid_on hoặc lịch sử. GET cycle=statement21_due15 lấy kỳ tháng trước tháng sao kê được chọn, trả metadata ngày; describe/Period quá hạn sau hạn15 theo ngàyVN, trạng thái scheduled dựa ngày sao kê đầu. GET không cycle giữ API cũ.
- Frontend cả list/detail gửi cycle mới; overview nói rõ tháng sao kê/tháng kỳ. Card/batch/xác nhận/detail dùng payment_due_on, chi tiết tách sao kê và hạn, tìm được tháng kỳ/ngày sao kê/hạn. Tổng nghĩa vụ theo kỳ, actual vẫn paid_on tháng được chọn, NULLundated giữ riêng. Tích/bỏ/batch/version/UUID/Book/linkThuChi không thay đổi; không migration hay ghi dữ liệu thật.
- PHP syntax InstallmentCycle/InstallmentController, TypeScript và build PWA đạt150precache; còn cảnh báo chunk>500kB. Không test/lint hoặc UAT thiết bị/hồi quy tài chính theo yêu cầu, không tự tích dữ liệu local. Cập nhật docs/INSTALLMENTS.md, API và AGENTS; quy ước hạn đã chốt, mục chờ ở lịch sử bên dưới hết hiệu lực.

## 22/12/2026 · Thu gọn giao diện trả góp (quy ước hạn đang chờ chốt)
- Bộ lọc tháng/năm/tên/trạng thái gom chung, mở bằng nút tháng; mặc định đóng. Thêm khoản luôn thấy. Tổng quan còn một dòng Còn phải đóng, mở xem4chỉ số; giữ phân biệt tổng kỳ/thực đóng/undated, không suy diễn paid_on.
- Dialog lịch kỳ có header/đóng icon, tổng đã đóng/còn lại và tiến độ; các dòng checkbox/kỳ/ngày/trạng thái/tiền xếp gọn, riêng CSS tránh margin56px cũ đẩy lệch tiền trên mobile. Lịch sử ghi nhận mặc định thu gọn, bỏ phân trang lặp (HistoryControls giữ phân trang), giữ tích/bỏ tích/batch/link Thu chi.
- visibleNote lọc đúng câu ghi chú hệ thống nhập sheet ở cả dòng kỳ và lịch sử; không UPDATE/xóa ghi chú dữ liệu. Không đổi API/schema/tiền/lịch hợp đồng.
- Người dùng nêu tháng hiện tại đóng kỳ tháng trước. Đã hỏi hạn chót là cùng ngày tháng sau, cuối tháng sau hay chỉ hiển thị Chưa đóng; đang chờ câu trả lời trước đổi logic quá hạn, tránh tự dời lịch. TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint hoặc UAT thiết bị.

## 22/12/2026 · Gọn bộ lọc và thẻ Đếm ngược
- Sửa xung đột CSS UtilityToolbar/RecordView làm form thành flex và nội dung thẻ xuống hàng trên mobile. Tìm/Làm mới chung countdown-filter-actions trong form; thêm mốc ở đầu, luôn thấy trên mobile thay vì trong hero đang bị ẩn.
- Bỏ khối Thông tin & hướng dẫn theo yêu cầu. Thẻ đổi sang ô số ngày màu theme bên trái, tên/ngày bên phải, nguồn gọn ở chân thẻ; sửa/xóa vẫn mép phải, giữ Thẻ/Danh sách/tìm/lọc/phân trang. Dùng class riêng tránh ghi đè từ record-body/countdown-number chung, không đổi dữ liệu/API.
- TypeScript/build PWA đạt150precache; còn cảnh báo chunk>500kB. Không test/lint hoặc UAT điện thoại thay người dùng.

## 22/12/2026 · Góc chia sẻ ảnh/video và đếm ngược tự động
- Góc chia sẻ thêm/sửa có Thư viện/Chụp ảnh, preview/gỡ và gallery ảnh/video/tải xuống; cho bài chỉ tệp. Tối đa6tệp, video100MiB MP4/WebM/MOV tải chunk theo PHP, giữ offset/UUID, có dừng; ảnh JPEG chuẩn hóa, video giữ codec/metadata gốc. Không media phản hồi/Push hoặc sao chép nhật ký bé.
- PostMedia/FamilyPostController kiểm family/actor/tác giả/post/media và version, private/no-store, không retry DB tự động khi có file. Metadata/bài cùng transaction, rollback dọn mới/commit dọn gỡ+stage; soft-delete bài giữ tệp private không đọc được. Migration000052 tạo bảng trống đã áp dụng riêng local.
- AutomaticCountdowns chỉ tổng hợp lần sắp tới366ngày từ lịch hộ+family auth còn membership, Gia phả tuân consent/ngày thủ công, hồ sơ bé chia sẻ hộ, danh mục ngày lễ có nguồn Chính phủ. Không ghi countdown/event/Push; không suy diễn ngày âm từ ngày mất hoặc lịch nghỉ cơ quan. Dedup identity/link và eventgiỗ, mốc thủ công tên/ngày trùng ưu tiên. GET merge/lọc/sort rồi phân trang12.
- CountdownView bố cục mới dùng theme tài khoản, số ngày/ngày đến/nguồn gọn, Hôm nay nổi bật, lọc nhóm/tự động/tự thêm/thời điểm/tìm tên, giữ Thẻ/Danh sách; nút thêm đầu trang, sửa/xóa icon. Mobile2cột filter, danh sách gọn. Không đổi quyền CRUD mốc thủ công;419 không tự xóa auth.
- Môi trường Laragon Apache/MySQL đang chạy, PHP8.3.30, Node24.14.0, Composer2.9.4, MySQL8.4.3. PHP syntax7file/route-list9route đạt; TypeScript/build PWA cuối đạt150precache(~5.07MiB), còn cảnh báo chunk>500kB. Đã kiểm lại cú pháp parser/controller sau chỉnh chống trùng sinh nhật liên kết event. Không test/lint/upload thật/Push/production/commit. Chưa UAT iOS/Android, quyền revoke/chéo family/file rollback/quota hoặc hồi quy lịch âm/29-2. docs/FAMILY_POSTS.md và docs/COUNTDOWNS.md.

## 21/12/2026 · Ảnh và video trong Thu chi
- Thêm/sửa giao dịch chọn ảnh/video từ Thư viện, chụp ảnh, preview/gỡ; tổng6tệp, video MP4/WebM/MOV100MiB/tệp. Tải chunk theo giới hạn PHP, có tiến trình/dừng và giữ offset để thử lại; chỉ ghi tiền khi hoàn tất tải và lưu hợp lệ. Gallery dùng viewer ảnh/video hiện có, có download.
- TransactionVideos ràng buộc stage theo auth/Book/UUID/total; MIME kiểm phía server, unique UUID theo sổ, quyền/version/transaction giữ nguyên. File private/no-store, rollback dọn file mới, commit dọn stage và file gỡ. Video giữ metadata gốc/không transcoding, codec phụ thuộc thiết bị. Không nhân bản/định kỳ tệp.
- Migration000051 đã áp dụng local, PHP syntax8file, route:list media-uploads, TypeScript và build PWA đạt (149precache); còn cảnh báo chunk>500kB. Không test/lint/upload thật/Push/production; chưa UAT thiết bị, hồi quy tenant/quota/seek/retry hoặc hosting. Chi tiết docs/FINANCE_PHOTOS.md.

## 21/12/2026 · Sửa cầu thủ MU bị gán Arsenal
- Diagnostic HTML nguồn công khai xác nhận một wrapper team chứa22cầu thủ, hai team-content11/11 và hai team-head. Parser cũ gán toàn wrapper0 về home.
- FootballFeed::players đọc panel ứng với header, đối chiếu tên đội home/away đã có, hỗ trợ wrapper1/2panel, không tự chia22 người thành hai nửa hoặc đoán tên cầu thủ. Không gán khi cấu trúc/tên không xác định, khử trùng theo đội/số áo/tên. Cache detail.v3 bỏ cache sai cũ.
- PHP syntax đạt. Diagnostic qua provider/detail trả11home/11away, Raya đúng home, Fernandes đúng away và không ở home; rating vẫn null. Không test/lint/Push, không đọc tài khoản. Không FE/schema đổi nên không build lại; chưa UAT điện thoại. docs/FOOTBALL.md cập nhật.

## 20/12/2026 · Đội hình cầu thủ dễ theo dõi
- FootballBoard tách hai cột đội trên desktop, dialog cầu thủ rộng760px. Header mỗi cột có logo/tên/số cầu thủ, cố định trong vùng cuộn; số áo riêng, tên dài tự xuống dòng.
- Mobile có hai nút tên/logo đội bên ngoài vùng danh sách cuộn, chỉ hiện đội đang chọn, đổi đội cuộn về đầu. Mở trận mới reset đội chủ nhà; giữ ghi bàn/điểm hiện có và không bịa dữ liệu khi nguồn thiếu.
- TypeScript/build PWA thành công, còn cảnh báo chunk trên500kB. Không thay API/DB hoặc dữ liệu nguồn, không chạy test/lint/UAT thiết bị.

## 20/12/2026 · Sửa mất trận đang đá
- FootballFeed trước đây loại phút/HT khỏi results và chỉ nhận chưa bắt đầu ở fixtures. Thêm nhận live theo trạng thái nguồn, field live và sort live trước kết quả cuối; không suy diễn theo thời gian. Fixtures và PersonalAlerts giữ hành vi chỉ tương lai.
- Nguồn Bongda24h có Arsenal–Man United; diagnostic provider công khai xác nhận results30trận/1live/targetFound=true/targetLive=true, fixtures28/khôngtarget đã bắt đầu. Không đọc dữ liệu tài khoản hoặc gửi Push. Không lưu HTML hay payload riêng vào Git.
- Cache football.v5/results30giây, detail.v2/live30giây, BXH/fixtures180giây. FootballBoard đánh dấu Đang diễn ra/tỷ số chưa cuối, refresh60giây khi visible và không mởdetail, dọn timer khi unmount, giữ số mục Xem thêm khi refresh.
- PHP syntax và diagnostic nguồn công khai đạt. TypeScript lượt đầu phát hiện old value của watcher immediate có thể undefined, đã sửa optional chaining; TypeScript/build PWA cuối đạt149precache, cảnh báo chunk>500kB còn. Không test/lint hoặc UAT thiết bị. docs/FOOTBALL.md ghi giới hạn độ mới theo nguồn.

## 20/12/2026 · Logo / icon hệ thống v2
- Thiết kế master brand-v2.svg riêng với mái nhà/gia đình/tim, palette xanh ngọc/kem/san hô, gradient và bóng nhẹ. BrandMark thay biểu tượng MDI ở đăng nhập/sidebar/header mobile, giữ icon chức năng riêng.
- scripts/icons.mjs dùng Resvg sẵn có tạo favicon32/48/ICO, iPhone180opaque, PWA192/512any và512maskable, badge96alpha; đã render và xem PNG512. Không thêm dependency/dịch vụ hoặc dùng dữ liệu thật.
- index.html/manifest/sw dùng tên v2; glob precache thêm svg/ico, build thêm prepare:icons. Giữ các tệp legacy cho bản app cũ. Không gửi Push hoặc thay payload/quyền.
- TypeScript/build PWA cuối đạt (149 mục precache khoảng5.05MiB), Vite còn cảnh báo chunk trên500kB. Không test/lint/gửi thử, chưa UAT iOS/Android/favicon/notification thật; icon Home Screen cũ có thể cần thêm lại. docs/BRAND_ICONS.md.

## 20/12/2026 · Lối tắt có đủ Tiện ích
- CalendarShell quickActions hợp nhất danh sách cũ và utilityCatalog theo scope, bỏ trùng key, giữ key và lựa chọn đã lưu. Bổ sung mọi tiện ích hợp lệ của không gian như truyện/nghe/mẹo/thực đơn/giá/bóng đá/giấy tờ/bài đăng. Tools cũ mang nhãn Tiện ích; convert riêng mở đúng đổi âm dương.
- Mở modal công cụ trực tiếp tại Home qua component hiện có, Nghe dùng player toàn app; không điều hướng tới screen giả hoặc phát API lúc chưa chọn. Đóng modal khi điều hướng/Back đổi tab, không mở quyền tài chính cho family. FineLookup thêm v-model tùy chọn, luồng hub cũ giữ nguyên.
- HomeShortcuts thêm tìm không dấu, số mục và số đã chọn; giữ giới hạn4–6 và tùy chỉnh thứ tự/lưu cũ. TypeScript/build PWA cuối đạt (139 mục precache), còn cảnh báo chunk trên 500 kB. Không API/schema mới, không chạy test/lint hoặc UAT thiết bị.

## 20/12/2026 · Camera nhật ký và ảnh Thu chi
- ImageSourcePicker dùng camera gốc trên touch, preview webcam/getUserMedia desktop, chụp emit file, dừng track khi hủy/rời; có thư viện/tệp dự phòng. Nhật ký bé thêm nút Chụp ảnh đưa vào queue cũ, lưu rồi tự transfer, không thay video/quyền.
- BookEditor thêm chọn/chụp, chuẩn hóa JPEG client, preview/gỡ ảnh; gửi multipart khi có thay đổi ảnh, sửa dùng _method PUT. Ảnh cũ và ảnh mới tối đa6/giao dịch, không lấy từ duplicate. BookView dùng lại lightbox với nhãn Thu chi; báo413 và lỗi ảnh.
- Migration000050 đã chạy riêng local, bảng mới trống FK ghép Book/transaction. TransactionPhotos/Entries/FinanceController xử lý version/UUID/auth/Book, GD bỏ metadata/private/no-store, đọc đúng cặp ảnh/giao dịch. Dọn file mới khi rollback, file gỡ sau commit. JSON/204 cũ và ghi tiện ích không có ảnh giữ luồng cũ.
- Report chỉ thêm metadata ảnh cho20 dòng đang xem, không trả path; CSV/XLSX không nhúng ảnh, recurring/nhân bản không sao chép ảnh. docs/FINANCE_PHOTOS.md ghi giới hạn và vận hành.
- PHP syntax/route:list/TypeScript/build đạt (139 mục precache), cảnh báo chunk trên 500 kB còn; throttle/kiểm file lỗi cuối cũng qua PHP syntax. Không test/lint hoặc dùng ảnh/camera thật, chưa nghiệm thu quyền chéo sổ/EXIF/rollback/thiết bị. Không production/Push.

## 20/12/2026 · Bản tin hôm nay thống nhất, bỏ 3D Home
- CalendarShell gom Cần nhớ, sự kiện30ngày, nhắc mùng1/rằm và BirthdayCard embedded vào một HomeBlock Bản tin hôm nay thu gọn mặc định. Header tóm tắt từng số lượng, làm nổi khi có lời nhắc; giữ nguồn/hoàn thành/để mai/xem thêm/lịch hôm nay và cài nhắc sinh nhật.
- HomeLayout chỉ còn brief cho nhóm này, chuyển thứ tự/ẩn legacy agenda/lunar/birthdays về brief; không ẩn nội dung trước đây còn bật chỉ vì brief cũ từng bị ẩn. Giữ tùy chỉnh các khối khác. Xóa các slot riêng cũ, không nhân đôi nội dung.
- Bỏ slot/import HomeRelax và mục relax khỏi tùy chỉnh, loại key cũ khi đọc cấu hình. Three.js/RelaxScene trong Nghe & thư giãn giữ nguyên. Thu chi, Thời tiết, ngày/lịch tháng, kỷ niệm và lối tắt vẫn riêng.
- TypeScript/build PWA cuối đạt (136 mục precache), còn cảnh báo chunk trên 500 kB. Không chạy test/lint hoặc UAT thiết bị, không thay API/DB.

## 20/12/2026 · Trang chủ Thu chi, thu/mở và Góc bình yên
- HomeFinance thêm thu/chi hôm nay, tăng/giảm với hôm qua, thu/chi đầu tháng đến nay; BigInt, số tiền nguyên, tỷ lệ không chia0, ghi rõ chỉ khoản đã ghi. FinanceController home-summary qua Book personal/hộ đã bật, tổng có giới hạn ngày và no-store; không chuyển ví/recurring write/DB mới. Đại gia đình không có khối hoặc quyền đọc sổ hộ.
- HomeLayout thêm finance/relax vào tùy chỉnh ẩn/thứ tự, giữ cấu hình cũ. HomeBlock thu gọn mặc định cho Cần nhớ/30 ngày/Thời tiết/Thu chi/Góc3D, lời nhắc/lịch có badge đếm. Lịch tháng cũng thu gọn. Giữ đủ các thao tác và xem thêm, thời tiết vẫn tải/định vị theo lựa chọn trước.
- Reuse RelaxScene tải động trong Góc bình yên 3D khi mở; không cài dependency hoặc dựng lại scene. Giữ pause/dispose/reduced motion, không audio. Người dùng cho phép phạm vi home, cập nhật AGENTS/docs/HOME_FINANCE.md.
- PHP syntax, route:list, TypeScript và build PWA cuối đạt (136 mục precache); cảnh báo chunk trên 500 kB còn. Không test/lint, không đọc tài chính thật/gửi Push, chưa nghiệm thu chéo tenant hoặc thiết bị.

## 20/12/2026 · Rà màu xanh gán cố định sau cá nhân hóa
- Sửa các điểm nhấn còn mã xanh cố định: banner Trang chủ, sidebar/dấu chọn/viền active, Xem ngày/tử vi, Nghe & thư giãn, Đọc truyện (đọc tiếp/thể loại/progress/seek), nền icon nhóm chính ở hub, nhật ký bé, thiết bị, ví và Bếp ẩn. Dùng brand-solid/deep/light/accent/soft từ tài khoản, giữ chữ trắng trung tính trên nền màu.
- Theme tokens đồng bộ lên document để popup teleport ngoài v-app cũng nhận được; --account-soft tránh fallback xanh của CSS sáng/tối. Biểu đồ chi dùng primary tài khoản cho chuỗi đầu và cập nhật reactive khi đổi màu.
- Giữ màu trạng thái thu/chi/thanh toán/cảnh báo, bìa sách, tranh/3D/lễ hội, màu phân biệt dữ liệu và PDF độc lập. TypeScript/build PWA cuối đạt (134 mục precache), còn cảnh báo chunk trên 500 kB. Không đổi DB/API, không chạy test/lint hoặc nghiệm thu đủ palette trên điện thoại.

## 20/12/2026 · Gom cài đặt vào menu tài khoản
- UserMenu thêm Thông báo trên thiết bị, Cài ứng dụng và Kiểm tra ứng dụng cạnh màu/tối/hiệu ứng/bảo mật hiện có. Menu có vùng cuộn theo chiều cao nhìn thấy để không mất mục trên điện thoại.
- DevicePreferences.vue mở dialog hai mục Thông báo/Cài ứng dụng, dùng lại DeviceSettings và InstallGuide. Tắt/bật chỉ thiết bị hiện tại, chỉ xin quyền khi bấm Bật; mở menu không tự đăng ký hoặc gửi thử. Không sửa API/schema/Push worker.
- NoticePanel bỏ khối DeviceSettings lặp, thêm icon cài đặt mở cùng dialog. Chỉnh hướng dẫn preview màn khóa cho đúng lựa chọn chi tiết người dùng đã chốt.
- TypeScript/build PWA cuối thành công (134 mục precache), còn cảnh báo chunk trên 500 kB. Không chạy test/lint hoặc gửi Push, chưa nghiệm thu điện thoại.

## 20/12/2026 · Sáu màu giao diện theo tài khoản
- Menu tài khoản có Màu giao diện, chọn 6 palette, xem trước, Hủy/đóng trả màu đã lưu, Mặc định và Lưu. Dùng VIcon trực tiếp cho biểu tượng. Dialog responsive, không đổi thiết kế nghiệp vụ.
- Migration000049 đã áp dụng riêng local, thêm users.color_theme default jade. PUT me/appearance whitelist/self-only/auth/CSRF/throttle/khóa user, GET /me trả key. Thiết bị khác nhận màu lần tải profile tiếp theo, không realtime.
- Home/useAppearance áp dụng theme primary sáng/tối và CSS variables cho menu/nút/tab/lịch/ví/nền điểm nhấn. Giữ màu thu/chi/lỗi/cảnh báo, icon phân loại và logo, tùy chọn tối hiện có. Không lưu profile vào cache/localStorage, preview reset khi logout/đổi user.
- PHP syntax, route:list, TypeScript và build PWA cuối đạt (132 mục precache). Vite còn cảnh báo chunk trên 500 kB. Không chạy test/lint, chưa nghiệm thu mọi palette sáng/tối trên thiết bị. docs/APPEARANCE.md ghi phạm vi và giới hạn.

## 20/12/2026 · Sửa nút icon trắng trên mobile
- CompactAction và HomeLayout trước đây truyền icon qua prop nhưng đồng thời có default slot chỉ chứa template v-if desktop; slot rỗng trên mobile che icon mặc định của Vuetify. Chuyển sang VIcon luôn hiện trực tiếp trong slot, prop icon chỉ nhận boolean cho hình dạng nút; chữ desktop nằm cạnh icon.
- Sửa dùng chung cho các view vừa tối ưu, giữ aria-label/title và vùng chạm. TypeScript/build PWA thành công, còn cảnh báo chunk trên 500 kB. Không chạy test/lint hoặc nghiệm thu điện thoại.

## 20/12/2026 · Thu gọn mobile/PWA và Trang chủ
- Rà source các thanh thao tác tiện ích, Thu chi, Bé, giấy tờ, quỹ, nợ, trả góp, liên hệ, đồ dùng, chuyến đi và đếm ngược. CompactAction dùng icon trên mobile, tên đầy đủ desktop, aria-label/title và vùng chạm 44px. Tìm/làm mới/PDF/tùy chỉnh yêu thích thu gọn; thao tác thêm mới/lưu/xác nhận vẫn giữ tên.
- HistoryControls dùng nút tìm icon dùng chung; sửa nhóm nút toolbar và quỹ để nút refresh không chiếm nửa hàng. Thu chi giữ bộ lọc danh mục/ghi chú/ngày, tìm bằng icon và đặt lại bằng Tháng này.
- HomeLayout mặc định ưu tiên Cần nhớ rồi các mục nhắc trước lịch/lối tắt, giữ tùy chỉnh đã lưu. Bản tin mobile mặc định thu gọn và bỏ danh sách sự kiện lặp với agenda. Hai danh sách agenda hiện 3 mục đầu trên mobile, Xem thêm/Thu gọn giữ mọi mục và thao tác; desktop vẫn đủ danh sách. Giữ lịch tháng trong khối thu/mở, lịch hôm nay, thời tiết và lối tắt.
- Chuyển động nhẹ khi mở nội dung và nhấn nút, tôn trọng prefers-reduced-motion. TypeScript/build PWA cuối đạt (130 mục precache), cảnh báo chunk trên 500 kB còn. Rà bằng source, không dùng tài khoản/dữ liệu thật, không chạy test/lint hoặc tuyên bố đã UAT điện thoại.

## 20/12/2026 · Chống tràn ghi chú và video mobile
- BookView.vue đặt các đoạn ngày/người ghi/ghi chú vào cột nội dung, min-width:0 và overflow-wrap:anywhere để chuỗi dài không chiếm cột tác vụ hoặc đẩy rộng trang. Giữ toàn bộ nội dung ghi chú.
- ChildrenView.vue giới hạn cả ảnh/video đã lưu trong form sửa bằng chiều rộng ô và chiều cao 150px, object-fit:contain. Video giữ controls/playsinline, gỡ tệp như trước.
- TypeScript/build PWA thành công, còn cảnh báo chunk trên 500 kB. Không chạy test/lint, chưa nghiệm thu hiển thị trên điện thoại thật.

## 20/12/2026 · Nhập giọng nói một chạm
- VoiceEntry.vue thay nút chữ và nút Bật micro riêng bằng một icon micro 44px có nhãn trợ năng. Chạm gọi nhận dạng trực tiếp trong user gesture; khi đang nghe icon đổi thành Dừng, vẫn có đóng/hủy và đọc lại.
- continuous=false, tự stop khi speechend hoặc kết quả final, giữ chờ kết quả cuối tối đa 5 giây và giới hạn phiên 20 giây. Giữ xem trước/Điền vào giao dịch, không tự lưu tiền; fallback bàn phím và thông báo quyền/mạng còn giữ.
- TypeScript/build PWA thành công, còn cảnh báo chunk trên 500 kB. Không chạy test/lint, chưa kiểm micro thực tế trên Android/iOS.

## 20/12/2026 · Nút thêm Thu chi trên mobile
- SideNavigation thay nút Thêm nhanh ở thanh dưới thành Thêm thu chi, dùng icon ví. Menu desktop và nút Thêm sự kiện ở Trang chủ giữ luồng lịch hiện có.
- CalendarShell điều hướng qua shellHistory tới finance, truyền yêu cầu mở form một lần. BookView đợi sổ tải xong rồi mở Ghi nhanh; không mở lại khi Back hoặc khi tải dữ liệu lần sau, không ghi đè form đang mở. Sổ tắt/chưa có ví có hướng dẫn thiết lập. Chỉ cá nhân/hộ có quyền ghi, không tạo Thu chi đại gia đình hoặc cấp quyền viewer.
- TypeScript và build PWA thành công, còn cảnh báo chunk trên 500 kB. Không chạy test/lint, chưa nghiệm thu thao tác trên thiết bị.

## 20/12/2026 · Hiếu hỉ dùng danh mục Thu chi
- Theo yêu cầu thay thế, bỏ toàn bộ phần sổ hiếu hỉ độc lập đang làm; không còn controller/service/view/route/bảng hiếu hỉ riêng.
- Categories đã có danh mục chi Hiếu hỉ cho sổ mới. Migration 000048 chỉ bổ sung cho sổ cũ chưa có Hiếu hỉ/Hiếu hỷ; giữ danh mục đã ẩn, không sửa hoặc phân loại lại giao dịch cũ. Đã áp dụng riêng migration này trên local, không seed/reset.
- BookView/ledger/Report thêm VSelect danh mục và tìm ghi chú, kết hợp khoảng ngày, phân trang server và xuất CSV/XLSX. Danh mục đã ẩn vẫn tìm lịch sử được; ID ngoài Book trả 404. Tổng quan/breakdown theo bộ lọc, số dư ví/ngân sách vẫn toàn sổ và UI có chú thích.
- PHP syntax, TypeScript và build PWA đạt (128 mục precache). Vite còn cảnh báo chunk trên 500 kB. Không chạy test/lint theo yêu cầu hiện hành, chưa nghiệm thu mobile/thiết bị.

## 20/12/2026 · Sửa nguồn giá và mở rộng Bộ tính toán
- Xác nhận DuLieu.dev trả 503, không tiếp tục gọi từ MarketBoard/PriceChart. Thêm MarketFeed/MarketController và GET market/{product} theo mẫu API Laravel hiện có. Nguồn vàng Vang.today, cà phê Giacaphe theo tỉnh, xăng Webgia/Petrolimex; URL cố định, cache public server, private no-store trên API.
- Chẩn đoán thực tế provider bằng nguồn công khai chỉ xuất metadata. Vàng có 30 mốc, cà phê 21 mốc/3 tỉnh (Gia Lai, Lâm Đồng, Đắk Nông), xăng 12 dòng/6 sản phẩm/2 vùng. Đắk Lắk phụ thuộc JavaScript nên để thiếu dữ liệu, không nội suy. Lịch sử xăng từ liên kết nguồn hiện không đọc được, chỉ giữ các mốc quan sát thực trong cache.
- marketFeed.ts thay luồng gọi nguồn ngoài trực tiếp và priceHistory.ts bỏ tải hàng chục nghìn dòng. Biểu đồ giữ ngày nguồn, nhóm theo ngày/tháng/năm trên dữ liệu thật, ghi rõ khoảng có dữ liệu và bản cache cũ. Chi tiết ở docs/MARKET_DATA.md.
- Calculators.vue làm gọn theo nhóm, chọn thẻ desktop/VSelect mobile, kết quả bên cạnh hoặc bên dưới. Giữ tiết kiệm/vay/chia chi phí, thêm BHTN, BHXH một lần, mục tiêu tiết kiệm, giảm giá liên tiếp, so đơn giá và tiền xăng chuyến đi.
- benefits.ts đối chiếu Luật Việc làm 2025, lương tối thiểu 2026 và Luật BHXH 2024. BHXH dùng bình quân đã điều chỉnh do người dùng nhập, thời gian dưới một năm cần tổng thực đóng quỹ hưu trí/tử tuất. Không kết luận quyền hưởng. lifeCalculators.ts xử lý đầu vào, không lưu/gửi form hoặc ghi thu chi. Chi tiết ở docs/CALCULATORS.md.
- Route mới đã được Laravel nhận, PHP syntax, TypeScript và build PWA cuối thành công. Vite còn cảnh báo chunk trên 500 kB. Không chạy suite test/lint hoặc dùng dữ liệu cá nhân. Chưa nghiệm thu UI/thiết bị thật. Không thêm migration.

## 20/12/2026 · Three.js và nguồn nội dung độc lập
- Thêm three/@types 0.187.0, package-lock cập nhật. ListenPlayer tải động RelaxScene/RelaxSceneCanvas chỉ trong tab Thư giãn đang mở. Ba cảnh Chiều bên hồ, Đêm mưa ấm, Sớm trong rừng, vuốt/keyboard đổi góc, mở rộng, bật/tắt và tùy chọn thiết bị theo auth ID.
- Dựng hình học tự host, không asset mô hình hoặc dịch vụ ngoài. Giới hạn animation 24 fps/pixel ratio 1.5, không shadow/postprocessing, dừng khi ẩn trang hoặc ngoài vùng nhìn, dispose khi rời/đóng. Reduced motion dùng cảnh tĩnh, fallback khi lỗi WebGL. Không tác động player/âm lượng.
- Nguồn recipe độc lập Vietnamese Food API gồm 69 mục tại commit đã ghi trong docs/CONTENT_SOURCES.md. Chuẩn hóa công thức/ghi công MIT, render đủ bước trong MealIdeas và LifeTips. Nguồn chạy độc lập, hiện phần đã tải trước, Wiki lỗi không làm mất kết quả; catalogue bộ nhớ 15 phút và có làm mới.
- reader/openBooks.ts thêm 21 đầu sách Khu đọc mở, lọc trùng, lấy TXT trực tiếp từ repo nguồn, chia phần dài theo đoạn, giữ ba cuốn trong bộ nhớ. Có bộ lọc nguồn trong tủ truyện, giữ tiến độ. Đã truy cập TXT Số đỏ, Đoạn tuyệt, Sống mòn, chưa duyệt hết các cuốn.
- Giấy phép ở frontend/public/licenses và docs/CONTENT_SOURCES.md. Chưa dùng API công thức phải trả tiền hoặc thêm nguồn truyện chưa rõ quyền tích hợp. Không thay DB trong lượt này.
- Không chạy test/lint, không phát âm thanh/đăng bài thử. Chưa nghiệm thu hình ảnh WebGL, FPS, pin hoặc thiết bị thật.
- TypeScript và build PWA cuối thành công. Precache khoảng 4.87 MB, tăng khoảng 0.56 MB so với trước cảnh 3D. Vite còn cảnh báo chunk trên 500 kB. Không tuyên bố đã đo hiệu năng thiết bị.

## 20/12/2026 · Truyện, thực đơn và Góc chia sẻ
- reader/indexedBooks.ts thêm 23 đầu tiểu thuyết tiếng Việt, gồm Đông Chu liệt quốc, Ngọc lê hồn, Tuyết hồng lệ sử và 20 tác phẩm Hồ Biểu Chánh. Root ID đã đối chiếu danh mục Wikisource; mục lục/chapter ID lấy theo thứ tự nguồn khi mở, dùng lại trong bộ nhớ. Giữ dấu đọc theo root/chương, không đánh dấu sách nguyên bản thành bản kể lại.
- API Wikisource trả 429 trong đợt đối chiếu chương, đã dừng quét. Chưa xác nhận nội dung từng chương mới. UI xử lý giới hạn lượt rõ ràng, không tự retry.
- Bếp tạm ẩn trong sidebar, Tiện ích và shortcut; URL kitchen quay về màn được phép. Giữ source/API/dữ liệu.
- daily/MealIdeas.vue và mealRecipes.ts thêm Hôm nay ăn gì trong Tiện ích cho mọi không gian. Ba nhóm món chính/canh/rau, đổi món, nguyên liệu/cách nấu, 12 công thức tiếng Việt biên soạn sẵn, tìm kiếm/nhóm/phân trang 12 món. Dùng lại WikiRecipe và mở rộng catalogue qua MediaWiki namespace Nấu ăn, tối đa 1500 mục bổ sung. Nguồn lỗi vẫn dùng món có sẵn, catalogue giữ trong bộ nhớ.
- Góc chia sẻ có bài của tôi, lọc tác giả/tìm kiếm, tạo/sửa/xóa mềm bài, phản hồi/xóa phản hồi và phân trang. Mỗi bài chọn một đại gia đình theo quyết định người dùng. Không tự sao chép nhật ký bé, không mở quyền tài chính/hộ khác, chưa có tệp hoặc Push.
- Migration 000047 đã áp dụng riêng trên local, tạo hai bảng mới trống; không seed hoặc ghi đè dữ liệu. docs/FAMILY_POSTS.md mô tả quyền, DTO và giới hạn nghiệm thu. Mọi vai trò còn membership được đăng/phản hồi trong module mới; viewer module cũ không đổi.
- docs/THREEJS_REVIEW.md đánh giá các vị trí ứng dụng, ưu tiên cảnh tùy chọn ở Nghe & thư giãn. Chưa cài Three.js.
- Không chạy suite test/lint, không đăng/gửi thử thay người dùng. Cú pháp PHP, TypeScript và build PWA cuối thành công, Vite còn cảnh báo chunk trên 500 kB. Chưa nghiệm thu chéo tenant/PWA trên thiết bị cho module mới.

## 20/12/2026 · Giảm chờ biểu đồ giá
- PriceChart.vue và daily/priceHistory.ts — hiện dữ liệu từng đợt, không đợi toàn bộ lịch sử. Đổi vùng/loại cùng sản phẩm lọc tại client, không phát request mới.
- Chế độ tháng lấy 12 cửa sổ tháng và năm lấy 5 cửa sổ năm, tối đa 300 dòng/cửa sổ thay tải tới 25.000 dòng. Chạy tối đa 3 request đồng thời, timeout 12 giây/request, dừng xếp request mới khi đóng hoặc đổi chế độ.
- Dùng lại request đang chạy và giữ tối đa 48 cửa sổ giá công khai trong bộ nhớ 10 phút. Không ghi localStorage/IndexedDB/service worker. Giữ ngày gốc, nguồn, đơn vị và giá cuối kỳ có dữ liệu. Thử lại làm mới, lỗi một phần vẫn giữ phần đã tải.
- Không chạy test/lint theo yêu cầu. Chưa đo độ trễ thực tế trên điện thoại hoặc bảo đảm tốc độ nguồn bên ngoài.
- TypeScript và build PWA thành công. Vite còn cảnh báo chunk trên 500 kB.

## 20/12/2026 · Chi tiết diễn biến bóng đá
- FootballBoard.vue bỏ dòng nguồn/giờ lấy dữ liệu khỏi danh sách, thay so sánh thứ hạng trong dialog bằng tab Ghi bàn và Cầu thủ. Tải diễn biến khi mở, hủy request khi đóng/đổi trận, có thử lại.
- FootballFeed và FootballController thêm GET football/{league}/matches/{match}, vẫn trong middleware auth và throttle. URL nguồn phải resolve từ trận có trong feed của giải, chỉ HTTPS cố định, không theo redirect. Cache dữ liệu nguồn 180 giây, API private no-store.
- Diễn biến có người ghi bàn, phút và kiến tạo theo nguồn, đội hình xuất phát theo hai đội. Nguồn Bóng đá 24h không có điểm cầu thủ, giữ rating=null và báo thiếu dữ liệu. Endpoint FotMob tham khảo trả 403, không tích hợp hoặc tự tạo điểm.
- PHP syntax và TypeScript đạt. Không chạy test/lint hoặc gửi thông báo, chưa nghiệm thu điện thoại.

## 20/12/2026 · Sửa bố cục trình đọc mobile
- StoryReader.vue và theme.css — tách giới hạn dialog thông thường khỏi trình đọc toàn màn hình. Bám vùng nhìn khi bàn phím mở, giữ safe area. Tìm kiếm/thể loại/phân trang cố định ngoài danh sách cuộn.
- Mobile dùng VSelect thể loại, tránh hàng thể loại bị cắt và thanh cuộn ngang. Thu gọn nút thanh đọc bằng icon, co hàng chọn chương trên máy nhỏ.
- Chưa nghiệm thu trên điện thoại thật. Không chạy test/lint theo yêu cầu hiện hành.
- Typecheck và build PWA thành công. Vite còn cảnh báo chunk trên 500 kB.

## 20/12/2026 · Đọc truyện, nhật ký, giọng nói và tiện ích
- reader/library.ts, retellings.ts, StoryReader.vue — bổ sung 7 tác phẩm Wikisource và 4 bản kể lại rút gọn bằng tiếng Việt, lọc Nước ngoài, nhớ chương, tua và đọc tập trung.
- children/ChildrenView.vue, JournalMedia.vue — thu gọn lọc và nút mobile, lưới ảnh theo số lượng, bỏ ép zoom lúc mở.
- finance/VoiceEntry.vue, spokenEntry.ts — Dừng chờ nhận dạng trả chữ, giữ bản tạm và hỗ trợ nhập qua bàn phím. Không tự lưu giao dịch.
- FootballFeed.php, FootballBoard.vue, docs/API.md — chi tiết lịch đấu và kết quả, so sánh BXH khi có dữ liệu.
- DailyTools.vue, MarketBoard.vue, PriceChart.vue — giá cuối kỳ có dữ liệu từ DuLieu.dev theo ngày/tháng/năm, SJC bán DOJI, cà phê theo vùng và nhiên liệu theo loại/vùng.
- InstallGuide.vue dùng chung trong InstallPrompt.vue, DeviceSettings.vue, LifeTips.vue. Minh họa cài app theo ba bước.
- npm.cmd run typecheck và build thành công, Vite cảnh báo chunk trên 500 kB. SW công khai khớp local. Không test/lint, chưa nghiệm thu thiết bị, không thay DB hay triển khai production.

## 20/12/2026 · Mở rộng Đọc truyện

Tăng từ 20 lên 92 tác phẩm. Thêm 33 truyện thiếu nhi Global African Storybook, 21 truyện dân gian, 16 truyện ngắn và 2 truyện dài trên Wikisource. Chia 12 mục/trang. Đã đối chiếu tệp nguồn tiếng Việt, danh mục giấy phép, một số ảnh và chương. Typecheck và build PWA đạt, còn cảnh báo chunk trên 500 kB. Service worker tunnel khớp local. Chưa chạy test/lint, chưa duyệt từng tranh hoặc chương trên thiết bị.

## 20/12/2026 · Mẹo vặt trực tuyến

Đã bổ sung VnExpress và Báo Thanh Niên qua RSS, API Wikibooks tiếng Việt trả 119 mục khi tra cứu. Có bộ lọc nguồn, ngày đăng và liên kết bài gốc, xem công thức trong app, giữ 40 mục cũ. Đã kiểm tra nguồn công khai, typecheck và build PWA đạt sau khi sửa phân biệt kiểu dữ liệu, vẫn có cảnh báo chunk trên 500 kB. Service worker tunnel khớp local. Không chạy test/lint, chưa xác nhận luồng RSS qua phiên đăng nhập hoặc trên điện thoại.

## 20/12/2026 · Mẹo vặt

Thêm 40 mục trong 8 chủ đề, gồm 5 công thức cho 2 người. Có mẹo theo ngày Việt Nam, tìm không dấu theo nội dung và nguyên liệu, lọc chủ đề, lưu trên thiết bị và phân trang 8 mục. Không thay đổi API hoặc DB. Typecheck và build PWA đạt, còn cảnh báo chunk trên 500 kB. Service worker trên tunnel khớp local. Chưa chạy test/lint hoặc nghiệm thu thiết bị.

## 20/12/2026 · Đọc truyện

Tủ truyện gồm 20 tác phẩm tiếng Việt, trong đó Tắt đèn có 27 chương. Tìm theo tên/tác giả không dấu, lọc thể loại, đọc tiếp, chọn phông, cỡ, giãn dòng, 4 nền và tốc độ cuộn. Cần mạng khi mở văn bản. Đã đối chiếu danh mục và một số trang trên Wikisource. Typecheck và build PWA đạt, còn cảnh báo chunk trên 500 kB. Service worker tunnel trùng local. Chưa rà từng trang, chưa chạy test/lint hoặc nghiệm thu trên thiết bị.

## 20/12/2026 · Cá nhân hóa, bản tin sáng và nhập giọng nói

Nâng cấp từ tùy chỉnh lối tắt lên sắp xếp, ẩn và đặt lại 9 khối Trang chủ. Thêm bản tin trong app dùng lịch và thời tiết sẵn có, không phát Push mới. Ghi nhanh có nhận dạng tiếng Việt theo yêu cầu, xem trước, điền và tận dụng gợi ý danh mục chi. Không lưu audio, không sửa luồng ghi sổ hay DB. Typecheck và build đạt, còn cảnh báo chunk trên 500 kB. Người dùng tự kiểm thử, chưa nghiệm thu thiết bị.

## 20/12/2026 · Hiệu ứng lễ hội web và PWA

Đổi trang trí đầu trang sang cành thông và quả châu hoặc mai, đào và đèn lồng. Giảm tuyết và cánh hoa trên mobile, giữ hình tĩnh khi thiết bị yêu cầu giảm chuyển động. Thêm xem trước. Typecheck và build đạt, còn cảnh báo chunk trên 500 kB. Tunnel trả entry HTTP 200, service worker trùng local. Không chạy test/lint, chưa xác nhận giao diện trên thiết bị.

## 20/12/2026 · PWA không báo cập nhật

Router chia sẻ local trả 404 cho MP3 trong precache. Đã thêm audio/mpeg trong .local/share-runtime/router.php (ngoài Git). frontend/src/reminders/PwaStatus.vue kiểm tra khi trở lại app, nối mạng và mỗi 5 phút lúc hiển thị, chỉ reload khi xác nhận. PHP syntax, vue-tsc và build thành công, cảnh báo chunk >500 kB. 116/116 URL precache trả HEAD 200 ở cổng 18765. Qua tunnel, 8/8 MP3 trả GET 200 audio/mpeg, SW khớp local và entry index-CtcXqeeM.js. Chưa xác nhận trên điện thoại, không chạy suite/lint, chưa commit hoặc deploy.

## 20/12/2026 · Noel và Tết

Thêm frontend/src/calendar/HolidayEffects.vue, kết nối CalendarShell.vue và account/UserMenu.vue. Có công tắc, lịch tự động và hai chế độ thủ công, lưu riêng theo tài khoản trên thiết bị. Đã cập nhật HANDOVER.md.

vue-tsc và build PWA local thành công. Trang cổng 18765 và SW cùng tham chiếu index-Bz6jolFc.js. Vite còn cảnh báo chunk trên 500 kB. Chưa chạy test/lint, chưa xem trên máy thật, không commit hay deploy.

## 20/12/2026 · Thu chi và Nghe & thư giãn

- BookView.vue, BookEditor.vue, expenseSuggestion.ts thêm nhân bản và gợi ý danh mục chi theo ghi chú. Không đổi schema, API ghi hay quyền sổ.
- PodcastController.php, routes/api.php, listen/library.ts, ListenPlayer.vue thêm 5 kênh có tập tháng 12/2026 và ngày phát hành. ambient.ts, usePlayer.ts, sounds/ và vite.config.ts bổ sung 8 bản thu CC0, 4 bản phối. Cập nhật docs/API.md, HANDOVER.md.
- PHP syntax, vue-tsc và build local thành công sau sửa lỗi khai báo tab và kiểu bản phối. Vite cảnh báo chunk trên 500 kB. SW cổng 18765 có index-DMj2FJ-X.js và 8 MP3. Chưa kiểm thử thiết bị, không chạy test/lint, không commit hoặc triển khai production.

## 19/12/2026 · Đăng kiểm và lãi suất tiết kiệm

- Đã cập nhật frontend/src/calendar/utilityCatalog.ts, UtilityHub.vue, daily/DailyTools.vue và tools/ToolsView.vue. Thêm daily/VehicleInspection.vue và daily/DepositRates.vue. Không thay đổi API nội bộ, DB hoặc dữ liệu hộ.
- Đăng kiểm mở cổng chính thức trong khung, kèm liên kết dự phòng. Lãi suất tiền gửi VND có kỳ hạn, kênh, tìm ngân hàng, nguồn và ngày từng dòng, 8 dòng/trang, tính thử lãi đơn tại máy.
- vue-tsc và build PWA thành công, Vite cảnh báo chunk trên 500 kB. Cổng local 18765 và SW cùng tham chiếu index-DR_r540L.js, SW có cả hai module. Chưa chạy test/lint, chưa UAT thiết bị, không tra cứu xe thật, không commit hay deploy.

## 19/12/2026 · Nghe & thư giãn

Đã thêm Radio, Podcast, trộn âm thanh, trình phát thu nhỏ và hẹn giờ. File chính ở frontend/src/listen, Home.vue, calendar/CalendarShell.vue, UtilityHub.vue, utilityCatalog.ts, backend/routes/api.php và PodcastController.php. Cập nhật docs/API.md và HANDOVER.md. Không đổi DB.

PHP syntax, vue-tsc và build PWA local thành công, Vite cảnh báo chunk trên 500 kB. Cổng 18765 và SW cùng tham chiếu index-0W24pElH.js, SW có ListenPlayer. Không chạy test/lint, chưa nghe thử trên thiết bị, chưa commit hoặc triển khai production.

## 19/12/2026 · Nhật ký bé và Tiện ích

Đã thêm hàng đợi ảnh/video, nén ảnh tùy chọn, tiến trình, tạm dừng, bỏ và thử lại từng tệp. Video đến 100 MiB chia đoạn tối đa 4 MiB theo giới hạn PHP, tiếp tục khi còn mở biểu mẫu. Đã thêm kéo thả và nút chuyển vị trí trong Yêu thích. Cập nhật docs/API.md và HANDOVER.md.

PHP syntax 4 file, vue-tsc và build PWA local thành công. Vite cảnh báo chunk trên 500 kB. Trang local cổng 18765 và SW cùng tham chiếu index-Dg1i_Mn2.js. Không chạy test/lint, chưa nghiệm thu thiết bị, không triển khai production.

## 19/12/2026 — Đội yêu thích và sinh nhật
- FootballBoard, DailyTools, BirthdayCard, personalAlerts, CalendarShell, NoticePanel dùng API cá nhân. FootballFeed tách khỏi FootballController, thêm PersonalAlertController, Birthdays, PersonalAlerts, tích hợp Batch và Push. Đã cập nhật API, PUSH và DATABASE_DESIGN.
- PHP syntax, vue-tsc và build PWA đạt, Vite cảnh báo chunk trên 500 kB. Cổng local 18765 và SW cùng tham chiếu bản mới. Đã chạy riêng migration 000046 trên MySQL local theo xác nhận của người dùng, migrate:status báo Ran (batch 45). Chưa chạy test/lint, không gửi Push, chưa UAT thiết bị.

## 19/12/2026 — Tiện ích theo nhóm
- UtilityHub, utilityCatalog, DailyTools và CalendarShell dùng một lưới icon Material nền pastel, bỏ mô tả dài. Tìm không dấu theo tên, nhóm, từ khóa. Ghim tiện ích trong trình duyệt theo tài khoản, lọc theo không gian hiện hành. Giữ điều hướng và các dialog tra cứu cũ.
- npm.cmd run typecheck đạt. Chưa chạy test/lint, chưa nghiệm thu giao diện thiết bị, không đổi API hay DB.

## 19/12/2026 — Lịch thi đấu và logo CLB
- FootballController và routes/api.php thêm fixtures cho NHA, C1 và V.League. FootballBoard.vue và ClubLogo.vue hiển thị giờ Việt Nam và logo ở cả ba tab. Đối chiếu cấu trúc trang lịch và liên kết ảnh mẫu của từng giải. PHP syntax và npm.cmd run typecheck đạt. Chưa chạy test/lint hoặc kiểm tra trên thiết bị.

## 19/12/2026 — Bóng đá và chọn nguồn phạt nguội
- DailyTools, FineLookup giữ ThiThửLáiXe tại Tiện ích và Xe cộ, bỏ CheckPhatNguoi. Lưới 8 tiện ích, 4 cột trên màn hình nhỏ.
- FootballController, routes/api.php, FootballBoard.vue và docs/API.md bổ sung kết quả mới nhất theo ngày, xem thêm mỗi 10 trận và BXH NHA, C1, V.League. Không thay đổi DB. Đã đối chiếu cấu trúc 6 trang nguồn, kiểm tra cú pháp PHP và npm.cmd run typecheck đạt. Chưa chạy test/lint, chưa xác nhận giao diện trên thiết bị hoặc triển khai.

## 19/12/2026 — Dialog xác nhận và thử tra phạt nguội
- Đổi 35 lời gọi confirm trong 20 component sang shared/confirmation.ts và ConfirmationDialog.vue tại Home. Hủy khi đóng hoặc rời component, giữ nguyên điều kiện ghi và quyền API.
- DailyTools và ToolsView (Xe cộ) dùng FineLookup.vue với hai lựa chọn thử. ThiThuLaiXe nhúng khi bấm, kết quả chuyển trang. CheckPhatNguoi.vn mở ngoài, hiện chuyển sang PhatNguoi.ai. Không tự gửi biển số.
- npm.cmd run typecheck đạt. Chưa chạy test/lint, chưa tra biển số hay nghiệm thu trên thiết bị.

## Thu gọn tra cứu · 19/12/2026
- Thay đổi sau bản 8 mục. DailyTools, UtilityHub, CalendarShell và DateConverter gom chuyển ngày vào dialog dùng chung. OutageController, routes/api và OutageSchedule hiển thị lịch Gia Lai ngay trong app, nguồn tham khảo bên ngoài, không chuyển trang.
- Gỡ UI/API điện nước và đặt nhanh bảo dưỡng, giữ bảng đã migrate và chỉnh mốc ở ToolsView. Ẩn phạt nguội trên cả hai màn theo yêu cầu. Cập nhật docs/API và DATABASE_DESIGN.
- Cú pháp PHP, route:list, typecheck và build PWA đạt (95 mục, còn cảnh báo dung lượng). Không test/lint, chưa xác nhận trên máy thật hoặc kiểm thử đầu cuối API.

## Tiện ích → Tra cứu & đời sống · 19/12/2026
- UtilityHub, CalendarShell, frontend/src/daily (DailyTools, VehicleLookup, MarketBoard, MeterReadings), weather/api và WeatherCard, tools/ToolsView và vehicles. Web/PWA có phạt nguội, xăng dầu, cúp điện, vàng, cà phê, mưa, điện nước và bảo dưỡng. Không có tủ thuốc.
- Backend UtilityReadingController, ToolController, Maintenance, routes/api và routes/tools. Migration 000045 đã chạy riêng local. Cập nhật DATABASE_DESIGN và docs/API.
- PHP syntax, route:list, typecheck và build PWA đạt, 95 tệp precache. Vẫn cảnh báo chunk lớn. Không chạy test/lint, chưa UAT thiết bị, không gửi Push hoặc triển khai.

## Mở nhật ký từ thông báo và tra cứu tuổi 2.1 · 19/12/2026
- ChildNoticeController, routes/api.php, Push, sw.ts, Home và CalendarShell nối ID thông báo với ChildNoticeDialog. ChildNoticeList/NoticePanel mở tại chỗ, childNotices cập nhật số chưa đọc. ChildrenView dùng chung JournalMedia. Không đổi phạm vi chia sẻ hoặc schema.
- ZodiacView, annualSources và yearReading bổ sung góc đọc vui 12 tuổi năm 2026, chọn năm sinh nhanh, đối chiếu ngũ hành và mở lịch theo tháng âm. Xem docs/ALMANAC.md và docs/CHILD_NOTIFICATIONS.md.
- PHP syntax 3 file, typecheck và build PWA đạt (89 mục precache, còn cảnh báo chunk trên 500 kB). Không test/lint, không gửi Push hay triển khai.

## Lịch hộ kèm sự kiện đại gia đình · 19/12/2026
- Bản cuối đã build web/PWA85precache sau căn nhãn nguồn chống tràn mobile; TypeScript/PHP syntax đạt. Không test/lint/thiết bị hoặc Push thật.
- CalendarScope thêm readableEvents chỉ cho household include family auth còn membership; events() giữ strict cho ghi. CalendarController index DTOsource/aggregated, readonly khi xem kèm, lấy nhãn family batch theo quyền hiện tại. Không hộ khác/personal/finance, không nâng quyền chủ hộ sang family.
- Home Cần nhớ/30ngày tới/Lịch có source tag và VSelect mặc định kèm family, nhớ boolean trên thiết bị; useEvents một watcher/date/filter, dedupe ID. Mở lịch gốc chuyển scope hiện có, mark gọi reminder gốc (auth riêng). Inbox hộ luôn kèm family có quyền mặc định và nhãn nguồn, độc lập view để chạm Push không bị giấu; không thay Batch/Push/event IDs hoặc tạo thông báo trùng.
- File: CalendarScope/CalendarController/InboxController, events/CalendarShell/shell.css, inbox DTO/NoticePanel; AGENTS và docs/COMBINED_CALENDAR/CALENDAR/API. Không migration hoặc dữ liệu thật.
- Syntax PHP3file, TypeScript, build frontend/PWA85precache đạt; main583.70KB/PDF865.90KB còn cảnh báo. Không test/lint/UAT/thiết bị/worker/Push thật, không commit/deploy. Cần user kiểm cross-family/viewer/revoke, nhãn/filter/scope gốc và state/delivery không trùng; giữ source trước đó.


## Hiện chi tiết Push được xác nhận · 19/12/2026
- vue-tsc, cú pháp Push.php và build frontend/PWA85precache thành công (main581.90KB/PDF865.90KB, cảnh báo chunk>500KB còn). Không test/lint, không phát thông báo thử hoặc kiểm điện thoại thật. Video chỉ dùng đối chiếu lỗi loading trước sửa.
- User chọn luôn hiện tiêu đề sự kiện/nhật ký, tên bé và ngày. Push.php resolve recipient theo fingerprint endpoint đang được đăng ký/active, rồi Inbox::entries hoặc ChildNotices::visible kiểm quyền/read/trạng thái trước tạo title/body. Lịch và mùng1 có ngày sự kiện/ngày giờ nhắc; Bé có tên/tiêu đề/ngày, không note/số đo/media. Không đổi signature public send hoặc luồng retry/dedup.
- sw.ts hiển thị trường chi tiết bounded, logo/tag/action giữ, fallback payload cũ. Home.vue giữ bố cục restore ổn định theo video như mục bên dưới. AGENTS và tài liệu Push/Bé/âm lịch ghi quyết định mới thay quy ước ẩn nội dung trước đây. Không migration, env, worker/gửi thử/DB thật.


## Giữ ổn định loading khôi phục phiên · 19/12/2026
- Đối chiếu clip người dùng: khoảng1,5–2giây cùng indicator bị đổi vị trí khi /me đã gán profile nhưng account.load còn đợi details. Home.vue trước đó ẩn login-head và bỏ compact quá sớm. Giữ cả header/compact theo restoring cho tới khi /me và details hoàn tất, rồi chuyển shell một lần; không bỏ kiểm quyền hoặc thêm cache/session giả.
- Chỉ sửa Home.vue và tài liệu; chưa chạy test/lint hoặc nghiệm thu thiết bị theo yêu cầu. Video là bằng chứng trạng thái trước sửa, không phải kiểm thử bản mới. Không đọc/ghi DB người dùng hoặc gửi Push.


## Thu chi mobile và lọc/phân trang giao dịch · 18/12/2026
- BookView: mobile ưu tiên Ghi nhanh, menu Quản lý gom chức năng owner; tổng quan gọn, ví/ngân sách/biểu đồ/định kỳ thu-mở, chart chỉ mount khi mở. Desktop giữ hai cột và các khối mở; cảnh báo vượt ngân sách hiện ngay summary.
- Đưa bộ lọc DateField từ/đến vào đầu giao dịch, chặn trống/ngược, Tìm giao dịch/Tháng này, áp dụng về trang1. Giữ Report API và20mục/trang server; pager trên/dưới, vị trí mục/tổng, cuộn lên danh sách khi chuyển trang. ledger.ts nạp lại trang cuối khi trang vượt phạm vi sau thay đổi dữ liệu. Không đổi quy tắc tiền hoặc request tài chính ghi hiện có.
- Sửa/xóa giao dịch là icon44px bên phải, giữ Người ghi/ghi chú đầy đủ; menu xuất CSV/XLSX và chuyển gợi ý danh mục vào quản lý, giữ mọi chức năng/quyền. File: frontend/src/finance/BookView.vue, ledger.ts; docs/FINANCE_MOBILE.md.
- vue-tsc và build web/PWA85precache thành công; main581.88KB/PDF865.90KB còn cảnh báo kích thước. Không test/lint/E2E/UAT thiết bị hoặc truy cập dữ liệu thật, không đổi backend/DB/commit/deploy. Giữ thay đổi nhiệm vụ trước.


## Push mùng 1/rằm · 18/12/2026
- Bản cuối: vue-tsc và PHP syntax đạt; build frontend/PWA85precache thành công, main581.86KB/PDF865.90KB (còn cảnh báo chunk>500KB). API trả push_ready để báo thiếu cấu hình/heartbeat; không chạy worker/gửi thử hoặc nghiệm thu thiết bị.
- Migration000044 settings+event mapping đã áp dụng local. LunarReminders dùng bảng Recurrence cũ, tự sinh event personal ngày âm1/15 trong60ngày, cả tháng nhuận; user active, unique occurrence, cleanup30d. Batch sync trước candidate, giữ Inbox/delivery/worker cũ, payloadkind lunar không dữ liệu riêng. Tắt/đổi cấu hình hủy các autoevent/state/jobs, không sự kiện tự tạo. Không chạy worker/gửi thử/tạo cấu hình thật.
- GET/PUT me/lunar-reminders self-only/version/transaction; default3ngày08:00,0–30 và giờ, server-ready bool. Front đồng bộ tài khoản, nhập local cũ một lần giữ opt-out, dedupe GET/focus, lỗi không báo lưu thành công. Xem ngày có giờ/lưu trạng thái/cảnh báo chưa kích hoạt; chỉnh grid tránh lệch select.
- Inbox mọi scope thêm duy nhất autoevent của auth, đánh dấu personal_lunar; calendar chặn sửa autoevent. Không lộ personal events khác/tài chính sang hộ/family. Cần cập nhật/mở app mới một lần và thiết bị opt-in mới nhận nền, không khẳng định điện thoại đã nhận.
- File: migration000044, LunarReminders/LunarReminderController, Batch/Push/InboxController/CalendarController/routes, lunarObservances/DayView/almanac.css/CalendarShell/inbox/NoticePanel/SW. Tài liệu LUNAR_PUSH/CALENDAR/PUSH/API/DB.
- TypeScript/cú pháp PHP/routes và build đầu85precache đạt (main581.79KB/PDF865.90KB; cảnh báo chunk>500KB). Không test/lint/thiết bị/hosting hoặc dữ liệu thật, giữ thay đổi trước, không commit/deploy. Cần UAT ngày0/3/30, UTC+7/tháng nhuận/cuối2099, hai tài khoản/máy/stale/offline/disable và dedup/read/closed PWA.


## Người ghi thu chi, thông báo Bé và rà nhắc âm lịch · 18/12/2026
- Report joins tên user qua transactions.created_by đã có, trong Book đã kiểm quyền; DTO thêm created_by_name, giao dịch hiện Người ghi (Bạn/tên người khác), CSV/XLSX thêm cột tên có safe escaping. Giữ tác giả gốc khi sửa, khoản định kỳ ghi theo người tạo quy tắc; không đổi số tiền/tổng/ví/quyền hoặc expose liên hệ.
- Migration000043 notice/delivery riêng đã áp dụng local. ChildController tạo notice chỉ record mới có family-share, loại actor/account xóa mềm; không notify sửa/media/hồi tố share. ChildNotices kiểm quyền hiện hành feed/queue/send, Batch CLI cũ xử lý tối đa5job, retry/dedup/TTL24h/retention30d. Push chung không tên/nội dung, không HTTP gửi thật. Không tạo bản ghi/gửi thử/chạy worker.
- Feed nhật ký global theo recipient còn quyền,12/trang/đã đọc/badge, focus/visible60s. Mở đại gia đình qua account.select rồi xem hồ sơ/nhật ký. Bỏ chặn nhầm children ở shellHistory group. File chính: Report/ledger/BookView, ChildNotices/ChildNoticeController/ChildController, migration/routes, Push/Batch/SW, childNotices/ChildNoticeList/NoticePanel/CalendarShell.
- Rằm/mùng1: xác nhận code local mặc định3ngày0–30/kỳ gần nhất/cả tháng nhuận; không Push nền, lưu thiết bị. Sửa DayView computed không tự đổi ngày; useVietnamToday và Shell refresh mỗi phút/focus/visibility, không đổi thuật toán lịch.
- Cú pháp PHP7file + migration, vue-tsc, route:list và build PWA85precache đạt (main580.03KB, PDF865.90KB; cảnh báo chunk>500KB). Không chạy test/lint theo yêu cầu, không UAT/thiết bị/SQL tài chính thật. Chưa nghiệm thu chéo tenant/delivery/ngày đổi thực tế. Tài liệu CHILD_NOTIFICATIONS/CHILDREN/PUSH/CALENDAR/API/DB đã cập nhật; giữ thay đổi trước, không commit/deploy.


## Nhắc giấy tờ và PDF nhật ký bé · 18/12/2026
- Bản cuối đã build frontend/PWA thành công85precache sau chỉnh toolbar và kiểm quyền/version; migration000042 và routes mới đã xác nhận local. TypeScript/cú pháp PHP đạt; chưa kiểm tương tác/PDF/thiết bị theo yêu cầu không chạy test/lint.
- Tiện ích/menu thêm Giấy tờ & hạn nhắc cho personal/household; danh sách thẻ/list, tìm tên/lọc loại/hạn,12mục/trang, form DateField/VSelect/VDialog. Owner/member theo creator, viewer chỉ đọc. Mặc định30/7/0ngày08:00, chọn tối đa8mốc0–30 và giờ15phút, tắt bằng bỏ hết mốc. Dùng event/Inbox/Push hiện có; Calendar chặn sửa event quản lý, nhưng vẫn cho hoàn thành/hoãn từng mốc. Transaction/version/lock, sửa ghi chú giữ state, đổi lịch reset, xóa có confirm/cascade.
- Migration000042 hai bảng mới đã áp dụng local, không sửa registry/seed/reset hoặc tạo giấy tờ thật. API/ERD tại docs/DOCUMENTS.md và DATABASE_DESIGN.md.
- Bé có Xuất nhật ký PDF theo năm/khoảng ngày, kèm ảnh tùy chọn, chronological/months/bìa/trang A4 và font Be Vietnam Pro. Video chỉ số lượng. API export dùng readable hiện có/no-store; mỗi ảnh private kiểm quyền, kiểm lại quyền/version sau dàn trang. pdfmake0.3.16 lazy-load/self-host, font TTF+OFL public; ảnh/blob chỉ RAM, tải/mở-in/share tùy thiết bị. Tối đa600nhật ký/200ảnh, không âm thầm bỏ bớt. Xem docs/JOURNAL_PDF.md.
- File chính: DocumentDeadlineController, migration000042, routes/api/children, CalendarController/ChildController, DocumentView, CalendarShell/UtilityHub/SideNavigation/shellHistory, ChildrenView/JournalExportDialog/journalPdf, package/lock và public/fonts/pdf.
- Cú pháp PHP6file, vue-tsc, route:list và build frontend/PWA đã qua ở bản đầu (85precache, engine PDF riêng865.90KB, main575.87KB; cảnh báo chunk>500KB). Không chạy test/lint, không gửi Push/thao tác dữ liệu thật hoặc render PDF mẫu, chưa UAT layout/thiết bị/hosting/quyền chéo tenant. Không commit/deploy.


### Căn thanh tìm kiếm Tiết kiệm · 18/12/2026
- Build frontend/PWA thành công79precache; còn cảnh báo chunk chính >500KB.
- SavingsView gom ô tìm và nút icon kính lúp thành một hàng; Tạo quỹ/Làm mới cùng chiều cao44px, có icon và chia đều hai cột mobile. Desktop cùng một hàng, CSS chỉ phạm vi tiết kiệm, không đổi UtilityToolbar dùng chung. Viewer chỉ có Làm mới dùng hết hàng tác vụ.
- TypeScript đạt; không chạy test/lint/UAT thiết bị. Không đổi API, quyền hoặc nghiệp vụ tiền.


### Thu/mở nhật ký bé · 18/12/2026
- Build frontend/PWA thành công79precache; cảnh báo chunk chính >500KB còn.
- ChildrenView thay ký tự mũi tên bằng icon mdiChevronDown trong nền tròn xanh nhạt, có hover/focus và xoay220ms. Dùng button với aria-expanded/controls và VExpandTransition để mở lẫn đóng đều chuyển chiều cao nhẹ; vẫn chỉ nạp media khi mở, giữ sửa/xóa bên ngoài. Tôn trọng prefers-reduced-motion.
- TypeScript đã qua; không chạy test/lint hoặc UAT thiết bị theo yêu cầu. Không đổi nghiệp vụ/API/dữ liệu.


### Popup cập nhật PWA · 18/12/2026
- vue-tsc và build frontend/PWA thành công (79 mục precache); còn cảnh báo chunk chính >500KB.
- PwaStatus trước đây đặt section trực tiếp trong VDialog nên chỉ có lớp phủ, thiếu nền hộp thoại. Thay bằng VCard/VCardText/VCardActions import tường minh, nền trắng, chữ theme, khoảng đệm và nhóm nút gọn; tiêu đề liên kết aria, có cuộn khi vùng nhìn nhỏ. Giữ cập nhật chỉ khi người dùng xác nhận.
- Không chạy test/lint hoặc nghiệm thu thiết bị theo yêu cầu; không đổi Service Worker/cache/DB hay tự cập nhật phiên người dùng.


## Xóa mềm tài khoản và liên kết bé với viewer · 18/12/2026
- FamilyAccounts có hai mục đang hoạt động/đã xóa, menu xóa mềm/khôi phục và AccountStateDialog xác nhận tên + mật khẩu admin. API state dùng quyền/revision/transaction/rate limit; chặn self/owner/delegated-admin vượt cấp, restore chỉ family đã xóa. Giữ dữ liệu, share, membership và định danh; chặn login/phiên cũ bằng trạng thái DB + epoch; xóa session/subscription, Batch bỏ qua tài khoản đã xóa.
- Migration000041 additive đã chạy local. Không thay bản ghi tài khoản/hồ sơ thật, không seed/reset; giữ thay đổi workspace trước đó.
- Children trước đây loại target viewer ở danh sách và ghi; đã nhận viewer cùng không gian, giữ actor owner/member, unique link và quyền chỉ xem. Có tìm không dấu/tên đăng nhập; không tự liên kết theo tên.
- File: migration000041, AccountController, FamilyAccountController, FamilyMemberAccountController, RequirePasswordChange, ManagedAccount, Batch, routes/api, FamilyAccounts.vue, AccountStateDialog.vue, ChildrenView.vue, ChildController và tài liệu API/DB/FAMILY_ACCOUNTS/CHILDREN.
- PHP8.3.30/Composer2.9.4/Node/Laragon/MySQL sẵn có; syntax9file, vue-tsc, route:list và build PWA79precache đạt (chunk chính575.40KB còn cảnh báo kích thước). Không chạy test/lint, không thao tác dữ liệu thật hoặc Push; chưa nghiệm thu chéo tenant/session/thiết bị. Không commit/deploy.


## Avatar menu: căn ảnh trong khung tròn · 17/12/2026
- Avatar UserMenu dùng class chung nhưng ảnh chỉ có style scoped ở ProfileForm, nên kích thước intrinsic/overflow lệch trong trigger. Cắt ảnh theo khung tròn, width/height100%, object-fit cover; áp dụng cả trigger và dropdown, giữ avatar chữ cái.
- Không chạy build/test theo lựa chọn tự review. File shell.css, trạng thái/bàn giao.

## Quỹ tiết kiệm: gom hàng nút trong thẻ · 17/12/2026
- Các action trong savings card gom thành cụm có divider, hàng đầu góp/rút + lịch sử, hàng quản lý sát nhau; giảm padding/chiều cao nút, bỏ margin mặc định dồn khoảng trắng.
- Chỉ CSS, không chạy build/test theo yêu cầu người dùng tự review. File SavingsView.vue và trạng thái/bàn giao.

## Đồng nhất chiều cao VSelect và DateField · 17/12/2026
- Rà CSS phát hiện override VSelect nhật ký xe52px trong khi các trường form mặc định comfortable56px; utility filters compact44px. Đưa chuẩn vào theme: density default/comfortable56px, compact44px cho field và input. Bỏ override52px riêng xe; giữ ngoại lệ compact ở toolbar, avatar/profile compact40px có selector riêng.
- DateField bỏ mb-3 cục bộ gây khoảng dư khác các field cùng grid; gap layout thuộc container.
- Không chạy lint/build/test theo yêu cầu người dùng tự review; chưa rà visual mọi dialog trên thiết bị. File frontend/src/theme.css, DateField.vue, ToolsView.vue, trạng thái/bàn giao.

## Xe cộ: cải thiện hồ sơ, tổng chi dịch vụ, lọc loại nhật ký · 17/12/2026
- Dialog nhật ký: loại nhật ký ép chiều cao52px, density compact để đồng chiều cao ngày/chi phí/km.
- Hồ sơ xe có khối tóm tắt loại/biển số/odo, thẻ tổng Sửa chữa+Bảo dưỡng (không tính đổ xăng), bộ lọc Tất cả/Đổ xăng/Sửa chữa/Bảo dưỡng; empty state; lịch sử dạng card tinh gọn, responsive mobile.
- Tổng tính từ tool logs hiện có, chỉ xe đang mở, không thêm API/DB/dữ liệu. Không chạy ToolsTest/tools.spec/calculator.spec hoặc build theo yêu cầu user tự review; cần người dùng kiểm tra mobile/desktop và cộng tổng.
- File: frontend/src/tools/ToolsView.vue, IMPLEMENTATION_STATUS.md, HANDOVER.md.

## Xe cộ: cho phép nhập bổ sung nhật ký lùi ngày · 17/12/2026
- Phản hồi người dùng đúng: quy tắc cũ chặn mọi bản ghi có nhật ký sau ngày nhập, khiến không bổ sung lịch sử được. Bỏ chặn đó. Nay khóa log theo xe và so odo với mốc gần nhất cùng ngày/trước đó và mốc kế tiếp: bản nhập được nếu odo không giảm theo thời gian, vẫn từ chối khi mâu thuẫn chuỗi km.
- Chi tiết odo trên hồ sơ luôn là max hiện tại/odo mới, nên nhập lùi không làm giảm odo; version vẫn tăng mỗi ghi. Kiểm tra ngày trong quá khứ được giữ.
- Không chạy tests/lint/build theo yêu cầu tự review. Cần người dùng thử bổ sung lịch sử ngày14, odo110000, kiểm tra thứ tự mốc xe thật của họ; không sửa DB đã có.
- File backend/app/Http/Controllers/ToolController.php và IMPLEMENTATION_STATUS/HANDOVER.

## Xe cộ: ô chọn gọn hơn và lỗi lưu chi tiết · 17/12/2026
- VSelect Loại nhật ký trong dialog dùng density compact và min-height52px.
- Backend trả thông báo tiếng Việt cụ thể khi ghi lùi trước nhật ký hiện hữu hoặc odo thấp hơn hiện tại. Frontend hiển thị message 422 cụ thể; lỗi validator ngày/odo/chi phí gắn hướng dẫn theo trường thay câu generic. API vẫn kiểm tra chronology/version/tenant.
- Đối chiếu metadata an toàn với ảnh (không đọc ghi chú hay in dữ liệu tài chính): không tìm thấy submission trùng các giá trị hiển thị; màn lỗi xảy ra trước khi lưu. PHP local hôm nay2026-12-17 nên ngày14 hợp lệ theo giới hạn ngày. Không thể xác định chính xác lỗi trước đây vì request 422 không được lưu và API cũ không trả lý do chronology/odo; sau cập nhật lần thử kế tiếp sẽ nêu nguyên nhân cụ thể.
- Không chạy tests/build theo yêu cầu người dùng tự review. Files ToolController.php, ToolsView.vue, trạng thái/bàn giao.

## Quỹ tiết kiệm: bỏ xuất JSON và đóng hồ sơ khỏi UI · 17/12/2026
- Gỡ RecordLifecycle khỏi card quỹ nên ẩn nút xuất JSON, đóng/mở hồ sơ và purge trong màn tiết kiệm. Không đổi endpoint/nghiệp vụ backend hoặc các thao tác góp/rút/lịch sử/sửa mục tiêu/xóa quỹ trống.
- Không chạy test/build theo lựa chọn người dùng tự review.
- File: frontend/src/savings/SavingsView.vue, IMPLEMENTATION_STATUS.md, HANDOVER.md.

## Trang chủ: thử tờ lịch thay lưới tháng nhỏ · 17/12/2026
- MiniCalendar mặc định hiển thị tờ lịch giấy: tháng/năm, ngày dương lớn, thứ, ngày âm và lễ nếu có; mũi tên đổi ngày. Nút Xem lịch tháng khôi phục lưới lịch tháng cũ, lưới có nút quay lại tờ lịch. Bấm ngày trên tờ lịch vẫn chọn ngày cho panel lịch.
- Không đổi dữ liệu/thuật toán ngày, dùng lunar hiện hữu. Chưa test/build theo yêu cầu người dùng tự review; cần xem desktop/mobile.
- Files: frontend/src/calendar/MiniCalendar.vue, shell.css và trạng thái/bàn giao.

## Lịch gia đình: phân biệt màu nút hoàn thành/sửa · 17/12/2026
- Nút Hoàn thành/Đã hoàn thành dùng xanh lá dịu + icon check; nút Sửa dùng teal xanh + icon bút và viền, có hover. Áp dụng ở Cần nhớ và danh sách sự kiện ngày.
- Không đổi thao tác nghiệp vụ. Không chạy test/build; người dùng review trực tiếp.
- Files: frontend/src/calendar/CalendarShell.vue, calendar.css, trạng thái/bàn giao.

## Lịch: dialog xác nhận đổi lịch hiển thị đúng lớp · 17/12/2026
- Ảnh người dùng cho thấy nội dung xác nhận bị nối dưới form do VDialog lồng không được import tường minh trong Editor. Import Vuetify VDialog/VCard và gắn overlay xác nhận vào .v-application; giữ dialog ngoài của form như cũ.
- Chưa build/test theo yêu cầu người dùng tự review. Cần bấm sửa lịch, đổi nhắc rồi xác nhận trên browser.
- File: frontend/src/calendar/Editor.vue, IMPLEMENTATION_STATUS.md, HANDOVER.md.

## Lịch: xác nhận trước khi đổi lịch nhắc · 17/12/2026
- Bỏ hộp confirm native khi lưu đổi ngày/chu kỳ/số ngày nhắc; thay dialog Vuetify tiếng Việt nêu rõ đặt lại trạng thái nhắc của mọi người trong chuỗi, có Xác nhận lưu/Quay lại. Xóa cũng có dialog xác nhận rõ phạm vi.
- Để nhắc sáng ngày diễn ra, đặt “Nhắc trước” = 0 ngày; Inbox/Push tự động chạy từ08:00 giờ Việt Nam vào đúng ngày đó. Nếu checkbox nhắc tắt thì không tạo lời nhắc.
- Không chạy test/lint/build theo yêu cầu user tự review. Chưa UAT trên thiết bị. File frontend/src/calendar/Editor.vue và trạng thái/bàn giao.

## Bé nhà mình: khoảng cách nút, lọc và timeline · 17/12/2026
- Tăng gap cụm thao tác hồ sơ lên10px, margin dọc18/22px; thêm cách giữa bộ lọc và timeline22px, timeline cách phần lọc18px. Tránh các nút và trường lọc dính thành một dải.
- Chỉ sửa CSS, không thay chức năng. Không chạy test/build theo lựa chọn người dùng. Cần xem lại web/mobile.
- File: frontend/src/children/ChildrenView.vue; cập nhật trạng thái/bàn giao.

## Nhật ký bé: sửa hướng ảnh và trình xem ảnh · 17/12/2026
- JPEG upload được xoay pixel theo EXIF 2–8 trước resize/JPEG re-encode, metadata vẫn bị loại khỏi tệp đầu ra. Ảnh cũ đã lưu không tự biến đổi; cần tải lên lại ảnh bị xoay.
- Dùng Vuetify VDialog hiện có, không thêm dependency: viewer nền tối, zoom nút/bánh xe chuột, double-click/chạm, kéo ảnh khi phóng to, tải file. Download dùng chính endpoint ảnh private, giữ auth/no-store/quyền đang kiểm tra, disposition attachment; không tạo URL public.
- Không chạy test/typecheck/build theo yêu cầu user tự kiểm tra. Chưa xem ảnh mẫu có EXIF trực tiếp hoặc xác nhận trên thiết bị; cần review desktop/mobile. Cấu hình host cần GD và EXIF để đọc orientation; nếu thiếu extension EXIF, ảnh JPEG không có orientation thực thi vẫn hiển thị pixel gốc.
- Files: backend/app/Profiles/ChildPhoto.php, ChildController.php, frontend/src/children/ChildrenView.vue, IMPLEMENTATION_STATUS.md, HANDOVER.md, docs/CHILDREN.md.

## Màn thông báo mobile: bố cục gọn và hướng dẫn thu gọn · 17/12/2026
- NoticePanel rút mô tả thành dòng thời gian/phạm vi, tiêu đề và badge chưa đọc tách gọn; empty state icon chuông. Mobile chữ nội dung14px, tiêu đề17px, giảm padding/gap.
- DeviceSettings giữ trạng thái Đã bật/Chưa bật và thao tác trực tiếp; dòng lịch gửi ngắn, phản hồi thao tác vẫn hiện. Cách nhận lời nhắc và hướng dẫn cài ứng dụng chuyển sang details/summary mặc định đóng, có bàn phím/focus. Mobile heading16px, mô tả14px; không đổi quyền, đăng ký hoặc gửi Push/API.
- Typecheck đạt; build đạt8,28s/PWA67mục1840,18KiB, cảnh báo chunk chính563,98KB còn. Không chạy test/lint, chưa review thiết bị thật theo yêu cầu người dùng tự kiểm tra. Cần cập nhật PWA để nhận UI mới.
- Files: frontend/src/reminders/NoticePanel.vue, DeviceSettings.vue, DESIGN_SYSTEM.md, IMPLEMENTATION_STATUS.md và HANDOVER.md.

## Icon thông báo Android/PWA · 17/12/2026
- Người dùng xác nhận đã nhận Push, nhưng icon nhỏ thành khối trắng. SW trước đây dùng icon192 có nền kín làm badge; thêm notification-badge.png96px chỉ hình mdiHomeHeart trắng trên nền trong suốt, sinh lại bằng scripts/icons.mjs. Icon nội dung màu và manifest giữ nguyên.
- Build đạt8,24s, PWA67mục1836,96KiB; còn cảnh báo chunk chính563,49KB. Asset badge HTTPS200/imagepng. Không chạy test/lint hoặc gửi Push thay người dùng. Cần người dùng cập nhật Service Worker rồi gửi thử lại; chưa xác nhận icon thực tế trên Android/iOS. Thông báo cũ không tự đổi icon.
- Files: frontend/scripts/icons.mjs, frontend/public/notification-badge.png, frontend/src/sw.ts và tài liệu trạng thái/bàn giao.

## Push gửi thử thất bại: sửa CA HTTPS của PHP local · 17/12/2026
- Người dùng xác nhận UI báo Chưa gửi được thông báo thử. Chẩn đoán không gửi Push: WebPush khởi tạo/EC crypto đạt nhưng Guzzle kết nối FCM lỗi chứng chỉ. php.ini đang có curl.cainfo trỏ đường dẫn Laragon cũ không tồn tại; sửa sang cacert.pem hiện có trong Laragon hiện tại. Giữ xác minh TLS, không verify=false, không đổi VAPID/APP_KEY/DB.
- Khởi động lại đúng API router18765, API8000 và scheduler; giữ tunnel và NHAMINH_SHARE_HOST nên origin hiện tại không đổi. PID mới phoneAPI36972, devAPI23316, scheduler12120 (chỉ runtime). Qua chính HTTPS điện thoại, crypto=true/provider_tls=true; health trả lại chỉ statusok, gỡ toàn bộ chẩn đoán tạm. GET gốc FCM trả404 là kết nối TLS thành công, không phải endpoint gửi thử.
- Không gửi thông báo thay người dùng, không đọc subscription/token/dữ liệu sự kiện, không chạy test/lint/build. Người dùng cần bấm Gửi thông báo thử lại; chưa khẳng định provider nhận payload hoặc thiết bị hiển thị. Chỉnh php.ini là cấu hình máy local ngoài repository; tài liệu PUSH cập nhật cách nhận diện CA sai sau di chuyển Laragon.

## Sửa cấu hình Push trên API thực sự phục vụ điện thoại · 17/12/2026
- Ảnh người dùng báo Push tắt: tunnel thực tế trỏ custom router local port18765, không phải API8000. Health metadata tạm xác nhận port18765 inherited PUSH_ENABLED/AUTOMATION_ENABLED=false dù CLI/8000 đã true. Khởi động lại đúng router với flags và OPENSSL_CONF trước process; giữ khóa VAPID và dữ liệu hiện có.
- Quick Tunnel cũ ngắt trong quá trình khởi động lại, trả1033; tạo lại tunnel local theo phạm vi HTTPS đã được yêu cầu. Router có allowlist NHAMINH_SHARE_HOST nên cần cập nhật đúng host mới trong môi trường tiến trình; không bỏ kiểm tra host. Không ghi URL tạm/secret vào Git.
- Endpoint HTTPS mới: root200, health200, csrf-cookie204; chẩn đoán chỉ bool xác nhận configured/enabled/automationEnabled/schedulerActive=true. Đã gỡ field chẩn đoán khỏi health, API health chỉ status. Router PID24884, tunnel9536, scheduler39832 tại thời điểm bàn giao; PID chỉ tham khảo runtime, không cam kết qua reboot.
- Origin mới cần mở/đăng nhập và đăng ký quyền Push lại; PWA cài từ origin cũ không tự chuyển sang origin mới. Chưa gửi thông báo thử, chưa xác nhận nhận trên điện thoại hoặc closed-app; người dùng tự thao tác bật và gửi thử. Không chạy test/lint/build, không production, không ghi DB nghiệp vụ hoặc reset mật khẩu.
## Trạng thái hiện hành khi bàn giao · 17/12/2026

## Kích hoạt Push local qua HTTPS theo URL người dùng · 17/12/2026
- Người dùng đã cung cấp URL Quick Tunnel HTTPS; xác nhận root200/bundle mới và public APIhealth200. Không ghi URL tạm vào Git, không đọc/in dữ liệu cá nhân hoặc khóa. CLI push:setup --enable sinh VAPID riêng vào env đã ignore, giữ APP_KEY/DB/các cấu hình khác. Runtime configured/enabled/automationEnabled=true.
- Lượt setup đầu thất bại do PHP Windows chưa có OPENSSL_CONF; đặt config extras/ssl trước khởi động PHP rồi setup thành công. Thêm cấu hình startup/crypto helper và giữ đường dẫn OpenSSL riêng local. Chẩn đoán chỉ bool cho thấy putenv sau bootstrap không đủ, nên backend devserver đã được khởi động lại đúng port8000/router Laravel với môi trường OpenSSL trước process; không sửa policyWindows hoặc env hệ thống.
- LauncherPS1 bị execution policy Windows chặn. Không bypass/đổi policy; dùng Start-Process native -WindowStyleHidden để khởi động PHP scheduler. APIprocess39072, worker39832 khi kích hoạt. Chạy lượt batch đầu theo vận hành được yêu cầu, PushStatus xác nhận schedulerActive=true. Không gọi endpoint gửi thử, chưa xác nhận nhận Push trên điện thoại; chỉ người dùng bấm gửi thử cho thiết bị của họ.
- PHPsyntax Push/push-console đạt. Không test/lint theo yêu cầu, không schema/migration mới. Không production; máy local/tunnel cần tiếp tục chạy. Reboot cần khởi động lại API/worker với OpenSSL, URL Quick Tunnel đổi cần mở/cài lại đúng origin. Lịch gửi5phút, từ08:00giờVN ngày đến hạn. Chưa UAT Android/iOS/permission/closedapp/tapnotification/delivery thực tế.
- Files bổ sung lượt này: config/reminders, Reminders/Push, routes/push-console, tools/start-reminders.ps1, docs/PUSH và trạng thái/bàn giao. Env có secret không đưa Git; chưa commit theo yêu cầu người dùng.

## Push nền: triển khai code, chờ cấu hình môi trường · 17/12/2026
- Kiểm cấu hình runtime chỉ bool: local/DBloopback, chưa có VAPID public/private/subject, APP_URL khôngHTTPS, PUSH_ENABLED/AUTOMATION_ENABLED=false. Không đọc/in credential hoặc bản ghi sự kiện thật. Đã hỏi URL HTTPS dùng trên điện thoại và cách mở PWA; chưa nhận câu trả lời, không tự tạo domain/địa chỉ liên hệ.
- PushStatus trả configured/enabled/schedulerActive/automationEnabled/sendHour. Batch cập nhật heartbeat sau lượt thành công; lịch cũ5phút và gửi từ08:00 Asia/Ho_Chi_Minh giữ nguyên. PushController thêm endpointtest chỉ subscription của auth, throttle3/phút,202provideraccepted/404ngoài quyền/410hếthạn/503unavailable. Payload chỉ hash/kind, không tên/sự kiện/số tiền.
- DeviceSettings phân biệt HTTPS/device/SW/permission/server/scheduler, có Kiểm tra lại và Gửi thông báo thử cho chính thiết bị. Permission gắn nút usergesture, giữ subscription có trước nếu API đăng ký lỗi, xử lý khóaVAPIDđổi và cảnh báo sở hữu tài khoản khác. SW payload lỗi vẫn hiện nhắc chung; tap focusapp hiện có và OPEN_INBOX, khôi phục đích inbox khi chưa login; không APIcache.
- Thêm CLI push:setup (local, cần subject hợp lệ, giữ khóa cũ, không insecret), push:status và backend/tools/start-reminders.ps1 (worker ẩn, không autostart/reboot, không chạy nếu Push chưa cấu hình). docs/PUSH.md hướng dẫn CronCLI/sharedhosting có điều kiện, không endpoint cron, không claim hosting đạt.
- PHPsyntax đạt, push:status chạy read-only xác nhậnfalse; lệnhphp-l đầu dùng nhầm prefixbackend trong cwdbackend nên không thấyfile, đã chạy lại đúng đường dẫn đạt. Typecheck/build đạt6,85s/PWA66mục1835,59KiB, chunkchính563,49KB còn cảnh báo500KB. Không chạy test/lint hoặc gửi thông báo thật. Chưa chạy setup/worker, chưa đổi env, chưa UAT Android/iOS/permission/cookie/tenant/revoke/delivery. Không gọi là đã kích hoạt Push trên điện thoại.
- Files backend Reminders/PushStatus,Batch,Push,PushController,routes/api,console,push-console,config/reminders,tools/start-reminders.ps1; frontend DeviceSettings,sw,CalendarShell,Home; docs/PUSH,API,DEPLOYMENT,AGENTS,IMPLEMENTATION_STATUS,HANDOVER. Bước còn phụ thuộc người dùng: URLHTTPS→setupkeys/localworker→người dùng bật quyền và bấm gửi thử trên điện thoại. Không production.

## Tiện ích mobile/PWA: thu gọn nội dung và chuyển kiểu bằng icon · 17/12/2026
- RecordView <=959px chỉ hiện icon Thẻ/List, giữ aria-label/title/pressed và vùng bấm44px. Card/list giảm padding/gap, tiêu đề/meta phân cấp, mọi thao tác vẫn hiển thị. Desktop giữ chữ/spacing cũ.
- UtilityHelp (Vuetify useDisplay) gom hướng dẫn dài cạnh vùng lọc vào details trên mobile, desktop mở sẵn. utilityMobile.css chỉ tác động12module được gắn utility-compact: ẩn hero lặp tiêu đề shell, bỏ khung/padding dư quanh search/actions; pantry giữ số lô sắp/quá hạn. Tab bếp cuộn ngang, summary trả góp nhỏ hơn nhưng giữ số/chú thích. Không ẩn nội dung bản ghi, cảnh báo, quyền hoặc nút chức năng.
- Không API/schema/dữ liệu mới. Typecheck/build cuối đạt6,87s/PWA66mục1832,26KiB, diff-check đạt; bundle web/PWA đã cập nhật. Cảnh báo chunk chính560,08KB >500KB còn. Không chạy test/lint theo yêu cầu người dùng; chưa UAT browser/mobile/PWA thật, screenreader hoặc dark mode. Giới hạn CSS viewport không phải bằng chứng thử Android/iOS.
- Files shared/RecordView.vue, UtilityToolbar.vue, UtilityHelp.vue mới, utilityMobile.css mới,12View tiện ích có markroot/control/helper; DESIGN_SYSTEM, IMPLEMENTATION_STATUS, HANDOVER. Các thay đổi trước được giữ nguyên.

## Bé nhà mình: thêm nhóm nhật ký · 17/12/2026
- VSelect/API/DB cùng hỗ trợ Kỷ niệm, Đi chơi/du lịch, Sinh nhật, Sinh hoạt hằng ngày, Khác; giữ4nhóm cũ. Icon nhóm hiện trong timeline như các loại cũ, ảnh/video không đổi. Nhóm mới luôn done/ngày không tương lai; chỉ học/tiêm giữ dự kiến, UI tự chuẩn hóa done nếu chuyển từ nhóm học/tiêm planned sang nhóm khác.
- Migration000035 mở rộng enum, down chặn khi còn nhật ký thuộc nhóm mới. Đã áp dụng riêng migration local với guard local/loopback/schema nhaminh_local; đăng ký thành công. Không seed/reset/đọc nhật ký thật hoặc tạo fixture trên DB local.
- PHP syntax/typecheck/build đạt6,78s/PWA64mục1826,99KiB; bundle web/PWA đã cập nhật, còn cảnh báo chunk chính559,96KB >500KB. Không test/lint theo yêu cầu, chưa thử tạo/sửa nhóm mới trên browser hoặc thiết bị. Files ChildController.php, migration000035, ChildrenView.vue, docs/CHILDREN, DATABASE_DESIGN, IMPLEMENTATION_STATUS, HANDOVER.

## Xe cộ: Sửa/Xóa trực tiếp ở grid · 17/12/2026
- Đổi item registry sang article chứa nút mở chi tiết và footer Sửa/Xóa độc lập, áp dụng Xe/Tài sản/Định kỳ ở cả mode card/list. Owner có quyền mọi row, member chỉ row mình, viewer không thấy ghi. Không lồng button.
- Sửa từ grid đọc lại đúng chi tiết/metadata/nhắc/version trước mở form, không mở dialog chi tiết xe. Lưu xe xong trở lại grid. Xóa từ grid có dialog ghi tên/hậu quả, DELETE đúng row.id và row.version; giữ kiểm version/server cũ. Bỏ Sửa/Xóa hồ sơ khỏi chi tiết xe để không trùng nơi thao tác.
- Không backend/schema hay dữ liệu mới. Typecheck/build đạt7,83s/PWA64mục1826,77KiB, diff-check đạt; bundle web/PWA đã cập nhật, cảnh báo chunk chính559,96KB >500KB còn. Không test/lint theo yêu cầu. Chưa UAT browser/mobile/role/version/conflict thực tế. Files ToolsView.vue, shared/RecordView.vue, DESIGN_SYSTEM.md, IMPLEMENTATION_STATUS.md, HANDOVER.md.

## Xe cộ: chi tiết trong dialog, bỏ chia hai khối · 17/12/2026
- Thêm tools/ToolRecordDetail.vue: riêng xe dùng VDialog1040px với header/footer cố định và body cuộn; các module khác vẫn render section hiện hữu. ToolsView chỉ bật has-detail cho module khác xe, danh sách xe giữ full-width.
- Bấm xe nạp chi tiết rồi mở dialog; đóng giữ lựa chọn. Làm mới danh sách không tự mở lại chi tiết đã đóng. Dialog giữ nội dung hồ sơ, lời nhắc, hóa đơn và lịch sử; sửa/thêm nhật ký mở các dialog đã có. Chặn đóng trong lúc ghi hoặc khi form con đang mở.
- Không đổi API/schema/quyền hay ghi dữ liệu. Typecheck/build local đạt6,93s/PWA64mục1822,93KiB, diff-check đạt; bundle web/PWA đã cập nhật. Cảnh báo chunk chính559,96KB >500KB còn. Không chạy test/lint theo yêu cầu; chưa kiểm tương tác/stack dialog/Back/mobile thực tế. Files ToolRecordDetail.vue, ToolsView.vue, DESIGN_SYSTEM, IMPLEMENTATION_STATUS, HANDOVER.

## Làm lại hình thức card/list và dialog xe cộ · 17/12/2026
- RecordView dùng surface trung tính, viền mềm14px/shadow nhẹ, primary chỉ làm điểm nhấn, segmented Thẻ/Danh sách. Mười bộ card section được nhóm heading/body/actions; list chia3vùng rõ ràng thay flex-wrap tất cả nội dung. Container850px giảm2cột và500px xếp dọc, giữ trạng thái overdue/expired/selected và các thao tác/điều kiện quyền. Thẻ Xe/Tài sản/Định kỳ có icon SVG riêng, tên và metadata phân cấp, mũi tên mở chi tiết.
- ToolsView vốn đã có dialog thêm/sửa hồ sơ nhưng form thô; nay VCard/header/footer cố định, cuộn body, form2cột/1cộtmobile. Thêm nhật ký xe/thanh toán theo cùng thiết kế. Phát hiện sửa chi phí còn prompt native: thay bằng dialog640px chỉnh amount/note, giữ PUT/version/kiểm quyền cũ; xóa nhật ký vẫn giữ xác nhận hiện có.
- Chỉ thay frontend; không migration/API/quy tắc tài chính/dữ liệu. Các màn cards vẫn giữ nội dung; nhóm lifecycle/details vào vùng thao tác. Có format lại12file liên quan để giữ markup mới dễ đọc. Giữ diff từ các task trước.
- Typecheck/build cuối đạt6,81s/PWA64mục1820KiB, diff-check đạt. Bundle web/PWA local đã cập nhật; còn cảnh báo chunk chính559,96KB >500KB. Không chạy test/lint theo yêu cầu, chưa xem browser/mobile/dark-theme thực tế hoặc kiểm luồng ghi; không nhận đã nghiệm thu UI/thiết bị.
- Files: shared/RecordView.vue; ToolsView; Contacts/Items/Trip/Countdown/Kitchen/Pantry/Price/Savings/Debt/Installments views; DESIGN_SYSTEM, IMPLEMENTATION_STATUS, HANDOVER. Người dùng tự test/review/commit.

## Tiện ích: căn tìm kiếm/bộ lọc/nút chức năng · 17/12/2026
- Thêm shared/UtilityToolbar.vue dùng VDefaultsProvider giới hạn trong vùng điều khiển, input/select compact outlined, border-box và field/nút tối thiểu44px. Desktop tìm/lọc bên trái co giãn, nhóm hành động bên phải; wrap khi thiếu chỗ. Mobile ô tìm full hàng, bộ lọc hai cột, hành động hàng riêng với gap12px.
- Áp dụng contacts/items/trips/countdowns/savings/debts, phân hệ Tools, Price, Kho món/Tủ lạnh, tháng/bộ lọc trả góp và nút/bộ lọc nhật ký bé. Kho món gom chọn món/thêm/gợi ý/làm mới cùng khu vực lọc; Tủ lạnh gom nhập hóa đơn/thêm/làm mới cùng bộ lọc thay vì rải đầu trang. Giữ callback/submit/điều kiện quyền, không thêm API hoặc sửa dữ liệu.
- Typecheck/build cuối đạt7,98s/PWA64mục1810,02KiB; bundle web/PWA local đã cập nhật. Còn cảnh báo chunk chính559,96KB >500KB. Đã dọn2dòng whitespace mới trong PantryView. Không chạy test/lint theo yêu cầu. Chưa xác nhận tương tác/responsive/theme trên browser hay thiết bị thật.
- Files: UtilityToolbar.vue,12 View liên quan ở frontend/src, DESIGN_SYSTEM.md, IMPLEMENTATION_STATUS.md, HANDOVER.md. Giữ các diff login/media/list-card có trước. Người dùng tự review/test/commit.

## Tiện ích: chọn dạng danh sách hoặc thẻ · 17/12/2026
- Thêm shared/RecordView.vue, hai nút Thẻ/Danh sách với icon/aria-pressed/focus và mục tiêu44px. Mặc định Thẻ; list sắp xếp metadata và hành động thành hàng full-width, xuống dòng trên mobile, giữ nội dung và thao tác. localStorage chỉ lưu cards/list theo user/module, lỗi storage vẫn chuyển được trong phiên. Không có request mới khi đổi mode.
- Áp dụng12 bộ danh sách: hồ sơ bé, liên hệ, đồ dùng, chuyến đi, countdown, món ăn, lô tủ lạnh, lịch sử giá, quỹ, nợ, trả góp và ToolsView (xe/tài sản/định kỳ có key riêng). Cây gia phả, timeline bé, lịch tuần bữa ăn, bộ tính và lưới UtilityHub giữ bố cục chuyên biệt. Không sửa API/schema/nghiệp vụ/phân quyền hoặc ghi bản ghi.
- Typecheck/build cuối đạt6,80s/PWA64mục1806,98KiB; giữ selected/overdue trong list. Bundle web/PWA local đã cập nhật, chunk chính559,96KB còn cảnh báo >500KB. Diff-check đạt. Không chạy test/lint theo yêu cầu người dùng; chưa kiểm UI/browser/Android/iOS/dark-mode thực tế. Một lệnh typecheck gọi nhầm thư mục root thiếu package.json, đã chạy lại đúng frontend thành công.
- Files: RecordView.vue và12 View ở children/contacts/items/trips/countdowns/kitchen/savings/debts/installments/tools, DESIGN_SYSTEM.md, IMPLEMENTATION_STATUS.md, HANDOVER.md. Các thay đổi login/media có trước được giữ nguyên. Người dùng tự review/test/commit.

## Ghi nhớ đăng nhập và mở rộng ảnh/video nhật ký · 17/12/2026
- AccountForm thêm checkbox Ghi nhớ đăng nhập30ngày cho web/PWA, mặc định tắt; POST login gửi boolean remember. AccountController dùng Laravel remember cookie30ngày, giữ CSRF/throttle/regenerate session và logout thu hồi. Form/input có autocomplete/name để trình quản lý mật khẩu thiết bị lưu/tự điền; không lưu username/password trong localStorage hay API cache. Chưa xác nhận prompt lưu/tự điền trên trình duyệt/thiết bị thật.
- Tiếp tục phần ảnh/video bị ngắt: bỏ giới hạn tổng4ảnh/nhật ký. Upload riêng từng tệp, ảnh tối đa20MB/8192px và video100MB (MP4/WebM/MOV), giới hạn thực lấy min cấu hình PHP upload/post của server và trả cho UI. Video private có HTTP Range qua BinaryFileResponse; trình duyệt quyết định codec hỗ trợ, MOV không bảo đảm phát trên mọi máy. Không chuyển mã video hoặc bỏ metadata video.
- Nội dung nhật ký lưu trước rồi tải tệp lần lượt, hiển thị tiến độ và giữ các tệp còn lại khi lỗi; mỗi tệp có UUID chống ghi trùng, version/quyền owner/editor kiểm lại. Lỗi giữa chừng báo rõ nội dung đã lưu; không tự replay ghi. Migration000034 thêm mime/request_id vào bảng ảnh hiện có, giữ ảnh cũ JPEG; đã áp dụng riêng local/loopback/schema có guard. Không seed/reset hay đọc dữ liệu cá nhân.
- PHP syntax và typecheck đạt. Build cuối thành công6,74s, PWA62mục1800,79KiB, chunk chính559,83KB còn cảnh báo >500KB. Bundle web/PWA local đã cập nhật. Không chạy test/lint theo yêu cầu. Chưa kiểm luồng remember/cookie/password-manager, upload/video/Range/revoke/IDOR trên trình duyệt hoặc hosting. Thay đổi tài chính không nằm trong phạm vi.

## Nhật ký bé: ảnh và timeline · 17/12/2026
- Thêm/sửa tối đa4 ảnh/nhật ký JPEG/PNG/WebP, 2MB/ảnh và6MB/lần, max4096px; preview/gỡ trước lưu và ảnh lớn khi xem. Server tái mã hóa JPEG1600px bỏ metadata, UUID private, chỉ người xem đúng hồ sơ/nhật ký đọc qua endpoint auth/no-store. Version/editor hiện tại áp dụng cho cả ảnh/nội dung. Rollback xóa file mới, sau commit dọn file gỡ/xóa nhật ký/hồ sơ; không tự retry ghi.
- Timeline nhóm tháng/năm, lọc năm/tháng phía server trước phân trang24, thứ tự mới nhất hoặc từ nhỏ tới lớn, ảnh lazy-load. Không đọc dữ liệu thật làm fixture, không tạo album ngoài nhật ký.
- Đã chạy riêng migration000033 trong local/loopback/schema nhaminh_local có guard; metadata xác nhận bảng ảnh đã có. Không seed/reset. PHP syntax đạt; không chạy test/lint theo yêu cầu. Typecheck/build đầu phát hiện tag timeline thiếu và điều kiện role thừa, đã sửa. Typecheck/build cuối đạt, Vite7,55s/PWA62mục1798KiB; chunk chính559,28KB còn cảnh báo >500KB. Bundle local/PWA đã cập nhật. Chưa kiểm upload thực, quyền ảnh chéo tenant/revoke, thiết bị hay hosting.
- Files: ChildController, routes/children, Profiles/ChildPhoto, migration000033, ChildrenView, docs/CHILDREN, DATABASE_DESIGN, DESIGN_SYSTEM, HANDOVER và IMPLEMENTATION_STATUS. Chưa hỗ trợ HEIC/video; cleanup file khi storage lỗi cần vận hành kiểm riêng. Người dùng tự review/test/commit.

## Sửa lỗi không thêm được hồ sơ bé · 17/12/2026
- Xác nhận bằng metadata local/loopback/schema nhaminh_local: migration000032 chưa đăng ký, thiếu linked_user_id và child_family_group_shares, làm API danh sách/lưu lỗi và select trống. Đã áp dụng riêng migration000032 thành công; xác nhận metadata sau nâng cấp đủ cột/bảng/migration. Không đọc hồ sơ thật, không seed/reset hay tạo bản ghi bé.
- Sửa bộ lọc ChildController: đọc scoped household/family không bị giao với điều kiện chủ hồ sơ khiến người nhận share không thấy dữ liệu; điều kiện owner/link/editor cho mutation được nhóm trong ngoặc trước lọc ID, tránh OR vượt ID. Giữ kiểm membership và quyền ghi editor hiện tại.
- ChildrenView chặn mở Thêm khi danh sách chưa tải thành công và báo lỗi503 rõ hơn. Đã kiểm cú pháp PHP thành công; không chạy test/lint theo yêu cầu người dùng. Build local thành công8,38s, PWA62mục/1792,83KiB, cảnh báo chunk chính559,26KB >500KB; bundle local đã cập nhật. Chưa UAT tạo/lưu bằng tài khoản thật hoặc kiểm thử tenant/thiết bị.

## Bé nhà mình: chia sẻ đại gia đình, liên kết tài khoản · 17/12/2026
- Theo yêu cầu người dùng, cho phép tác giả chia sẻ riêng hồ sơ bé và toàn bộ nhật ký với một đại gia đình; các thành viên nhóm chỉ xem, không được sửa kể cả khi chính tác giả đang mở group. Chia sẻ hộ hiện hữu vẫn hoạt động độc lập.
- Tác giả có thể liên kết một tài khoản đang ở hộ/đại gia đình mà mình là owner/member. Tài khoản liên kết xem được hồ sơ và nhật ký ở mọi không gian nhưng không chỉnh sửa; mỗi tài khoản chỉ liên kết với một hồ sơ. Avatar hiển thị qua endpoint auth/private/no-store: owner và tài khoản liên kết xem được; family reader cần chính tài khoản bật consent `show_avatar` cho đúng group, household reader dùng biểu tượng mặc định.
- Giao diện Bé nhà mình xuất hiện trong đại gia đình, lọc theo group đang mở; UI ẩn mọi thao tác ghi trong group. Bộ VSelect trong phần editor có vùng nền và khoảng cách riêng để không còn dính nhãn/ô. Không đổi luồng tài khoản/hộ hiện hữu.
- Migration additive 000032 thêm child_family_group_shares và child_profiles.linked_user_id unique nullable/FK users; không backfill/chia sẻ hồ sơ cũ. API lọc share đúng tenant; URL avatar kiểm lại link/share và membership.
- Đã đọc source liên quan và rà tĩnh luồng API/UI. Theo yêu cầu hiện hành không chạy test/lint/typecheck/build. Chưa chạy migration trên DB local, chưa thử UI, responsive, API cross-tenant hay thiết bị; không khẳng định đã nghiệm thu. Người dùng yêu cầu tự test/review/commit.
- Files: `backend/database/migrations/2026_12_17_000032_add_child_family_sharing_and_account_link.php`, `backend/app/Http/Controllers/ChildController.php`, `backend/routes/children.php`, `frontend/src/children/ChildrenView.vue`, `frontend/src/calendar/SideNavigation.vue`, `frontend/src/calendar/CalendarShell.vue`, `frontend/src/calendar/UtilityHub.vue`, `AGENTS.md`, `DATABASE_DESIGN.md`, `DESIGN_SYSTEM.md`, `docs/CHILDREN.md`, `IMPLEMENTATION_STATUS.md`, `HANDOVER.md`.
- Hạn chế cần người dùng kiểm tra: hành vi VSelect và quyền read-only trên desktop/Android/iOS; share/revoke và tài khoản liên kết bằng tài khoản giả; avatar ảnh có/không có file; migration MySQL không chạy trong lượt này. Chưa production.

Đọc [HANDOVER.md](HANDOVER.md) trước khi tiếp tục. Tổng kết này có ưu tiên khi các đoạn lịch sử bên dưới mô tả trạng thái cũ. Source đối chiếu hiện tại tại HEAD 88ffdc1 và working tree.

## Icon sự kiện trong lịch tháng · 17/12/2026
- `frontend/src/calendar/CalendarShell.vue` nhóm sự kiện theo ngày, phân loại tiêu đề không dấu để gắn icon sinh nhật, giỗ, kỷ niệm/cưới hoặc icon lịch chung. Hiển thị tối đa hai icon mỗi ngày, phần còn lại hiện số lượng; nhãn truy cập đọc tiêu đề sự kiện và chú giải lịch giải thích biểu tượng.
- `frontend/src/calendar/calendar.css` xếp icon dưới số dương/âm trong ô ngày, giữ dấu lễ và ngày chọn/hôm nay. `DESIGN_SYSTEM.md` được cập nhật. Không đổi thuật toán ngày âm, API hoặc dữ liệu.
- Không chạy test/lint/build theo yêu cầu của người dùng; người dùng sẽ tự kiểm tra, review và commit.

## Đổi mật khẩu: báo lỗi xác nhận và hiện/ẩn · 17/12/2026
- `frontend/src/account/store.ts` đọc lỗi validation 422 từ API và chuyển các lỗi mật khẩu phổ biến sang thông báo tiếng Việt cụ thể. Trường hợp `errors.password` báo confirmation không khớp nay hiện “Mật khẩu mới và phần xác nhận không khớp.”; có thông báo riêng cho mật khẩu hiện tại, độ dài và mật khẩu mới trùng mật khẩu cũ.
- `frontend/src/account/AccountForm.vue` thêm nút mắt có nhãn hỗ trợ truy cập cho mật khẩu hiện tại, mật khẩu mới/đăng nhập và xác nhận; trạng thái hiện/ẩn được đặt lại sau gửi thành công hoặc đổi chế độ.
- Không đổi API/backend. Không chạy test, lint hoặc build theo yêu cầu của người dùng; cần người dùng review và kiểm tra UI trước khi commit. Giữ phần xóa hint tên đăng nhập đã có từ trước trong `AccountForm.vue`.

## Chỉnh bố cục tạo nhóm chi · 17/12/2026
- Trong `frontend/src/activities/ActivitiesView.vue`, bỏ giới hạn form 740px riêng cho màn tạo; desktop đặt tên nhóm/liên kết kèo ở cột trái, người tham gia/hướng dẫn ở cột phải. Dưới 900px xếp một cột. Không đổi API, dữ liệu, quy tắc chia hoặc quyền.
- `frontend/e2e/activities.spec.ts` dùng shortcut “Lên kèo” hiện có thay locator sidebar cũ, và chụp form trước khi lưu để kiểm tra bố cục. E2E hai tài khoản giả trên SQLite/storage sandbox đạt 2/2 ở viewport mobile360 và desktop1366. Đã xem ảnh form: hai cột desktop, một cột mobile.
- `npm.cmd run lint`, `npm.cmd run typecheck` và `npm.cmd run build` đạt; build 8,22 giây, PWA precache62 mục. Chunk chính553,57KB vẫn có cảnh báo >500KB. `git diff --check` cho hai file của task đạt; lệnh toàn repo vẫn báo trailing whitespace có sẵn trong diff `ProfileForm.vue`, không sửa vì thuộc thay đổi trước đó.
- `php artisan test --filter=ActivitiesTest` đạt 2/6; 4 test lỗi (401 ở các ca auth và một kỳ vọng JSON null), không sửa backend vì task chỉ thay bố cục. Lần chạy E2E đầu cũng dừng trước phân hệ do locator menu cũ; sau cập nhật locator, lượt cuối đạt 2/2.
- Chưa thử điện thoại thật hoặc hosting. M8 tổng thể vẫn chưa nghiệm thu.

- **M0–M7 và các phần mở rộng đã có source; M8a local đã diễn tập, M8 tổng thể chưa nghiệm thu.** Còn UAT gia đình/Android/iPhone thật, staging HTTPS/cookie/quota/quyền tệp, backup ngoài host/retention, restore/rollback staging, Cron/Push thật khi có ủy quyền. Không xác nhận production hoặc InfinityFree đã chạy.
- Source có34file migration:3file nền và31file nghiệp vụ, mới nhất000031 username/contact. Lịch sử ghi local đã migrate000031; lượt này không kết nối DB, không chạy migrate:status hoặc seed/reset/restore. DB local có dữ liệu người dùng; không dùng làm fixture, không xuất thông tin cá nhân/secret vào bàn giao.
- Bằng chứng hồi quy chung gần nhất trước admin: sau editor bé/xe000028–29, backend91/91 (1531assertions), Vitest21/21, E2E52/52; M8restore100.000giao dịch giả/69bảng/8module_checks. Đây là kết quả lịch sử16/12, không bảo đảm source mới000030–31 đã qua cùng bộ test.
- Admin tạo/gán, sửa/reset, username/contact có smoke giả riêng/syntax/lint/typecheck/build được ghi bên dưới. Không chạy suite BE/FE cho các đợt mới theo yêu cầu đang áp dụng. Nguồn test đã cập nhật không đồng nghĩa đã chạy. Diễn tập M8 chưa bao phủ đầy đủ admin/identity mới.
- Back/PWA có sửa router/history và khôi phục phiên; chưa nghiệm thu vuốt/thoát/mở lại thực tế. Lời mời cài chỉ mở prompt được trình duyệt hỗ trợ. Nội dung tử vi đầy đủ còn thiếu bộ nội dung có quyền phát hành.
- UI gia phả mới commit b202efb: danh sách phụ thu gọn; quan hệ lưới; liên kết VDialog/VSelect40px. Lint/typecheck/build đạt; preview API giả desktop1440/mobile390 có chọn/Hủy, chưa thử thiết bị thật/API ghi. Build cuối Vite7,46s/PWA62, chunk chính553,57KB còn warning>500KB.
- Working tree còn ProfileForm.vue chưa commit: sửa selector/height40px, bỏ vài mô tả/hint và whitespace. Giữ diff; review/commit riêng trước khi tạo clone/release. Build local đã bao gồm diff, HEAD chưa bao gồm. Lượt bàn giao không sửa source này.
- Nợ/giới hạn chính: chưa hồi quy sau000030–31; fixture restore mới chưa diễn tập; chunk lớn/OCRfile gần4MB; ComposerCLI cần xem lại cảnh báo/audit trước phát hành; CSP tối thiểu; hiệu năng CLI không là SLA hosting. Mock preview notifications có gọi lặp, chưa chứng minh lỗi app.
- InfinityFree còn blocker theo tài liệu dự án: giới hạnJS1MB/OCRcore gần4MB và source ngoài htdocs; chưa kiểm lại chính sách/tài khoản thực ở lượt này. Không upload nguyên bản hoặc đưa env/storage/vendor ra public để lách. Gói ZIPx10 cũ không đồng bộ source mới. Danh sách công việc tiền staging chi tiết tại HANDOVER mục9.
- README/DEPLOYMENT/NEXT_TASKS có vài đoạn cũ (M7a nói phần bếp chưa triển khai, Bé chỉowner); đọc theo source và docs/CHILDREN/AGENTS mới: hộ được xem share và editor được ghi nhật ký. Bàn giao ghi mâu thuẫn, không refactor tài liệu hàng loạt.
- Lượt bàn giao: đọc source/routes/config/migration/test config/diff và biên bản, xác nhận34migration; chỉ tạo HANDOVER.md và cập nhật tài liệu này. Không chạy lại test/audit/build/diễn tập hoặc kiểm môi trường hosting; không ghi credential. Bước tiếp: review working tree, chốt phạm vi hồi quy trên demo riêng, rồi giải quyết tương thích hosting trước UAT staging.

---
14/12/2026 • Đã đọc kế hoạch 1.1. Ban đầu chỉ có PROJECT_PLAN.md, chưa có Git, chưa có DB cùng tiền tố.
Laragon đang chạy Apache 2.4.66 và MySQL 8.4.3 cổng 3306. PHP CLI 8.3.30 (pdo_mysql, mbstring, openssl, intl, zip), Composer 2.9.4 từ bin Laragon, không có trên PATH mặc định. Node 24.14.0, npm 11.9, Git 2.53.
M0, M1, M2, M2b, M3, M4, M5 và M6 đạt nghiệm thu local. Chọn Laravel 13, SPA tách thư mục cùng origin qua proxy. Tạo mới nhaminh_local. Tách bảng membership ngay M0, M1 bổ sung policy, lời mời và tùy chọn.
## M0 • Đã nghiệm thu
- File mới ở gốc gồm README, AGENTS, DESIGN_SYSTEM, DATABASE_DESIGN, DEPLOYMENT, .htaccess, .gitignore, docs/*.md. backend Laravel 13.46, migration create_spaces, DatabaseSeeder, routes/api, FoundationTest. frontend gồm src, e2e, cấu hình Vite/TS/ESLint, lock và license font.
- MySQL migrate --seed thành công (4 migration, 3 user, 3 hộ, 1 nhóm). GET qua Vite và trực tiếp đều ok. Apache localhost/nhaminh/PROJECT_PLAN.md trả 403.
- php artisan test 1 test 6 assertions, Pint, ESLint, vue-tsc, Vitest 1, Vite build và Playwright Chrome 360/1366px 2/2 đạt. Lần đầu gọi artisan trước khi Composer hoàn tất thiếu autoload, đã chạy lại thành công.
- JS 724 kB cảnh báo kích thước, tối ưu import ở M1. Chưa kiểm thử host hay thiết bị thật. Tiếp theo M1 xác thực và quyền.

## M1 • Đã nghiệm thu local
- M0 commit 1692eb9. M1 thêm backend/app/Spaces/Space.php, AccountController, SpaceController, InvitationController, Gate trong AppServiceProvider, middleware bootstrap, routes/api, Sanctum 4.5 và lock, migration create_access_controls, AccessTest, OnboardingTest và bảo vệ TestCase. Frontend thay Home, theme, main, thêm src/account, e2e/access, cập nhật cấu hình, format và lock. Cập nhật README, DATABASE_DESIGN, docs/API, SECURITY, UAT.
- Xác thực cookie cùng origin, đổi mật khẩu, chọn không gian, tạo nhóm/hộ, phân quyền và audit. Mã mời dùng một lần trong 48 giờ, nhập thủ công. Đích có tài khoản phải đăng nhập đúng email. Không xác minh hộp thư qua SMTP. Không đăng ký công khai. Settings gồm mật khẩu và không gian mặc định theo tài khoản.
- MySQL 8.4.3 có 5 migration đã chạy, 15 bảng InnoDB utf8mb4. Thử CHECK trong transaction từ chối cả thiếu và thừa phạm vi, chấp nhận một nhóm, rollback còn 0 dòng thử. Apache trả 403 cho .env và .local/demo.txt. POST login thiếu CSRF trả 419.
- php artisan test 7/7 với 79 assertions (SQLite memory). Phủ quyền chéo, owner/viewer, mời người mới và tài khoản hiện có, hết hạn, thu hồi, dùng lại, giới hạn đăng nhập, mật khẩu. Pint --test, composer validate, ESLint 10, vue-tsc, Vitest 2/2, Vite build 410,48 kB JS và npm audit đạt. Playwright Chrome với MySQL thật 4/4 ở 360 và 1366px, kiểm tra đăng nhập, ID hộ khác, chọn và tải lại, thoát rồi 401. Cài sạch từ Git index trong thư mục tạm, composer install và PHPUnit đạt, npm ci và build đạt trước khi nâng ESLint 9 lên 10 do cảnh báo hết hỗ trợ. Đã chạy lại kiểm thử frontend với ESLint 10.
- Đã sửa lỗi guard giữ trạng thái giữa các request test, lỗi 500 khi khách gọi /me thiếu Accept và lỗi biên dịch handler Vue sau format. Không còn test thất bại. Cảnh báo màu terminal không ảnh hưởng kết quả.
- Local dùng artisan serve và Vite proxy, chưa thử vhost riêng, InfinityFree, AZDIGI, Android/iOS hoặc UAT gia đình. Kiểm thử lời mời ở API, chưa E2E trọn luồng mời. Chưa có file, export hoặc tài chính để test quyền các module đó. Mật khẩu seed lần đầu ở .local/demo.txt chỉ trên máy, Git bỏ qua. Không triển khai production.
- Tiếp theo M2 kiểm chứng thư viện âm lịch Việt UTC+7, làm shell, lịch, sự kiện và nhắc việc. M2b xem ngày và tử vi theo 8.1 sau khi M2 đạt. M3 PWA, inbox, scheduler và push chưa thực hiện.

## M2 • Đã nghiệm thu local ngày 14/12/2026
- Backend thêm migration create_calendar, app/Calendar, CalendarController, Gate write-event, routes/calendar.php, bảng tháng và giấy phép trong resources, CalendarTest. Frontend thêm src/calendar, scripts/lunar.mjs, sửa Home và Spaces, lockfile và e2e/access. Cập nhật README, DESIGN_SYSTEM, DATABASE_DESIGN, docs/API, UAT và [CALENDAR](docs/CALENDAR.md).
- Chọn vietnamese-lunar 2.3.0 MIT và bảng tháng tạo trước cho Laravel. UI tiếng Việt dùng Be Vietnam Pro, menu dưới điện thoại và sidebar desktop, chi tiết riêng khi hẹp. Trang chủ, tháng, ngày lễ tiêu biểu, đổi ngày, tạo/sửa/xóa chuỗi, nhắc khi mở, hoãn và hoàn thành theo cá nhân. Owner quản lý cả lịch không gian, member quản lý việc mình tạo, viewer chỉ cập nhật trạng thái nhắc riêng. Ngày cả ngày UTC+7, lịch 2000–2099.
- php artisan migrate và migrate:status trên MySQL 8.4.3 đạt 6/6 migration. php artisan test 12/12, 157 assertions trên SQLite memory, gồm 5 test M2. Kiểm tra phân quyền chéo, mất quyền sau gỡ thành viên, ngày 31, 29/2, chuyển năm, tháng 6 nhuận 2025, 29/30 âm, Tết 2026 và hoãn qua nửa đêm. Pint --test đạt.
- npm run lint, typecheck, test (5/5, gồm round-trip 36.525 ngày), build (JS 436,94 kB, gzip 154,13 kB) đạt. npm run e2e 4/4 Chrome 360×800 và 1366×800 qua Vite + MySQL. Đã kiểm tra ảnh chụp và chỉnh chi tiết mobile thành trang riêng, chạy lại đạt. Luồng thử gồm đăng nhập, chuyển phạm vi, đổi âm sang dương, thêm việc, hoàn thành, xóa, đăng xuất. DB sau thử có 0 events và 0 reminder_states.
- Không còn lỗi kiểm thử đã biết. Chỉ đối chiếu nguồn độc lập một số mốc, chưa UAT thiết bị thật hoặc hosting. Một mốc nhắc 0–30 ngày, sự kiện cả ngày, chỉnh cả chuỗi, chưa có giờ hẹn, push hoặc chạy nền. Chưa triển khai M2b, M3. Tiếp theo M2b cần chốt nguồn, giấy phép, phương pháp và test mục 8.1.

## M2b • Đã nghiệm thu local ngày 14/12/2026
- Từ M2 0b6f773, thêm frontend/src/calendar/almanac gồm DayView, ZodiacView, calculate, culture, CSS và Vitest. Sửa CalendarShell, store tài khoản và E2E. Backend thêm migration 000004, CalendarBasisTest, cập nhật AccountController và routes/api. Cập nhật README, DESIGN_SYSTEM, DATABASE_DESIGN, docs/API, docs/UAT và [nguồn, phương pháp](docs/ALMANAC.md).
- Hai tab mới cùng lịch M2. Hiển thị Can Chi, tiết khí gần đúng UTC+7, ngày và 12 giờ theo Hiệp Kỷ. Cho phép lưu riêng cách xác định tháng. Bộ lọc 5 mục đích dùng khung giờ tiện sắp xếp có thể điều chỉnh. Tử vi tra 12 con giáp, năm sinh âm và năm xem 1900–2099, có ghi chú văn hóa. Không lưu năm sinh. Chưa có nguồn phù hợp cho luận giải vận hạn hoặc phân loại riêng từng nghi lễ, đã hiển thị thiếu dữ liệu.
- php artisan migrate và migrate:status MySQL 7/7. Pint --test, php artisan test 13/13 (169 assertions trên SQLite memory, gồm 12 kiểm tra tùy chọn cá nhân), ESLint, vue-tsc, Vitest 9/9, Vite build JS 460,93 kB gzip 162,56 kB đều đạt. Playwright Chrome 4/4 với MySQL 360×800 và 1366×800. Kiểm tra ảnh chụp UI, tháng nhuận, 12 giờ, lọc, thiếu luận giải và quyền riêng tư. Không phát sinh XHR/fetch khi nhập năm, không ghi năm vào URL hoặc web storage, rời tab xóa ô nhập. Đã sửa Thêm nhanh chọn đúng ngày tra cứu và chạy lại đạt.
- Không còn test thất bại. Mốc đối chiếu có giới hạn, không bảo đảm chính xác đến phút. Chưa thử điện thoại thật hoặc hosting. M3 là bước kế tiếp, chưa triển khai PWA, inbox, scheduler, Web Push.

## Cập nhật giao diện sau M2b • 14/12/2026
- Bỏ giới hạn 1.180px ở trang đã đăng nhập, sidebar 214–248px có thể thu còn 76px, thanh tài khoản trên cùng, menu dưới khi màn hình hẹp. Trang chủ có lịch nhỏ, hình minh họa, nhắc việc và phím tắt. Giảm bo góc, bổ sung Vuetify theme tối. Lựa chọn màu và độ rộng menu lưu theo trình duyệt.
- Thay Home.vue, main.ts, theme.css, CalendarShell, CSS lịch và tài khoản. Thêm Landscape, MiniCalendar, shell.css, ProfileForm, UserMenu. Thêm PUT /me/profile ở AccountController và routes/api, dùng lại users và sessions hiện có. Tên sửa trực tiếp, đổi email yêu cầu mật khẩu hiện tại. Không có migration mới vì đây là chỉnh giao diện và hồ sơ có sẵn, không mở milestone mới.
- ProfileTest và E2E đã mở rộng. Pint, PHPUnit 14/14 (182 assertions), ESLint, vue-tsc, Vitest 9/9, Vite build 474,99 kB JS và Playwright 4/4 đạt. Kiểm tra Chrome 360×800, 1366×800, thêm trang chủ 1920×920. Kiểm tra thu gọn, tải lại giao diện tối, lưu hồ sơ, mở form mật khẩu, đăng xuất, luồng lịch và đổi không gian. Sửa thông báo lưu bị xóa, test trùng tiêu đề Thành viên và xác thực email trùng khác chữ hoa.
- README, DESIGN_SYSTEM, docs/API và docs/UAT đã cập nhật. Đổi email được kiểm thử bằng PHPUnit, không gửi thư xác minh. Chưa thử thiết bị thật hay hosting. M3 vẫn chưa triển khai.

## M3 • Đã nghiệm thu local ngày 14/12/2026
- Sau giao diện 915993c. Backend thêm migration 000005, config/reminders, app/Reminders/{Inbox,Batch,Push}, InboxController, PushController, InboxTest. Sửa AccountController, CalendarController, routes/api, routes/console, .env.example và Composer. Ba bảng mới cho thông báo, thiết bị và trạng thái gửi. Phân quyền theo người và tư cách thành viên hiện tại, xử lý theo ngày Việt Nam, đồng bộ khi mở, Scheduler 5 phút với khóa và giới hạn từng đợt.
- Frontend thêm src/reminders, sw.ts, scripts/icons.mjs, public/icon-*.png, e2e/pwa.spec.ts. Sửa Home, health, account/store, CalendarShell, shell.css, index.html, Vite, Playwright, package và e2e/access. Chuông theo phạm vi, mở ngày, đánh dấu đọc, cài đặt từng thiết bị và hướng dẫn cài. Cập nhật README, DEPLOYMENT, DESIGN_SYSTEM, DATABASE_DESIGN, docs/API, CALENDAR, SECURITY, UAT.
- MySQL migrate và migrate:status đạt 8/8. Composer validate, Pint --test, php artisan test đạt 19/19, 262 assertions trên SQLite memory. Đã chạy schedule:list, schedule:run và reminders:run với cờ tắt. Thử VAPID và mã hóa thật với Guzzle MockHandler, khóa sinh tạm. Kiểm tra 404/410, 429, 503, thử lại giới hạn, chống trùng, gỡ quyền trước lần thử lại, viewer, lịch âm, hoãn, hoàn thành và cách ly người nhận. Windows cần OPENSSL_CONF trước khi khởi động PHP theo README.
- ESLint, vue-tsc, Vitest 9/9, Vite build và SW 18 mục 977,78 KiB đạt. Chrome Playwright 8/8, gồm 360×800 và 1366×800, kết nối MySQL, xem ảnh hộp thông báo và giao diện ngoại tuyến. Đã chuyển kiểm tra cài từ chế độ ẩn danh sang hồ sơ tạm, cài rồi gỡ PWA trên Chrome desktop. Xác nhận reload ngoại tuyến từ SW và Cache Storage không có API/Sanctum. Đã sửa trạng thái khi navigator.onLine vẫn báo có mạng.
- Không còn bài thử thất bại. MVP M0–M3 đạt phạm vi local. Chưa thử cập nhật giữa hai bản khi đang nhập form, Android/iOS thật, Cron hosting và Push ra mạng. Cờ tự động và Push vẫn tắt. Ngoại tuyến chỉ mở giao diện. Đồng bộ bù 7 ngày, hiển thị 30 ngày, Push từ 08 giờ, có thể trễ và không đảm bảo nhận trên thiết bị. Bước tiếp theo là UAT theo docs/UAT trước khi công bố. Chưa triển khai M4 hoặc production.

## Mở rộng hộp sự kiện sau M3
- Sửa frontend/src/calendar/calendar.css, frontend/e2e/access.spec.ts và DESIGN_SYSTEM.md. Tăng chiều rộng tối đa từ 520 lên 800px, cho phép cuộn dọc. Không đổi API hay DB.
- Đạt Pint, PHPUnit 19/19, ESLint, vue-tsc, Vitest 9/9, build PWA và Playwright Chrome 8/8. Hộp thêm và sửa rộng 800px trên màn hình 1366px, 336px trên màn hình 360px giả lập. Chưa kiểm tra điện thoại thật.

## Chuẩn hóa chọn ngày và danh sách Vuetify 3
- Thêm frontend/src/calendar/DateField.vue dùng VDatePicker và VDialog, sửa CalendarShell, Editor, DayView, ZodiacView, calendar.css và main.ts. Chuyển các danh sách sang VSelect. Giữ dialog sự kiện 800px và ngày API YYYY-MM-DD. Không đổi DB hay API.
- Ghi quy định cho các module sau trong AGENTS.md và DESIGN_SYSTEM.md. Cập nhật frontend/eslint.config.js và e2e/access.spec.ts. Thử mẫu sai qua stdin, ESLint bắt đủ hai lỗi. Sửa nhãn dialog trùng với ô ngày và tách VDatePicker thành gói riêng 23,64 kB, JS chính còn 488,69 kB.
- Pint, PHPUnit 19/19, ESLint, vue-tsc, Vitest 9/9, build PWA và Playwright Chrome 8/8 đạt. Kiểm tra chọn tháng, ngày, lặp âm lịch, tháng nhuận, ngày thiếu, Enter và Escape, xem ảnh giao diện 360px. Chưa thử điện thoại thật. Bước tiếp theo là kiểm tra khi UAT trên thiết bị.

## M4 • Đã nghiệm thu local ngày 14/12/2026
- Backend thêm migration 000006, app/Finance/{Book,Entries,Report}, FinanceController, routes/finance.php, FinanceTest. Cập nhật AppServiceProvider, routes/api.php, Composer và lock với OpenSpout. Sổ theo cá nhân hoặc hộ, mặc định tắt. Chủ sổ quản lý cấu hình, ví, danh mục, ngân sách và xuất. Member ghi và sửa/xóa của mình, viewer chỉ đọc. Không có sổ đại gia đình.
- Frontend thêm src/finance/{BookView,BookEditor,ExpenseChart,ledger,ledger.test} và e2e/finance.spec.ts. Sửa CalendarShell, shell.css, package và lock. Ghi nhanh VND, chuyển ví hai dòng, lặp tháng, lọc ngày, tổng thu chi, ngân sách tháng của ngày cuối bộ lọc, ECharts, CSV UTF-8 và XLSX. Cập nhật README, AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT và docs/API, SECURITY, UAT.
- MySQL 8.4.3 migrate 9/9. Thử dữ liệu giả trong transaction MySQL, kiểm tra số dư âm, tổng, chuyển ví, hai định dạng xuất và khóa với kết nối thứ hai. Rollback xong xác nhận 0 sổ, 0 giao dịch. Composer validate, Pint --test và php artisan test 24/24 (411 assertions) đạt. Trong đó 5 bài FinanceTest gồm kiểm tra khác hộ, cá nhân, viewer, thu hồi quyền, lọc kỳ, export an toàn, chống trùng, sửa version cũ, rollback khi đổi ví sai, cuối tháng, 100.000 dòng giả 5 năm, phân trang và EXPLAIN trên SQLite memory. Không coi đây là benchmark MySQL.
- ESLint, vue-tsc, Vitest 10/10, Vite build, PWA 24 mục và Playwright Chrome 10/10 với 4 worker đạt. E2E M4 chạy trên bản build 4173 với PHP và SQLite tạm riêng ở 360px và 1366px. Đã xem ảnh, đưa số dư và ngân sách lên trước danh sách trên màn hình hẹp. Sửa lỗi truy vấn cột ngày trùng khi nối giao dịch nhận, lỗi định dạng Pint và chạy lại đạt.
- Giới hạn gồm 12 chữ số mỗi khoản, ngân sách chung theo tháng, chỉ lặp thu/chi hằng tháng khi người có quyền ghi mở sổ. Tắt sổ dừng lịch lặp và giữ lịch sử. Không kết nối ngân hàng. Chưa thử điện thoại hay hosting thật. npm audit --omit=dev không có cảnh báo. npm audit toàn bộ báo 4 mức trung bình trong chuỗi vite-plugin-pwa, workbox-build, glob, minimatch. Chưa ép hạ phiên bản công cụ build. Bước sau là thử nghiệm nội bộ và theo dõi bản sửa công cụ. M5 chưa triển khai.

## M5 • Đã nghiệm thu local ngày 14/12/2026
- Từ M4 bdfa3e2. Thêm migration 000007, app/Activities/{Family,Group,Plan,Split}, ActivityController, routes/activities.php, ActivitiesTest. Sửa SpaceController, AppServiceProvider và routes/api.php. Có kèo, đề xuất, đổi phiếu, chốt, tham dự, việc cần làm, nhóm chi liên kết hoặc độc lập, chọn người hoặc hộ chủ động công bố, 4 cách chia, hủy chi có lịch sử và đối chiếu hai bên. Không truy cập ví riêng.
- Frontend thêm src/activities/{ActivitiesView,PlanView,GroupView,ExpenseForm,types,types.test}. Sửa CalendarShell, thêm e2e/activities.spec.ts, tách e2e/sandbox.ts dùng chung với finance.spec.ts. Cập nhật AGENTS, README, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, docs/API, SECURITY và UAT.
- MySQL migrate 10/10. Kiểm tra trong transaction với 3 chủ hộ giả, biểu quyết, chốt, tổng 6.300.000đ, chỉ C trả A 900.000đ. Xác nhận nhận đủ và thử kết nối thứ hai tranh khóa nhóm. Rollback xong kiểm tra 0 kèo, nhóm chi, khoản chi và thanh toán thử còn lại.
- Pint --test, PHPUnit 30/30 (551 assertions, SQLite memory), ESLint, vue-tsc, Vitest 11/11, Vite build, SW 27 mục và Playwright 12/12 (4 worker) đạt. Kiểm tra quyền chủ đại gia đình ngoài nhóm chi, khác nhóm, viewer, gỡ thành viên, làm tròn, tổng đúng 4 cách, phiếu lặp, đối chiếu trùng, từ chối, rút, hủy và nhật ký. Sửa định dạng PHP và thiếu import DB trong bài thử audit rồi chạy lại đạt. Chrome với 360px và 1366px dùng hai tài khoản trên SQLite tạm cho M5, đối chiếu khoản 100.001đ, đã kiểm tra ảnh kèo và nhóm chi.
- Hạn chế hiện tại gồm 2–100 thành viên cố định, 1.000 khoản mỗi nhóm tính cả hủy, mỗi người đại diện một phần. Chỉ xác nhận toàn bộ đề xuất, không tự chuyển tiền, không tích hợp QR tùy chọn hay đối soát ngân hàng. Cập nhật thay đổi của người khác qua Làm mới. Chưa thử trên điện thoại thật hoặc hosting. Bước sau là UAT nội bộ. Chưa thực hiện M6.

## Làm phong phú lịch và thu chi trước M6
Thêm biểu tượng và kiến thức lịch, thẻ con giáp, danh mục tài chính gợi ý. Thêm Categories và endpoint bổ sung an toàn cho sổ cũ. Sửa bài thử không giả định ID danh mục khi tăng danh sách. PHPUnit 30/30, Vitest 11/11, typecheck, lint và build đạt. Không thêm luận giải dự đoán thiếu nguồn.

## M6 • Nghiệm thu local ngày 14/12/2026
- Sau commit giao diện d39d78d, thêm tool_records, family_relationships, tool_logs, tool_attachments và tool_audits qua migrations 000008–000009. MySQL đủ 12 migration. Backend thêm Registry, ToolController, routes/tools và ToolsTest, cập nhật routes/api.
- Frontend thêm src/tools gồm ToolsView, config, Calculators, calculate và calculate.test. Sửa CalendarShell, DateField để chọn ngày sinh từ 1900. Thêm e2e/tools, cải thiện dọn máy chủ thử trong sandbox khi trang đóng. Giao diện Vuetify và font Be Vietnam Pro. Gia phả duyệt theo nút người và các liên kết, chặn chu trình. Tài sản có hóa đơn riêng tư. Xe có nhật ký xăng/sửa/bảo dưỡng, mốc km, hạn ngày. Khoản định kỳ có hồ sơ kỳ và lịch sử thanh toán. Bộ tính chỉ dùng trên máy, không lưu.
- Kiểm tra MySQL trong transaction, tạo quan hệ, từ chối chu trình, gắn sự kiện lunar và khóa đại gia đình từ kết nối thứ hai. Rollback, xác nhận tool_records local trống. Không thêm dữ liệu thật. Cập nhật AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, SECURITY và UAT.
- Pint, PHPUnit 33/33 (593 assertions), ESLint, vue-tsc, Vitest 12/12 và build PWA 30 mục đều đạt. Playwright Chrome 14/14 với 4 worker, gồm sổ gia đình 360px và 1366px. Đã xem ảnh gia phả và nhật ký xe. Sửa bài thử chờ đổi không gian và lưu nhật ký, cho phép hồ sơ có details rỗng, vô hiệu trường khi lưu. Bộ tính kiểm tra lãi đơn, lãi vay, lãi suất bằng 0, phần dư và giới hạn đầu vào. Sau thêm giới hạn kết quả quá lớn, chạy lại lint, typecheck, Vitest và build đạt.
- Giới hạn phiên bản đầu gồm gia phả dạng danh sách và liên kết tương tác, chưa có sơ đồ kéo thả nhiều thế hệ. Mỗi hồ sơ gắn một lịch nhắc được chọn, không tự tạo tất cả ngày hạn. Chu kỳ hóa đơn lưu để đối chiếu, lịch lặp chọn riêng, không tự chuyển hạn sau khi trả. Km chỉ cảnh báo trong hồ sơ khi mở, không có thông báo nền theo km. Nhật ký và hồ sơ chưa có thao tác xóa. Không nhúng dữ liệu sinh thật hoặc dự báo tử vi. Bộ tính dùng giả định kỳ tháng và làm tròn ước tính. Chưa thử thiết bị thật, hosting hay gửi Push thật. Bước sau là UAT nội bộ, chưa thực hiện M7.

## Hoàn thiện M6 • 15/12/2026
Migration 000010 đã áp dụng MySQL, đủ 13 migration và không thêm hồ sơ local. Thêm Maintenance, FamilyTree, ToolExtensionTest. Sửa Registry, ToolController, routes/tools, ToolsView, config, bài E2E tools và tài liệu. Gia phả xếp theo thế hệ có zoom và chọn người. Thêm 8 hạn nhắc bổ sung, sửa chi phí nhật ký, xóa hồ sơ kèm tệp sau commit, chuyển kỳ hóa đơn theo ngày gốc và hoàn kỳ cuối khi xóa. Giữ version và khóa không gian. Chi phí nhật ký sửa được, chỉ số odo/ngày đã ghi không sửa qua thao tác này.
Pint, PHPUnit 35/35 (621 assertions), Vitest 12/12, lint, typecheck, build và E2E 14/14 đạt. Hai bài Chrome riêng đã kiểm tra thế hệ 2 và zoom 110% trên 360/1366px. Điều kiện M6 local đã đạt để bắt đầu M7. Vẫn chưa thử điện thoại thật, sơ đồ chưa kéo thả vị trí tự do. Nhắc km hiện trong hồ sơ; Push dựa hạn ngày M3.

## M7a • Căn bếp nghiệm thu local ngày 15/12/2026
M7 bắt đầu theo từng phân hệ, chưa đánh dấu toàn bộ M7 hoàn thành. Đã làm kho món của hộ, lọc tên/nguyên liệu không dấu, chọn món ngẫu nhiên, thực đơn tuần và danh sách đi chợ. Migration 000011 đã chạy, MySQL đủ 14 migration. Thêm Recipes, KitchenController, routes/kitchen, KitchenTest và src/kitchen (KitchenView, RecipeEditor, types, types.test). Sửa CalendarShell, routes/api, thêm kitchen.spec và cập nhật AGENTS, README, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, docs/API, SECURITY, UAT.
Kiểm thử MySQL trong transaction với hai bữa cùng món, cộng đúng 6 quả trứng, sau rollback xác nhận recipes, meal_plans, shopping_items đều trống. Không nhập dữ liệu thật. Kiểm tra khóa hộ, FK ghép hộ/món, quyền owner/member/viewer, version, danh sách riêng theo tuần và không ghi nội dung vào audit. Pint và PHPUnit toàn bộ 38/38 (672 assertions), lint, typecheck, Vitest 13/13, build PWA 32 mục đạt. Ba bài KitchenTest chạy lại sau quota 500 mục/tuần đạt. Đã sửa lọc chữ Đ không dấu và handler template sau định dạng.
Chrome E2E toàn bộ 16/16 với 4 worker, 360px và 1366px. M7 kiểm tra bổ sung món, lọc, chọn ngẫu nhiên, xếp bữa, tạo đi chợ, đánh dấu mua, thêm mục thủ công, tạo/xóa công thức. Đã xem ảnh thực đơn và đi chợ.
Giới hạn M7a gồm 6 món gợi ý chưa kèm cách nấu, 500 món/hộ, 1 món chính mỗi buổi, nguyên liệu theo lượng của khẩu phần gốc, chưa nhân số người hoặc quy đổi đơn vị. Chọn ngẫu nhiên bằng nút, chưa có vòng quay đồ họa. Thực đơn thay đổi cần người dùng tạo lại đi chợ. Dữ liệu chia sẻ trong hộ, không đồng bộ offline. Chưa thử điện thoại thật. Phần tiếp theo đề xuất là Tủ lạnh và nhắc hết hạn, chưa triển khai Giá lần trước, Đồ cất đâu, Sổ tay hoặc dữ liệu trẻ em.
Bổ sung sửa kỳ nhắc hóa đơn ở commit 79a8b5d, chỉ một lần tại kỳ kế tiếp để tránh lịch lệch ngày cuối tháng. Đã chạy lại đầy đủ backend 38/38, 672 assertions. M7a không yêu cầu thiết lập dịch vụ mới.

## M7b • Tủ lạnh nghiệm thu local ngày 15/12/2026
Thêm migration 000012, PantryController, PantryTest, PantryView và pantry.spec. Sửa KitchenController, routes/kitchen, KitchenView và AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, SECURITY, UAT. Quản lý tối đa 500 lô mỗi hộ, lượng nguyên theo đơn vị, ngăn mát/đông/kệ, hạn tùy chọn, nhắc trước 3 ngày, dùng bớt và xóa. Member/owner ghi tồn dùng chung, viewer đọc. Version chặn yêu cầu cũ và tồn âm. Hết lô hoặc xóa gỡ nhắc, sửa cùng hạn giữ event và trạng thái đọc.
Từ lô tìm món, hoặc tạo đi chợ có trừ tồn còn phù hợp. Tính bữa theo ngày, lô gần hạn trước, loại lô hết hạn trước ngày bữa và trước hôm nay. Không thay tồn thật trong phép tính, không đổi đơn vị hay tự nhận tên gần giống. Có bộ lọc trạng thái và tìm tên.
MySQL đủ 15 migration. Kiểm tra transaction MySQL gồm tạo lô có event, món 3 quả trừ tồn 2 ra thiếu 1, dùng hết gỡ event. Rollback xác nhận pantry/recipes không có dữ liệu thử. Pint, PHPUnit 42/42 (731 assertions), lint, typecheck, Vitest 13/13, build PWA 32 mục và Chrome Playwright 18/18 (4 worker) đạt. Đã xem ảnh mobile và thử 360/1366px. Kiểm tra mốc ngày Việt Nam UTC 17:01, expiry tương lai, khác đơn vị, quyền khác hộ, viewer, version cũ, không tính trùng tồn và không ghi nội dung nguyên liệu vào audit.
Giới hạn gồm lượng nguyên theo đơn vị có sẵn, không tự nhập từ hóa đơn, không gợi ý y tế hoặc đánh giá chất lượng. Tồn là chia sẻ toàn hộ, tự ghi mỗi lần sử dụng. Push thật còn tắt như M3, lịch/inbox hoạt động khi mở app. Chưa thử điện thoại thật hoặc hosting. M7 chưa hoàn tất toàn bộ; Giá lần trước, Đồ cất đâu và Sổ tay còn lại.

## M7c • Giá lần trước và OCR hóa đơn nghiệm thu local ngày 15/12/2026
Thêm migration 000013, PriceController, PricesTest, tab PriceView, ReceiptImport, OCR worker wrapper và parser receipt. Nhập ảnh từ Tủ lạnh hoặc Giá lần trước, có preview, chữ nhận dạng, dòng sửa được, chọn đưa vào tủ và xác nhận. Lưu giá và tạo lô cùng transaction, chặn UUID và hash ảnh trùng trong hộ. Hủy dòng giá giữ tồn đã nhập. So sánh cùng tên/đơn vị theo lần trước, đơn giá tính bằng BigInt, g/ml quy về 100 đơn vị.
Cài tesseract.js 7.0.0, core 7.0.0 và ngôn ngữ vie/eng 1.0.0 từ npm, giữ lock. Thêm prepare-ocr.mjs, postinstall và build chuẩn bị static /ocr, tổng 24.786.849 bytes. Bỏ /ocr khỏi SW precache và Git, copy giấy phép. Core/ngôn ngữ cùng origin, không gửi ảnh, không lưu ảnh/OCR text server hoặc web storage. Worker dừng khi rời form, preview blob URL thu hồi. Sửa dữ liệu làm mất dấu xác nhận. Không nhận PDF/HEIC hoặc ảnh >10 MB/30 megapixel.
MySQL migrate đủ 16. Thử transaction với batch, tạo một lô, nhập lặp trả 409, lần mua tiếp tăng tổng từ 30.000 lên 40.000 có previous 30.000. Rollback xác nhận purchase_batches, purchase_prices, pantry trống. Composer validate và npm audit --omit=dev đạt, thư viện runtime không có cảnh báo. Các cảnh báo build PWA trước đây chưa xử lý ép phiên bản.
Pint, PHPUnit 44/44 (754 assertions), lint, vue-tsc, Vitest 15/15, build PWA 33 mục (không tính mô hình) và Playwright Chrome 20/20 (4 worker) đạt. OCR thật đọc ảnh giả có 2 quả và 0,5kg → 500g. Xác nhận không POST trước duyệt, không request HTTP ra ngoài loopback, không tên hàng trong web storage. Xem ảnh duyệt và lịch sử giá ở 360/1366px. Có kiểm tra parser, số tiền nguyên, tổng rollback khi một dòng sai, tenant/viewer và hủy giá không giảm tồn.
Tệp chính thêm gồm backend/app/Http/Controllers/PriceController.php, migration 000013, PricesTest; frontend/src/kitchen/{PriceView,ReceiptImport,ocr,receipt,receipt.test}, scripts/prepare-ocr, e2e/receipt-image và receipt.spec. Sửa PantryView, KitchenView, routes/kitchen, package/lock, vite.config, .gitignore. Cập nhật tài liệu ở gốc, docs/API, SECURITY, UAT và mới docs/RECEIPTS.md.
Giới hạn OCR chỉ là gợi ý, không có tỷ lệ chính xác công bố. Chưa thử hóa đơn bán lẻ hoặc camera điện thoại thật, ảnh mờ/nhiều cột, chưa offline OCR. Không tự suy ra hạn, tạo nhắc hoặc ghi M4. Hash chỉ chống cùng bytes, không nhận mọi hóa đơn trùng. Giá so theo tên/đơn vị, không tự chuẩn hóa thương hiệu hoặc khuyến mãi. M7 còn Đồ cất đâu và Sổ tay, chưa triển khai.

## M7d • Đồ này cất đâu nghiệm thu local ngày 15/12/2026
Thêm migration 000014, ItemController, routes/items, ItemsTest, ItemsView và items.spec. Sửa routes/api, CalendarShell và README, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, docs/API, SECURITY, UAT. Tìm tên hoặc vị trí phòng/tủ/ngăn, lọc phòng và trạng thái, tạo/sửa/xóa, cho mượn và nhận lại giữ lịch sử. Owner quản lý mọi đồ của hộ, member quản lý đồ mình tạo, viewer đọc. Version và khóa hộ chống ghi đè, một đồ chỉ có một lượt chưa trả, không xóa khi đang mượn.
MySQL đủ 17 migration. Thử transaction MySQL tạo vị trí, cho mượn, nhận lại và xem lịch sử; rollback xác nhận items/loans trống. Kiểm thử mới ItemsTest 2/2, Chrome 2/2 (360/1366px), sau đó chạy bộ kiểm tra chung một lần đạt Pint, PHPUnit 46/46 (789 assertions), lint, typecheck, Vitest 15/15, build PWA 35 mục và Playwright 22/22. Đã xem ảnh mobile. Sửa kỳ vọng bài thử GET không có route chi tiết và cú pháp định dạng template trước khi chạy hồi quy.
Giới hạn gồm một hồ sơ cho một đồ hoặc bộ đồ, tối đa 1000 đồ/hộ, tên người mượn tự nhập và không có xác minh giao trả hay thông báo tự động. Xóa hồ sơ xóa lịch sử, cần xác nhận. Chưa thử điện thoại thật hoặc hosting. M7 còn Sổ tay gia đình và các nhóm tùy chọn theo kế hoạch.

## M7e · Sổ tay gia đình nghiệm thu local ngày 15/12/2026
Thêm migration 000015 tạo contacts, ContactController, routes/contacts, ContactsTest, ContactsView và contacts.spec. Sửa routes/api, CalendarShell, AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, SECURITY và UAT. Liên hệ nhóm sửa chữa/gara/cửa hàng/dịch vụ/khác; tìm tên, đơn vị, điện thoại, địa chỉ, ghi chú, lọc nhóm và phạm vi, phân trang 24, tối đa 1000/hộ. UI responsive dùng Vuetify, dialog 800px và Be Vietnam Pro. Nút gọi/soạn thư/mở website do người dùng bấm.
Mặc định riêng trong sổ hộ, xác nhận trước chia sẻ toàn nội dung. Tác giả đổi phạm vi, owner sửa/xóa liên hệ chia sẻ, member sửa/xóa của mình, viewer chỉ đọc. Owner không đọc được private của người khác; membership hiện hành bắt buộc. Version, khóa hộ/membership và transaction bảo vệ ghi. Audit không lưu nội dung liên hệ, website chỉ http/https, API no-store.
MySQL đủ 18 migration. Thử transaction tạo liên hệ riêng bằng tài khoản giả, kiểm tra chủ hộ không thấy, chia sẻ thì thấy, thu hồi thì mất; rollback xác nhận contacts trống. Tài khoản demo B hiện là viewer nên lệnh thử đầu bị chặn đúng quyền; lượt thử sau chỉ đổi vai trò tạm bên trong transaction rồi rollback cả vai trò, không sửa dữ liệu demo lâu dài.
Pint, PHPUnit 49/49 (824 assertions), ESLint, vue-tsc, Vitest 15/15, build PWA 39 mục và Chrome Playwright 24/24 với 4 worker đều đạt. ContactsTest mới 3 test/35 assertions và E2E riêng mobile/desktop 2/2. Đã xem ảnh mobile 360px, E2E cũng chạy 1366px. Kiểm tra khác hộ, private, chia sẻ/thu hồi, owner/member/viewer, version cũ, dữ liệu không hợp lệ, tel href và audit không có số liên hệ. Không còn test thất bại; có cảnh báo môi trường NO_COLOR/FORCE_COLOR không ảnh hưởng kết quả.
Giới hạn: riêng tư gắn với hộ, rời hộ mất quyền xem cả mục riêng; chưa chọn chia sẻ từng người hoặc đại gia đình. Không import/export/sync danh bạ, không gọi/gửi thật. Thu hồi cần làm mới phiên đang mở và không thu hồi bản đã đọc/sao chép. Xóa thật, chưa có thùng rác. Chưa thử điện thoại thật hoặc hosting. Bước tiếp là người dùng UAT bằng dữ liệu giả theo docs/UAT.md; các nhóm M7 tùy chọn còn lại chỉ triển khai theo nhu cầu, không đánh dấu toàn M7 hoàn tất và chưa triển khai production.

## M7f · Checklist du lịch / về quê nghiệm thu local ngày 15/12/2026
Sau Sổ tay, chọn module checklist trong nhóm P3 để tiếp tục M7 theo yêu cầu chung của người dùng. Giữ module độc lập trong không gian hộ, không thay PROJECT_PLAN.md hoặc thêm dependency. Môi trường kiểm tra: Laragon/Apache đang chạy, PHP 8.3.30, Composer 2.9.4, Node 24.14.0 và MySQL 8.4.3; Git sạch trước khi làm.
Thêm migration 000016 tạo trip_checklists, TripController, routes/trips, TripsTest, frontend/src/trips/TripView.vue và e2e/trips.spec.ts. Sửa routes/api, CalendarShell, AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, SECURITY, UAT và tệp trạng thái này. Dữ liệu JSON gồm 1–80 việc có UUID, nội dung và checked boolean; tối đa 200 chuyến/hộ, phân trang 12. Ngày khởi hành 2000–2099, tên/điểm đến/ghi chú và tìm kiếm. Mẫu Du lịch/Về quê/Tự soạn ở frontend; dùng mẫu cần xác nhận thay danh sách đang soạn. Sửa bình thường giữ đánh dấu của từng việc.
UI có tiến độ dạng số/thanh, vùng chạm checkbox 48px, card responsive và dialog 800px. DateField/VDatePicker và VSelect theo quy định, Be Vietnam Pro và theme chung. Tất cả dữ liệu chia sẻ toàn hộ, UI nêu rõ trước lưu. Owner/member cùng đánh dấu, chỉ owner hoặc người tạo sửa nội dung/xóa; viewer chỉ đọc. Mỗi lần ghi khóa hộ/membership, kiểm tra version chung và UUID việc nằm trong đúng checklist. Audit chỉ metadata, API no-store, không tự tạo lịch/nhắc hoặc truy cập thu chi.
MySQL đã chạy 19 migration. Thử transaction bằng dữ liệu giả: tạo chuyến, member đánh dấu, xác nhận version 2 và checked true, phiên version 1 bị 409, xóa thành công. Rollback xong bảng trip_checklists trống và vai trò demo B vẫn viewer; không ghi đè dữ liệu hiện có.
Kiểm thử tập trung TripsTest 3/3 (41 assertions) và Chrome mobile/desktop 2/2 đạt. Sau đó chạy bộ chung một lượt: Pint, PHPUnit 52/52 (865 assertions), ESLint, vue-tsc, Vitest 15/15, build PWA 41 mục và Playwright 26/26 với 4 worker đều đạt. Đã xem ảnh mobile 360px, E2E cũng chạy 1366px. Test mới kiểm tra mẫu Vuetify, chọn ngày, thêm việc, hai thành viên đánh dấu, sửa/xóa, version cũ, dữ liệu sai, trùng UUID, khác hộ, viewer và thu hồi membership. Không có test thất bại; cảnh báo NO_COLOR/FORCE_COLOR của môi trường không ảnh hưởng kết quả.
Giới hạn: chỉ dùng chung trong hộ, chưa giao việc riêng từng người/nhóm hoặc chia sẻ đại gia đình; ngày khởi hành chỉ hiển thị, không gửi nhắc. Không lưu offline, không import/export, không tự liên kết Lên kèo/thu chi. Xóa thật cả danh sách, cần xác nhận. Chưa thử điện thoại thật, theme tối bằng thao tác thủ công hoặc hosting. Bước kế tiếp là UAT theo docs/UAT.md; các module tùy chọn M7 còn lại theo nhu cầu người dùng. M8 chưa triển khai, production và gửi thông báo thật vẫn ngoài phạm vi được phép.

## M7g · Tiện ích full-width và đếm ngược ngày nghiệm thu local ngày 15/12/2026
Theo yêu cầu mở rộng trang Tiện ích và tiếp tục task, chọn Đếm ngược ngày quan trọng trong P3. Đã đọc kế hoạch/quy tắc, Git sạch trước sửa; PHP 8.3.30, Composer 2.9.4, Node 24.14.0, MySQL 8.4.3. Không thêm dependency, không thay PROJECT_PLAN.md.
Nguyên nhân trang Tiện ích hẹp là class editor giới hạn form. Tách frontend/src/calendar/UtilityHub.vue thành lưới thẻ full-width có icon, mô tả, focus bàn phím và hiển thị theo phạm vi; dùng lại điều hướng hiện có. Converter âm dương bên dưới tách hai cột desktop, xếp dọc mobile, giữ chức năng đổi ngày/tháng nhuận. Không áp max-width form cho hub. Đã xem ảnh giao diện 1920px sáng và 1366px tối; kiểm tra rộng >1500px ở màn 1920 và >900px ở 1366, mobile không tràn ngang.
Thêm CountdownController, migration 000017 tạo countdowns, routes/countdowns, CountdownsTest, frontend/src/countdowns/CountdownView.vue và e2e/countdowns.spec.ts. Sửa routes/api, CalendarShell, AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, SECURITY, UAT và trạng thái này. Countdown dùng chung trong hộ: 500 mục/hộ, 24/trang, tên/ngày/nhóm/ghi chú, tìm và lọc sắp tới (gồm hôm nay), đã qua hoặc tất cả. Ngày dương một lần 2000–2099; số ngày có dấu tính phía server từ đầu ngày Việt Nam, không lấy đồng hồ client. UI số ngày lớn, trạng thái hôm nay/đã qua, dialog 800px, DateField/VDatePicker và VSelect, Be Vietnam Pro/theme chung.
Membership hiện hành bắt buộc trước mọi truy vấn. Owner/member tạo, owner hoặc tác giả sửa/xóa, viewer chỉ đọc; không có quyền xuyên hộ qua đại gia đình. Khóa hộ/membership, version và transaction chống ghi đè. Audit chỉ metadata, API no-store. MySQL đủ 20 migration, thử tạo hôm nay days=0, sửa sang hai ngày sau days=2, phiên cũ bị 409 và xóa; rollback xong bảng countdowns trống, không ghi đè dữ liệu cũ.
Kiểm thử tập trung CountdownsTest 2/2 (34 assertions), gồm mốc UTC 17:01 sang ngày Việt Nam, ngày 29/2 năm nhuận, ngày không hợp lệ, bộ lọc, version và quyền khác hộ/member/viewer/thu hồi membership. E2E mới ban đầu thiếu chờ chuyển hộ và nhãn dialog trùng nhãn ô ngày; đã sửa bước chờ và đổi aria-label dialog thành Biểu mẫu cột mốc. Chạy lại E2E mới 2/2 đạt, sau đó bộ chung Playwright 28/28 với 4 worker đạt, bao gồm bộ đổi âm dương hiện có. Pint, PHPUnit 54/54 (899 assertions), ESLint, vue-tsc, Vitest 15/15 và build PWA 43 mục đều đạt. Không còn test thất bại; chỉ cảnh báo môi trường NO_COLOR/FORCE_COLOR không ảnh hưởng kết quả.
Giới hạn: countdown hiện chỉ dùng chung trong hộ, chưa cá nhân/đại gia đình, chưa lặp năm hoặc liên kết lịch/nhắc. Bấm Làm mới sau khi qua ngày hoặc để nhận dữ liệu vừa sửa từ phiên khác; xóa thật có xác nhận. Chưa thử điện thoại thật hoặc hosting. Bước tiếp theo là người dùng UAT hub sáng/tối và countdown bằng dữ liệu giả theo docs/UAT.md; M7 còn các nhóm tùy chọn theo nhu cầu, M8/production chưa triển khai.

## M7h · Quỹ tiết kiệm nghiệm thu local ngày 15/12/2026
Tiếp tục nhóm P3 sau đếm ngược theo yêu cầu người dùng. Dùng lại Book của M4 để bảo vệ phạm vi và cơ chế chủ động bật thu chi, không tạo mô hình tenant tài chính thứ hai hoặc tự bật sổ. Quỹ độc lập với ví/giao dịch M4, chỉ ghi chép thủ công và không chuyển tiền thật. Git sạch trước sửa; kiểm PHP 8.3.30, Composer 2.9.4, Node 24.14.0 và MySQL 8.4.3; không thêm dependency.
Thêm migration 000018 tạo savings_goals/savings_entries, SavingsController, routes/savings, SavingsTest, frontend/src/savings/SavingsView.vue và e2e/savings.spec.ts. Sửa routes/api, CalendarShell, UtilityHub, e2e/countdowns.spec (số thẻ tăng lên 9), AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, SECURITY, UAT và trạng thái này. Goal có tên, mục tiêu VND, ngày tùy chọn, ghi chú và version; khoản góp/rút bất biến có ngày, UUID, người ghi. Lịch sử và quỹ phân trang 24, tối đa 100 quỹ/sổ và 1000 khoản/quỹ.
UI card tiến độ, số dư/mục tiêu, lịch sử và dialog 800px; DateField và VSelect đúng quy định, Be Vietnam Pro/theme chung. Quỹ cá nhân chỉ chủ; quỹ hộ chia sẻ membership hiện hành kể cả viewer; đại gia đình không có quỹ. Chỉ sổ đang bật được đọc/ghi, sổ tắt GET chỉ enabled:false. Owner/member tạo/góp, owner hoặc tác giả quỹ rút/sửa/xóa quỹ trống; viewer chỉ đọc. Không hiện số tiền ở hub/home. Góp/rút không thay ví và không tạo giao dịch M4.
VND integer server, target/amount/balance trả chuỗi, frontend BigInt; mỗi khoản và số dư trong 0–999.999.999.999 đồng, target/khoản ghi lớn hơn 0. Khóa sổ/quỹ, version và UUID duy nhất trong sổ chặn ghi đè/trùng; FK ghép book_id/goal_id ngăn liên kết khác sổ. Không rút âm, không sửa/xóa khoản ghi và không xóa quỹ có lịch sử. Điều chỉnh bằng khoản ngược chiều kèm ghi chú theo quyền. Audit chỉ metadata, API no-store.
MySQL đủ 21 migration. Thử transaction tạo quỹ cá nhân giả, góp 500001, rút 1 ra số dư chính xác 500000/version 3, UUID lặp bị 409 và bảng transactions không đổi. Rollback xác nhận goals/entries trống, dữ liệu/env cũ giữ nguyên. SavingsTest tập trung 3/3 (60 assertions) đạt: quyền cá nhân/hộ/viewer/thu hồi membership, ID quỹ khác sổ, sổ tắt, duplicate/version, rút quá số dư, giới hạn tiền, ngày tương lai, giữ lịch sử và không thay ví.
Bộ kiểm tra chung đạt Pint, PHPUnit 57/57 (959 assertions, gồm FinanceTest), ESLint, vue-tsc, Vitest 15/15, build PWA 45 mục và Chrome Playwright 30/30 với 4 worker. E2E mới ban đầu nhấn Escape trước khi menu chọn mở ổn định làm đóng cả dialog; đã đổi bước thử sang chọn Góp vào quỹ, chạy riêng lại 2/2 rồi bộ chung đạt. E2E hai tài khoản trên 360/1366px kiểm tra chủ động bật, chọn ngày Vuetify, góp/rút qua VSelect, tiến độ 50%→35%, lịch sử hai khoản, ẩn quỹ cá nhân với B và member chỉ góp vào quỹ hộ. Đã xem ảnh mobile. Không còn test thất bại; cảnh báo NO_COLOR/FORCE_COLOR của môi trường không ảnh hưởng kết quả.
Giới hạn: chưa có xuất/import, đóng/xóa quỹ đã phát sinh, liên kết ví, tính lãi, dự báo hoặc khuyến nghị đầu tư. File export M4 không chứa khoản quỹ. Số liệu chỉ cập nhật khi tải/làm mới; sau lỗi mạng phải xem lịch sử trước khi tạo yêu cầu mới. Chưa thử thiết bị thật, theme tối thủ công cho module này, hosting hoặc tải lớn. Bước tiếp theo là người dùng UAT dữ liệu giả theo docs/UAT.md; M7 còn sổ nợ riêng/Bé nhà mình tùy nhu cầu, M8 và production chưa triển khai.

## Tối ưu Bộ tính toán và Sổ gia đình · 15/12/2026
Theo ảnh phản hồi, bỏ bố cục form hẹp ở hai màn. Calculators.vue dùng toàn vùng nội dung, desktop chia nhập/kết quả và thẻ số liệu, mobile xếp dọc; giữ thuật toán và giả định hiện có. Trường hợp số người sai ở chế độ chuyến đi hiện cảnh báo thay vì kết quả trống.
ToolsView.vue có toolbar gọn, danh sách toàn chiều ngang khi chưa chọn, chỉ chia danh sách/chi tiết khi đã có hồ sơ. Thêm/sửa hồ sơ chuyển sang Vuetify VDialog 960px, lề 12px, cuộn và khóa khi gửi; ghi nhật ký xe/thanh toán cũng mở dialog riêng. Giữ DateField/VSelect, font và theme. Tách editingId khỏi id hồ sơ đang chọn, sửa lỗi Hủy thêm mới làm mất lựa chọn cũ. API, phân quyền, thuật toán và DB không đổi, không cần migration; không ghi đè dữ liệu.
Tệp sửa: frontend/src/tools/{Calculators,ToolsView}.vue, frontend/e2e/tools.spec.ts, AGENTS, DESIGN_SYSTEM, README, docs/UAT và trạng thái này; thêm e2e/calculator.spec.ts. Đã xem ảnh Bộ tính 1920px và dialog desktop; kiểm thử 360/1366px, dialog rộng, hủy giữ lựa chọn, tạo hồ sơ, ghi nhật ký và gia phả. Kiểm tra cả ba phép tính, hiển thị cảnh báo khi sai và không tràn ngang.
Kiểm thử tập trung Chrome 4/4; toàn bộ Pint, PHPUnit 57/57 (959 assertions), ESLint, vue-tsc, Vitest 15/15, build PWA 46 mục và Playwright 32/32 (4 worker) đạt. Không có test thất bại; cảnh báo môi trường NO_COLOR/FORCE_COLOR không ảnh hưởng kết quả. Chưa thử điện thoại thật, theme tối thủ công cho lần chỉnh này hoặc hosting. Bước tiếp là người dùng UAT hai màn theo docs/UAT.md, chưa mở thêm milestone nghiệp vụ hay production.

## M7i · Sổ nợ riêng nghiệm thu local ngày 15/12/2026
Tiếp tục P3 theo yêu cầu task kế tiếp. Dùng Book personal suy ra auth()->id(), chỉ khi chủ động bật thu chi cá nhân. Không nhận user/scope từ client, không mở sổ nợ hộ/đại gia đình hoặc hiện tiền tại hub/home. Đọc quy tắc/trạng thái/kế hoạch đang áp dụng; Git sạch trước sửa, PHP 8.3.30, Node 24.14.0 và MySQL 8.4.3 kiểm tra hoạt động. Không thêm dependency hoặc thay PROJECT_PLAN.md.
Thêm migration 000019 tạo private_debts/debt_payments, DebtController, routes/debts, DebtsTest, frontend/src/debts/DebtView.vue và e2e/debts.spec.ts. Sửa routes/api, CalendarShell, UtilityHub, AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, SECURITY, UAT và trạng thái này. Khoản cho vay/đi vay có gốc, ngày bắt đầu, hạn tùy chọn, ghi chú và version. Tiền VND nguyên 1–999999999999; principal/paid/remaining trả chuỗi, frontend BigInt. Tối đa 100 nợ/sổ, 1000 khoản trả/nợ và phân trang 24.
Ghi trả từng phần, tính còn lại và đã trả đủ/quá ngày hẹn theo Việt Nam. Hủy khoản ghi nhầm có xác nhận, giữ voided_at trong lịch sử và tính lại dư nợ; UUID vẫn chống dùng lại sau hủy. FK ghép sổ/nợ, khóa sổ/nợ và version chặn liên kết chéo tenant, ghi đè, trùng và trả vượt còn lại. Khi có lịch sử không sửa gốc/chiều vay/ngày bắt đầu hoặc xóa nợ, vẫn sửa tên/hạn/ghi chú. Quỹ và ví/transactions không thay đổi. Audit chỉ metadata, API no-store.
UI lưới full-width và dialog 960px, DateField/VDatePicker và VSelect theo quy định, Be Vietnam Pro và theme chung. Chỉ shortcut cá nhân, sổ tắt chỉ hướng dẫn chủ động bật. Đã xem ảnh mobile 360px; E2E 1366px cũng đạt. Kiểm tra tạo chiều vay, chọn ngày, trả 400000 còn 600000, hủy còn 1000000, ghi trả đủ và B không thấy dữ liệu A/shortcut trong hộ.
MySQL đủ 22 migration. Thử transaction tạo khoản giả, ghi trả, tính còn lại, hủy về tiền gốc/version 3 và ví không đổi. Lệnh thử đầu dùng nhầm tên route savings trong helper nên validation từ chối; sửa helper debts rồi kiểm tra đạt. Rollback xác nhận private_debts/debt_payments trống, không ghi đè dữ liệu cũ.
DebtsTest tập trung 3/3 (46 assertions), E2E mới 2/2 đạt. Bộ chung đạt Pint, PHPUnit 60/60 (1005 assertions, gồm FinanceTest/SavingsTest), ESLint, vue-tsc, Vitest 15/15, build PWA 48 mục và Playwright 34/34 (4 worker). Backend kiểm tra sổ tắt, chéo người dùng dù biết ID, UUID/version trùng, hủy lặp, không sửa gốc/xóa khi có lịch sử, tiền/ngày sai, vượt gốc và không ghi transactions. Không còn test thất bại; cảnh báo môi trường NO_COLOR/FORCE_COLOR không ảnh hưởng kết quả.
Giới hạn: chỉ ghi chép riêng, không xác minh thanh toán, chuyển tiền, nhắc đòi nợ, tính lãi hoặc export/import. Chưa có quy trình đóng/xóa lịch sử, giữ dấu hủy để đối chiếu; hạn mức 1000 khoản trả gồm cả đã hủy. Sau lỗi mạng làm mới/xem lịch sử trước khi ghi lại. Chưa thử thiết bị thật, theme tối thủ công/hosting hoặc tải lớn. Bước tiếp là UAT dữ liệu giả theo docs/UAT.md; Bé nhà mình còn tùy nhu cầu, M8/production chưa triển khai.

## M7j · Bé nhà mình và hoàn thiện Quỹ/Sổ nợ nghiệm thu local ngày 15/12/2026
Theo yêu cầu triển khai Bé và hoàn thiện các module, phạm vi gồm hồ sơ bé riêng tư, nhật ký theo phụ huynh nhập và xuất/đóng/mở lại/xóa có lịch sử cho Quỹ/Sổ nợ. Giữ Vue/TS/Vuetify/Pinia/Laravel/MySQL và Be Vietnam Pro, không thêm dependency hay dịch vụ, không đổi PROJECT_PLAN.md. Git sạch trước sửa, giữ env/APP_KEY và dữ liệu cũ.
Migration 000020 tạo child_profiles, child_records và child_audits. ChildController/routes/children/ChildrenTest, ChildrenView và children.spec: hồ sơ chỉ owner theo auth, không kế thừa membership hộ/đại gia đình; 20 hồ sơ/user, 2000 nhật ký/bé, phân trang 24. Cột mốc, số đo cm/kg chính xác, lịch học và lịch tiêm tự nhập dự kiến/đã ghi nhận. Không đề xuất tiêm, chẩn đoán, tính BMI hoặc so chuẩn sức khỏe. Ngày phải từ ngày sinh, done không tương lai; chỉ học/tiêm có planned. Không sửa ngày sinh khi còn nhật ký. Khóa user/profile và version, xóa bé typed-name cascade nhật ký ngay, audit không tên/số đo/nội dung. UI full-width danh sách/chi tiết, dialog 960px, DateField/VSelect. Đã xem ảnh mobile và chạy 360/1366px.
Migration 000021 thêm closed mặc định false vào quỹ và nợ. FinancialLifecycleController + RecordLifecycle.vue, FinancialLifecycleTest và lifecycle.spec bổ sung GET export JSON attachment toàn bộ hồ sơ/lịch sử, PUT state đóng/mở lại và DELETE purge. Chỉ owner Book đang bật. Closed chặn ghi/hủy qua endpoint cũ, nợ chỉ đóng khi trả đủ; quỹ đóng không rút hoặc chuyển tiền. Purge cần hồ sơ đóng, version, tên chính xác, mật khẩu hiện tại và rate limit; xóa entries rồi cha trong transaction, giữ audit metadata. Không xóa hoặc thay ví/transactions M4. DELETE cũ vẫn chỉ xóa hồ sơ trống; quy trình purge mới thay thế giới hạn lịch sử không xóa của M7h/M7i. Mật khẩu chỉ form tạm, xóa khi đóng, không vào storage.
Sửa các controller/routes Savings/Debt/API, CalendarShell, UtilityHub, SavingsView và DebtView; cập nhật AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API/SECURITY/UAT và trạng thái này. UtilityHub chuyển tải lười: JS chính từ 500,13 kB (cảnh báo build bước đầu) xuống 497,26 kB, cảnh báo hết; build PWA 54 mục. Không thay thuật toán/chiều rộng hub.
MySQL đủ 24 migration. Thử transaction bằng hồ sơ giả, số đo 75.5/9.125, profile version tăng, xóa cascade; tạo quỹ giả, đóng, xác minh mật khẩu tạm và purge entries/cha; rollback giữ mật khẩu/dữ liệu demo hiện có. Xác nhận child_profiles/child_records/savings_goals trống sau thử. Không nhập thông tin cá nhân thật.
Kiểm thử mới ChildrenTest + FinancialLifecycleTest 4/4 (68 assertions), E2E tập trung 4/4 đạt. Bộ chung đạt Pint, PHPUnit 64/64 (1073 assertions), ESLint, vue-tsc, Vitest 15/15, build PWA và Playwright 38/38 (4 worker). Gồm chặn B truy cập bé A qua ID, version cũ/ngày/số đo sai, typed-name xóa, parent-entered vaccine planned; export đúng hồ sơ, chặn member/cross-user, state/closed, mật khẩu sai không xóa, đóng nợ chưa trả đủ bị 422, mở lại và xóa lịch sử qua UI hai module. Không còn bài thử thất bại; chỉ cảnh báo môi trường NO_COLOR/FORCE_COLOR không ảnh hưởng kết quả.
Giới hạn: hồ sơ bé chưa chia sẻ phụ huynh thứ hai, chưa biểu đồ/xuất sổ bé/nhắc lịch tự động hoặc xác minh quan hệ giám hộ. JSON tài chính là xuất từng hồ sơ, chưa nhập lại/CSV/XLSX, không thay backup hệ thống; chưa tính lãi. File tải về do người dùng giữ, không tự xóa khi logout. Chưa thử thiết bị thật, theme tối thủ công cho các phần mới, hosting, dữ liệu thật hoặc tải lớn. Bước tiếp là người dùng UAT bằng dữ liệu giả theo docs/UAT.md; M8 chưa thực hiện, không production/gửi thật.

## M8a · Hardening, backup/restore và đo tải local ngày 15/12/2026
M8 tổng thể CHƯA nghiệm thu. Thực hiện phần có thể kiểm tra local theo yêu cầu, giữ cấm production/gửi thật/dữ liệu thật. Git sạch trước sửa, đọc kế hoạch/quy tắc và tài liệu vận hành. Môi trường PHP 8.3.30, Composer 2.9.4, MySQL 8.4.3, Node 24.14.0 và Apache 2.4.66 Laragon; không đổi env/APP_KEY hiện có hoặc reset DB.
Thêm SecurityHeaders middleware, config CORS cùng origin, tắt serve disk private và xử lý QueryException không lộ SQL/bindings. API/Sanctum no-store cả lỗi, nosniff, DENY frame, Referrer/Permissions Policy, CSP tối thiểu frame/base/object; HSTS chỉ HTTPS production. .htaccess public cho phép public riêng, bảo vệ dotfiles/storage/suffix nhạy cảm và headers static, root source guard giữ nguyên. Apache health thật 200, .env/.local/storage mẫu 403, syntax OK, không header trùng/CORS wildcard hoặc X-Powered-By. Không tuyên bố full CSP/pentest hoặc HTTPS hosting đã đạt.
Thêm App/Operations/{Archive,DatabaseArchive,Readiness}, CLI ops:check/ops:backup/ops:restore-sandbox và tools/m8-rehearsal.php. Backup dùng AES-256 libzip, manifest SHA-256/tables/fingerprint, không chứa APP_KEY/env, giới hạn 512 MiB/5000 file, cần maintenance + dừng writer (ngoại lệ schema demo local). Restore chỉ local MySQL loopback vào schema nhaminh_restore_<12hex> và thư mục mới, đúng key fingerprint, chống traversal/symlink/archive quá lớn; tài khoản import tạm chỉ quyền schema thử, binary-mode/local-infile tắt, không DROP/ghi đè DB khác. Tài khoản tạm xóa sau thử, không có web endpoint tải toàn DB. Cnf/SQL tạm ngoài public, không in password/SQL, operator quản lý ACL và dọn staging nếu lỗi. Chưa bật cron/retention xóa tự động.
Migration 000022 tạo operation_runs metadata CLI, 000023 thêm hai index covering cho transactions; DB app đủ 26 migration. Qua đo thật phát hiện report join/phân trang tốn thời gian; đổi chọn ID đã scope trước join, gộp tổng thu/chi, giữ integer SQL và quyền Book. Test mới kiểm page 2, count/tổng/chuyển ví đúng; export vẫn batch theo quyền. Không đổi số tiền hay transactions hiện có.
Diễn tập mới hoàn toàn bằng dữ liệu giả: 100.000 transactions nhiều năm chia hai sổ 90.000/10.000. Trước tối ưu median 1640,73 ms; sau 575,97 ms, lần cuối 552,85 ms (5 lượt [520,61;538,57;552,85;558,30;584,02]). Lần cuối backup 1202,04 ms, restore 6414,63 ms, ZIP 814667 bytes, peak PHP 44040192 bytes. Restore đối chiếu 63 bảng, SHA-256 file riêng/APP_KEY, đăng nhập API qua helper loopback thật và A đọc sổ B trả 404. Mật khẩu sai/schema đã có bị chặn. Giữ các schema/fixtures giả do những lượt diễn tập tạo trong .local/m8/<hex>/report.json để review, không commit artifacts hoặc key; không tự xóa schema theo prefix. Mỗi lượt tạo tên mới, không đụng schema người dùng. Đây là benchmark CLI local không tải đồng thời, không là SLA hosting.
Thêm ReadinessView ở Tiện ích → 🛡️ Kiểm tra ứng dụng cho kết nối/PWA/cache thiết bị, không expose thông tin tenant khác hoặc lịch sử backup hệ thống. E2E readiness ở 360/1366px đạt, đã xem ảnh desktop. Test PWA server loopback phiên bản SW thay byte: Để sau/hủy xác nhận giữ form, chấp nhận mới reload. Helper ban đầu gửi headers trước khi đọc tệp thiếu và script bootstrap Kernel sau import sai vị trí do format đã được sửa; kiểm tra lại đạt. Lỗi chmod archive trước ZipArchive tạo file đã sửa bằng cấp quyền sau close, unit round-trip/wrong password/traversal/existing destination đạt.
Dependency: Composer validate/audit không advisory/abandoned nhưng Composer CLI dùng chung có cảnh báo cần nâng cấp, chưa thay binary Laragon. npm full audit ban đầu 4 moderate glob/minimatch thuộc build Workbox; override có phạm vi glob14.0.6/minimatch11.0.13, lock cập nhật, audit full/runtime 0. Đã kiểm glob path ngoặc, build, offline/cài/gỡ/cập nhật PWA và toàn bộ E2E sau override. Không dùng audit fix --force để hạ plugin.
Bộ kiểm tra chung đạt Pint, PHPUnit 69/69 (1160 assertions), ESLint, vue-tsc, Vitest 16/16, Vite/PWA 56 mục (main JS 497,53 kB) và Playwright 42/42 với 4 worker. OperationsTest 4/4, FinanceTest thêm phân trang; benchmark/restore chạy MySQL thật độc lập SQLite unit. Không còn test thất bại, cảnh báo NO_COLOR/FORCE_COLOR không ảnh hưởng kết quả. File chỉnh chính: middleware/bootstrap/config/public htaccess, Report, routes/console, 2 migration, OperationsTest/FinanceTest, backend/tools; frontend ReadinessView/glob.test, CalendarShell/UtilityHub, readiness/pwa-update/countdowns E2E, package/lock; AGENTS/DB/design/deployment/README và docs/API/SECURITY/UAT/BACKUP_RESTORE, mới M8_LOCAL_REPORT.
Còn để nghiệm thu M8: UAT gia đình, Android/iPhone thật, staging/hosting HTTPS/cookie/quyền/quota, cron/Push khi đóng app, backup ngoài host/retention và restore/rollback staging. ops:check local còn false cho DB user giới hạn (root hiện tại), HTTPS, cookie Secure và production mode; đó là điều kiện chưa đạt, không giấu bằng cờ. Cần cập nhật Composer dùng chung trước phát hành. Chưa triển khai production, mua dịch vụ, bật tự động hoặc gửi thông báo thật. Bước tiếp là UAT/staging được chuẩn bị riêng sau khi có môi trường và quyền triển khai phù hợp.

## Tối ưu menu trái theo nhóm chức năng · 15/12/2026
Theo yêu cầu sắp menu đúng nhóm và hiện đại, tách SideNavigation.vue tải theo nhu cầu. Nhóm Hằng ngày, Tài chính, Gia đình & nhà cửa, Kế hoạch & gặp gỡ, Công cụ, Quản lý; bỏ nhóm rỗng và chỉ hiện chức năng đúng personal/household/family_group. Bé/Nợ chỉ cá nhân, không có tài chính ở đại gia đình. Menu có context không gian, icon MDI, active nền xanh/vạch/chấm, mở/thu nhóm và thu gọn toàn sidebar; brand/footer giữ cố định và vùng nội dung cuộn riêng. Mobile vẫn 5 nút, không hiện trùng menu desktop.
Thêm lối mở thẳng registry:assets/vehicles/bills/people. ToolsView nhận initialModule đã đối chiếu choices, emit module-change để menu cập nhật đúng khi đổi dropdown. Tách registryVisit khỏi registryModule để không remount/request hai lần khi đổi dropdown nội bộ, chỉ tạo mới view khi điều hướng từ menu. Giữ backend phân quyền/dữ liệu/API, không cần migration cho UI.
File thêm SideNavigation và e2e/sidebar.spec; sửa CalendarShell, shell.css, ToolsView, vite.config và AGENTS/DESIGN_SYSTEM/README/docs/UAT/trạng thái. Sidebar 264px, 224px ở màn vừa, compact 76px; giữ Be Vietnam Pro/màu nền hiện tại. Icon được tách chunk cache riêng, JS chính 490,73 kB, SideNavigation 4,50 kB và icon 13,11 kB; build không cảnh báo chunk lớn (bước đầu thêm icon làm vượt 500kB đã khắc phục bằng tách chunk).
Đã xem ảnh desktop hộ/compact/đại gia đình, test 360/1366px, toggle nhóm, tooltip/accessible name, active route, chuyển phân hệ/scope và mobile không tràn ngang. Lượt kiểm tra tập trung đầu thiếu biến mật khẩu của access.spec nên hai bài dừng trước login; nạp đúng biến từ tệp local không in secret, chạy lại 6/6 đạt. Bộ chung cuối đạt Pint, PHPUnit 69/69 (1160 assertions), ESLint, vue-tsc, Vitest 16/16, build PWA và Playwright 44/44 với 4 worker. Không còn test thất bại, cảnh báo NO_COLOR/FORCE_COLOR không ảnh hưởng kết quả.
Giới hạn: trạng thái nhóm mở/thu chỉ giữ trong phiên component, compact vẫn lưu tùy chọn trình duyệt như trước; chưa thử điện thoại thật hoặc theme tối thủ công cho menu mới. M8 tổng thể vẫn còn UAT/thiết bị/hosting như báo cáo trước, chưa production hoặc gửi thật. Bước tiếp là người dùng kiểm tra nhóm/độ rộng và thao tác menu theo docs/UAT.md.

## Làm đẹp popup chọn không gian · 15/12/2026
Theo ảnh phản hồi, thay các nút tonal xám lớn bằng danh sách chia nhóm Cá nhân/Hộ gia đình/Đại gia đình. Thêm icon MDI theo loại, tên, vai trò (Chỉ mình bạn/Quản lý hộ/Quản lý nhóm/Thành viên/Chỉ xem), dấu chọn và nền xanh cho không gian hiện tại. Có heading/footer gọn, cùng font/theme; giữ aria-label loại · tên và aria-pressed, Enter/Escape/click ngoài. Vẫn lấy spaces từ account store và dùng luồng chọn không gian cũ, không đổi API/phân quyền/DB hoặc cần migration.
Sửa CalendarShell.vue, shell.css, DESIGN_SYSTEM, docs/UAT và trạng thái; thêm e2e/switcher.spec.ts. Popup tối đa 360px, mobile còn lề 12px. Kiểm tra đầu phát hiện padding của popup/row cộng ngoài width làm tràn mobile, đã đặt border-box. Helper kiểm tra ngoài popup/screenshot được chỉnh để ổn định, chạy lại kiểm tra đạt. Đã xem ảnh desktop sáng và mobile tối sau sửa.
Đạt ESLint, vue-tsc, Vitest 16/16, build PWA 58 mục và Playwright tập trung switcher/sidebar/access 6/6 (360/1366px), kiểm cả chọn/cập nhật tick, quyền hiển thị, đóng menu và không tràn ngang. Không còn test thất bại trong lượt xác nhận. Đây là chỉnh UI cục bộ, không chạy lại toàn bộ backend/E2E không liên quan; bộ đầy đủ trước đó ở commit 80b947c vẫn ghi riêng, không gộp thành kết quả mới. Chưa thử thiết bị thật hoặc hosting. Bước tiếp là người dùng xem popup sáng/tối và tên không gian thực tế bằng dữ liệu giả.

## Bổ sung · Quản lý trả góp · 15/12/2026
Đã hoàn thành và kiểm thử local theo yêu cầu bổ sung, không đổi nghiệm thu M8 tổng thể. Sheet người dùng chỉ là mẫu tham khảo; không sửa file nguồn hoặc nhập dữ liệu cá nhân/tài chính thật.

Cá nhân/hộ có mục Trả góp trong nhóm Tài chính và Tiện ích. Thêm khoản bằng dialog 960px, ngày/select Vuetify; gốc/tổng hợp đồng/số kỳ/ngày đầu và tiền tháng tùy chọn. Lịch neo ngày gốc, điều chỉnh phần lẻ kỳ cuối, VND nguyên. Hiện chưa đến kỳ/đang trả/đã trả đủ, tiến độ, đã đóng/còn lại, kỳ quá hạn. Chọn tháng, tích đóng đủ kỳ và ngày thực đóng; xem lịch các kỳ để ghi tháng cũ, bỏ tích giữ lịch sử. Tách tổng nghĩa vụ theo hạn với thực đóng theo ngày; tháng ngoài hợp đồng không cộng tiền. Nhãn tổng tháng chỉ đổi sau tải đúng dữ liệu.

Book bật chủ động, cá nhân riêng chủ, hộ owner tất cả/member khoản mình/viewer đọc. FK ghép sổ-hợp đồng-kỳ, khóa/version/UUID chống ghi trùng, lịch tiền bất biến sau lịch sử kể cả void. Owner xuất JSON/đóng đủ/mở lại/purge với tên+mật khẩu. Không thay ví M4 hoặc gửi nhắc/chuyển tiền.

Các tệp thay đổi:
- Backend mới: app/Finance/InstallmentSchedule.php, app/Http/Controllers/InstallmentController.php, routes/installments.php, migration 2026_12_15_000024_create_installments.php, tests/Feature/InstallmentsTest.php; cập nhật routes/api.php và FinancialLifecycleController.php.
- Frontend: src/installments/InstallmentsView.vue, CalendarShell.vue, SideNavigation.vue, UtilityHub.vue, finance/RecordLifecycle.vue; e2e/installments.spec.ts và số shortcut hộ trong countdowns.spec.ts.
- Tài liệu: docs/INSTALLMENTS.md mới; AGENTS.md, DATABASE_DESIGN.md, DESIGN_SYSTEM.md, DEPLOYMENT.md, README.md, docs/API.md, docs/SECURITY.md, docs/UAT.md, docs/ARCHITECTURE.md, docs/DATABASE.md và trạng thái này.

Kiểm thử thực tế:
- Backend php artisan test: **73 passed / 1246 assertions**, SQLite memory; php vendor/bin/pint --dirty --test đạt. Gồm lịch nguyên/31 cuối tháng, tổng nghĩa vụ khác thực đóng, UUID/version/tích lại/void, bất biến, member/viewer/thu hồi membership, sai sổ/kỳ/export/lifecycle, purge và sổ tắt.
- Frontend npm run lint, npm run typecheck, npm test: đạt (**16 tests / 10 files**). npm run build đạt, lazy module trả góp ~19KB trước gzip; main ~492KB, font tự host, không dịch vụ ngoài.
- npm run e2e -- --workers=4: **48 passed**, 3,8 phút, gồm mobile 360×800/desktop 1366×800 và các module hiện có. Sau tinh chỉnh nhãn tháng, bố cục kỳ mobile và bổ sung chọn năm qua VSelect, rebuild + lint/typecheck và chạy lại installments.spec: **2 passed**. Đã xem ảnh màn hình hai độ rộng; chưa thử điện thoại vật lý.
- MySQL local migration 000024 đạt, **27 migration**. Smoke dữ liệu giả trong transaction kiểm lịch tiền/ngày, tổng tháng, tích/bỏ tích/lịch sử, export/đóng/purge bằng mật khẩu; rollback xác nhận giữ dữ liệu trước. Ba bảng trả góp hiện trống, không seed/import. git diff --check đạt.

Hạn chế: mỗi tích là đủ một kỳ, chưa đóng một phần kỳ/lịch tiền thay đổi/tái cơ cấu/import sheet/tính lãi phí hoặc nhắc tự động. Giới hạn 100 hợp đồng/sổ, 120 kỳ/hợp đồng, 1000 dòng lịch sử/hợp đồng; lịch 2000–2099. JSON chưa có import lại; ghi chép không xác minh ngân hàng. Không có lỗi kiểm thử còn tồn tại; thiết bị thật/hosting/UAT vẫn chưa nghiệm thu. Bước tiếp: người dùng thử món giả, tích các kỳ cũ/ngày thực đóng, xem tổng tháng và xác nhận UX; M8 tiếp tục theo danh sách còn thiếu hiện có, không production.

## Bổ sung nội dung lịch âm dương và tử vi 2.0 · 15/12/2026
Đã hoàn thiện phần bổ sung có nguồn và kiểm thử local theo phản hồi nội dung sơ sài. Không đánh dấu hoàn thành luận giải vận hạn hoặc M8 tổng thể.

Xem ngày có diễn giải ngắn 24 tiết khí, số ngày tới tiết kế tiếp, nạp âm/hành ngày và nhóm địa chi theo vietnamese-lunar 2.3.0 MIT. CalendarFacts cho biết tháng 29/30 ngày, thường/nhuận, đầu/cuối tháng, ngày còn lại và tối đa 4 lễ trong 60 ngày; dùng trong Xem ngày và mục mở rộng ở chi tiết lịch. Không sửa quy tắc lịch/recurrence/quyền/API.

Tử vi bổ sung nạp âm năm sinh/năm xem, tuổi mụ có công thức và trạng thái năm trước sinh, tam hợp/lục hợp/lục xung, đối chiếu chi năm xem, tối đa 5 mốc cùng con giáp. Không suy nạp âm khi chỉ chọn con giáp. Bảng 60 nạp âm từ nguồn MIT giữ license trong file, nhóm hợp/xung là quy ước tra cứu không dự đoán. Có 4 câu hỏi tự nhìn lại năm biên soạn chung, ghi nhãn riêng. Không thu thập/lưu/gửi năm sinh, không thêm dịch vụ. Nguồn HKO/Báo Tin tức/thư viện có liên kết và docs/ALMANAC.md ghi phương pháp.

Desktop chuyển controls/kết quả sang khu vực toàn chiều ngang, bố trí thẻ/cycle theo hàng; mobile xếp dọc, Be Vietnam Pro, DateField/VSelect/VTextField và theme tối. DayView/ZodiacView chuyển tải động, main JS còn 488,50KB so với khoảng 492,49KB trước bổ sung; build 63 mục precache không chứa API.

File thay đổi: frontend/src/calendar/CalendarShell.vue; almanac/DayView.vue, ZodiacView.vue, almanac.css, calculate.ts; mới CalendarFacts.vue, knowledge.ts, napAm.ts, knowledge.test.ts và frontend/e2e/almanac.spec.ts. Tài liệu AGENTS.md, DESIGN_SYSTEM.md, README.md, docs/ALMANAC.md, docs/CALENDAR.md, docs/UAT.md và trạng thái này. Không đổi schema/API/backend, không cần migration hoặc nhập dữ liệu.

Kiểm thử thực tế:
- Kiểm Git sạch trước sửa, PHP 8.3.30, Composer 2.9.4, Node v24.14.0, MySQL 8.4.3; Apache/MySQL đang chạy Laragon.
- npm run lint, npm run typecheck, npm test và npm run build đều đạt ở lượt cuối. Vitest **19 tests / 11 files**, gồm đủ 60 nạp âm/chu kỳ 60, 144 cặp chi đối xứng, giới hạn 2099, tháng 6 nhuận 29 ngày 2025, cận Tết, ngày sai và đủ 24 ghi chú tiết khí.
- E2E access.spec và countdowns.spec: **4/4 đạt**, kiểm âm/dương, giờ Hiệp Kỷ, quyền chéo tenant và không gửi/lưu năm sinh.
- E2E almanac.spec mới: lượt đầu lỗi selector alert khớp cả vùng thông báo nội bộ Vuetify; sửa selector chỉ kết quả tử vi. Sau chỉnh bố cục và rebuild chạy lại **2/2 đạt** trên 360×800 và 1366×800: dữ liệu nạp âm/tuổi/nhóm chi, năm sai/cận 2099, rời tab xóa năm, DateField, theme tối và không tràn ngang. Đã xem ảnh desktop/mobile sáng và mobile tối.
- Không chạy lại toàn bộ backend hoặc E2E thu chi/bếp không liên quan vì không đổi backend/DB; kết quả bộ chung 73 backend/48 E2E của bước trả góp ghi riêng, không tính là lượt mới. git diff --check đạt.

Giới hạn: chưa có luận giải vận hạn theo ngày/tháng/năm, sao hạn, cung mệnh hoặc lá số Tử Vi Đẩu Số có nguồn/quyền sử dụng phù hợp. Không sinh dự đoán ngẫu nhiên. Tháng lễ là danh mục phổ biến, không lịch nghỉ chính thức; tiết khí gần đúng và không phải dự báo thời tiết. Chưa nghiệm thu điện thoại vật lý/hosting. Không còn lỗi kiểm thử trong các lượt cuối. Bước tiếp là người dùng xem lại nội dung/độ dài trên thiết bị; chỉ bổ sung luận giải khi đã xác minh nguồn và quyền sử dụng.

## Thiết lập dữ liệu gia đình local và lịch sử trả góp thiếu ngày · 15/12/2026
Theo yêu cầu trực tiếp mới của người dùng, đã thêm dữ liệu được cung cấp vào DB local, tách khỏi seed/test/Git: 1 đại gia đình, 3 hộ, 10 tài khoản mới, 11 hồ sơ gia phả, 14 quan hệ, 1 hồ sơ bé và 4 hợp đồng trả góp. Bố/mẹ quản lý hộ mình; tài khoản con và bà trong hộ chỉ xem. Đại gia đình có một chủ quản lý, thành viên không được đọc hộ khác. Ba bố đại diện ba hộ qua family_delegates. Không đổi tài khoản Bạn A/B/C, các hộ cũ hoặc số liệu cũ.

Hồ sơ bé giữ ngày sinh/ghi chú giới tính trong Cá nhân của tài khoản bố đã tạo; gia phả có tên/quan hệ, không sao chép đầy đủ ngày sinh từ hồ sơ riêng. Không tạo thêm tài khoản cho bé chưa được yêu cầu. Thông tin đăng nhập ngẫu nhiên lưu .local/family-logins.txt ngoài Git; email đăng nhập là địa chỉ mẫu .test, không gửi thư hoặc đặt mật khẩu dùng chung. Tệp nguồn, báo cáo ID và ảnh kiểm tra chỉ trong .local. Không đưa dữ liệu tên/ngày sinh/số tiền thật vào code/fixture/tài liệu Git.

Nhập 4 khoản từ nguồn người dùng chỉ định, giữ đúng 21 ô đã tích; ngày đến hạn 21 theo câu trả lời, không lấy ngày sao kê làm ngày đã thanh toán. Tổng VND nguyên theo giá trị gốc, tiền kỳ làm tròn và điều chỉnh kỳ cuối giữ tổng. Không đánh dấu thêm tháng nguồn chưa tích, không thay ví. Nguồn chỉ có trạng thái đã đóng, không có ngày thực đóng.

Để thể hiện trung thực, migration 000025 cho phép paid_on NULL với lịch sử nhập riêng; API tích mới vẫn yêu cầu ngày. UI vẫn đánh dấu đã đóng dựa payment_id, ghi rõ chưa xác định ngày; summary.undated tách tiền chưa rõ ngày khỏi actual tháng. Không có endpoint import mới. Migration rollback bị chặn khi còn NULL thay vì bịa ngày hoặc làm mất dữ liệu.

File code sửa: InstallmentController.php, InstallmentsTest.php, InstallmentsView.vue; mới migration 2026_12_15_000025_allow_undated_installment_history.php. Tài liệu AGENTS.md, DATABASE_DESIGN.md, DEPLOYMENT.md, docs/API.md, docs/INSTALLMENTS.md, docs/UAT.md và trạng thái. Script dữ liệu/credential không commit.

Kiểm tra thực tế:
- Backend php artisan test **74 passed / 1257 assertions**, SQLite memory; Pint đạt. Bổ sung test đã tích nhưng NULL ngày: covered/remaining đúng, actual không cộng, undated có tổng, API mới từ chối ngày NULL.
- Migration MySQL đạt, tổng **28 migration**. Giao dịch onboarding có kiểm trùng/tổng bản ghi và quyền; lần đầu helper chưa bắt riêng AuthorizationException cho kiểm 403 nên rollback toàn bộ, sửa helper rồi tạo một lần thành công. Chạy lại bị chặn bởi file/bản ghi đã có, không ghi đè.
- Xác minh bằng controller thật trên MySQL: đủ hợp đồng/kỳ/tích, khác hộ và hồ sơ bé bị 404, viewer đọc được nhưng ghi bị 403, owner đại gia đình không kế thừa quyền hộ khác. 21 khoản ghi paid_on NULL; không dữ liệu thanh toán giả.
- ESLint, vue-tsc, build PWA đạt; installments.spec **2/2 đạt** trên mobile/desktop, kiểm tích/bỏ tích/quyền riêng tư. Không chạy lại các E2E không liên quan.
- Đăng nhập tài khoản mới và xem ảnh thực tế ở trả góp/lịch sử và hồ sơ bé trên DB local. Helper UI riêng ban đầu vướng selector có icon/note và chờ chuyển scope (PUT xong còn GET me), dữ liệu được đối chiếu trực tiếp qua ảnh và controller; không coi helper đó là bài E2E đã đạt. Bộ E2E chuẩn ở trên đạt. Không có lỗi nghiệp vụ được xác nhận từ dữ liệu nhập.

Hạn chế: chưa biết ngày thực thanh toán của các kỳ cũ nên chưa phân bổ vào thực đóng theo tháng; có thể bỏ tích rồi tích lại với ngày đúng khi bổ sung. Hồ sơ bé chỉ tài khoản bố xem theo thiết kế hiện tại, chưa đồng phụ huynh. Tài khoản mẫu đăng nhập local cần dùng thông tin trong tệp riêng, dữ liệu không được coi là fixture để reset. Chưa production hoặc thử thiết bị vật lý. Bước tiếp: người dùng đăng nhập từng hộ và đối chiếu tên, quyền và số kỳ với nguồn; bổ sung ngày thực đóng nếu muốn báo cáo dòng tiền theo tháng.

## Hồ sơ tài khoản và gia phả trực quan · 15–16/12/2026
Đã hoàn thành và kiểm thử local theo yêu cầu bổ sung. Hồ sơ có ngày sinh tùy chọn, giới tính, biệt danh, avatar và CCCD riêng tư; không tự tạo dữ liệu chưa được người dùng cung cấp. Không đổi stack hoặc phạm vi M8.

CCCD chuỗi 12 số (giữ số 0 đầu), encrypted cast APP_KEY, hidden model và API owner chỉ masked; đổi/xóa cần mật khẩu. Không có CCCD hoặc mask trong gia phả/danh sách thành viên. Các trường riêng khác có consent 4 ô riêng từng family, mặc định tắt, chỉ chính tài khoản thay đổi. Chủ family liên kết người với tài khoản là thành viên, kiểm version/unique, không bật consent thay người khác. Thu hồi membership/consent chặn DTO và ảnh ngay khi yêu cầu đọc lại.

Avatar JPEG/PNG/WebP <=2MB/2048px, GD tạo JPEG <=512px loại metadata, file UUID private và URL API auth/no-store/nosniff; dọn ảnh cũ/lỗi, không CDN hoặc public symlink. Header dùng ảnh riêng. Gia phả có initials/ảnh theo consent, thẻ màu, biệt danh/ngày sinh/giới tính được phép, SVG cha mẹ–con, cặp đôi cùng thế hệ, tìm/zoom/Vừa khung. Chi tiết dưới cây để giữ chiều ngang. DateField có latest tùy chọn cho ngày sinh không tương lai, các màn khác giữ mặc định.

Migration 000026 thêm cột hồ sơ users, profile_family_shares và linked_user_id unique theo family; local MySQL 29 migration. Mapping ID riêng ngoài Git đã liên kết đúng 10 tài khoản gia đình đã tạo với hồ sơ cây; không sửa tên/quan hệ cũ, không công bố trường riêng, không tạo CCCD/ảnh/ngày sinh thật. Bé không có tài khoản vẫn là hồ sơ gia phả độc lập, không tự lộ dữ liệu Bé nhà mình.

Tệp thay đổi:
- Backend: migration 000026, app/Profiles/ProfileData.php, ProfileMediaController.php, AccountController.php, ToolController.php, SpaceController.php, Models/User.php, bootstrap/app.php, routes/api.php và routes/tools.php; mới tests/Feature/AccountProfilesTest.php.
- Frontend: account/ProfileForm.vue, UserMenu.vue, store.ts; calendar/DateField.vue; tools/FamilyTree.vue, ToolsView.vue, config.ts; mới familyLayout.ts/familyLayout.test.ts, e2e/profiles.spec.ts; sandbox.ts bổ sung storage tạm và router riêng cho test upload.
- Tài liệu: docs/ACCOUNT_PROFILES.md mới; AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, DEPLOYMENT, README, docs/API, docs/SECURITY, docs/UAT và trạng thái. Không commit script mapping/credentials/ảnh hoặc dữ liệu local.

Kiểm thử thực tế:
- Môi trường PHP8.3.30 có GD/fileinfo/openssl, Node24.14.0, MySQL8.4.3 và Apache/MySQL Laragon chạy. Git sạch trước sửa; migration không reset/seed DB.
- php artisan test: **78 passed / 1326 assertions**; Pint đạt. Test riêng hồ sơ gồm mã hóa DB/mask/hidden, password/format/future date/không sửa tài khoản khác, consent từng trường, member không link, ID ngoài family/unique, ảnh hợp lệ/SVG/quá kích thước, đọc ảnh khác family/thu hồi/xóa và bỏ consent khi gỡ thành viên.
- MySQL smoke trong transaction chỉ dùng user/family giả: ciphertext khác plaintext, owner mask đúng, mặc định riêng, consent DTO/thu hồi; rollback xác nhận giữ số bản ghi trước. Mapping local 10 hồ sơ có kiểm owner và đúng ID, không bật consent.
- ESLint/vue-tsc đạt; Vitest **21 tests / 12 files**, thêm xếp tầng cặp đôi, gộp đường cha mẹ, đầu nối ngoài phạm vi và không lặp vô hạn dữ liệu vòng bất thường. Build PWA đạt 63 mục, main JS **495,33KB**, không API cache.
- Playwright bộ chung **52/52 đạt**, 4,1 phút trên 360×800/1366×800, có profile/upload/CCCD/sharing/linked tree/two accounts/theme tối và các module hiện có. Lượt tập trung trước đó vướng nhãn Thế hệ lẫn số thứ tự và selector nhiều hàng cây; đã tách nhãn/sửa selector, các lượt cuối đạt. Đã xem ảnh hồ sơ/cây sáng và tối bằng dữ liệu giả.
- Rà soát sau bộ chung phát hiện ảnh test upload dùng chung storage app do helper trước chỉ cách ly DB. Đã cách ly storage/route PHP vào thư mục temp xác minh đường dẫn trước dọn, kiểm lại profiles/tools 4/4, sau chỉnh router cuối profiles **2/2 đạt**. Dọn đúng 10 file avatar không có DB reference và khớp SHA256 ảnh hình học giả đã biết; không xóa file khác. Lượt cuối app avatar folder vẫn 0 file, ảnh test nằm trong sandbox và tự dọn. Không nhận 52 bài là đã chạy lại sau thay đổi helper cuối; mã app không đổi từ lượt chung.
- git diff --check đạt, không có secret/dữ liệu cá nhân thật trong staged files.

Hạn chế: avatar nguồn phải tự thu nhỏ nếu >2MB/2048px, chưa crop UI hoặc avatar riêng cho người không có tài khoản. Không xác minh CCCD; không API đọc lại full số; mất APP_KEY có thể mất khả năng giải mã. Thông tin sinh/giỗ thủ công đã nhập ở gia phả vẫn là dữ liệu cây riêng, không phải consent tài khoản. Chưa nghiệm thu điện thoại vật lý/hosting/production. Không còn lỗi kiểm thử trong các lượt cuối. Bước tiếp: người dùng vào Thông tin tài khoản, bổ sung thông tin/ảnh và chọn các trường muốn chia sẻ, rồi Làm mới gia phả để xem.


## Trả góp · giao diện và ghi đóng nhiều kỳ · 16/12/2026
- Từ 9b1106c. Đã đọc kế hoạch/trạng thái và tài liệu trả góp/lịch; kiểm tra Git, Laragon Apache/MySQL đang chạy, PHP 8.3.30, Composer 2.9.4, Node 24.14, MySQL 8.4.3. Không seed/reset/restore hoặc sửa dữ liệu local. Không migration mới: tái sử dụng schema 000024/000025 và unique UUID/FK ghép hiện có.
- Thay frontend/src/installments/InstallmentsView.vue: icon món mua, tiến độ phần trăm, gọn tổng hợp đồng/tiền còn lại, bỏ hiển thị đúng ghi chú hệ thống nhập sheet cũ (không xóa ghi chú gốc/lịch sử hoặc ghi chú tự nhập). Gom xuất/đóng hồ sơ vào Quản lý hồ sơ. Chọn nhiều kỳ theo tháng/bộ lọc hoặc trong lịch; dialog rộng 960px xem lại tên/kỳ/tổng, DateField chọn một ngày đóng cho cả nhóm, hủy chưa ghi, tối đa 120 kỳ.
- Thêm backend/app/Http/Controllers/InstallmentBatchController.php và route POST payments/batch. Book bật + quyền creator từng hợp đồng, khóa book/contract/period, version, cặp ID đúng sổ và kỳ chưa ghi; một transaction cho cả nhóm. UUID nhóm + UUIDv5 chống trùng kể cả sau bỏ tích, một lần tăng version/hợp đồng. Server lấy tiền từ lịch, giữ làm tròn kỳ cuối, không thay ví M4. Giới hạn 1000 lịch sử/hợp đồng, lỗi giữa các insert rollback cả nhóm; audit không chứa tiền/ghi chú.
- Thêm 5 test backend trong InstallmentsTest; mở rộng installments.spec với nhiều kỳ cùng hợp đồng, nhiều hợp đồng, tổng phần lẻ, hủy và chọn ngày, quyền tài khoản khác. Pint ban đầu phát hiện một dấu cách còn thiếu trong AccountProfilesTest có sẵn từ commit trước; đã format đúng, không thay logic. Bộ E2E trả góp dài hơn sau bổ sung các luồng; lần đầu mobile hết timeout 120s ở cuối luồng, nâng ngân sách bài tích hợp thành 180s. Chạy lại trả góp + almanac đạt 4/4 trên Chrome 360/1366px; đã xem ảnh chụp, không tràn ngang. Chưa thử điện thoại vật lý.
- Tử vi: thêm annualSources.ts (chỉ danh mục 12 URL bài 2026) và thẻ mở đúng bài VietNamNet trong ZodiacView; không sao chép nội dung/ảnh, không gửi năm sinh hoặc referrer, không gọi ngoài khi tra cứu. Năm khác không dùng bài 2026. almanac.spec kiểm URL/rel/referrerpolicy và trạng thái thiếu năm. Yêu cầu luận giải đầy đủ trong ứng dụng CHƯA hoàn thành: PROJECT_PLAN 8.1 không cho sao chép khi chưa được phép; nguồn báo giữ bản quyền/chưa có phép phát hành lại. Giữ thiếu dữ liệu và câu hỏi tự nhìn lại tách biệt, không bịa dự đoán.
- Tài liệu cập nhật README, AGENTS, DATABASE_DESIGN, DESIGN_SYSTEM, docs/API, INSTALLMENTS, ALMANAC và UAT. ERD giữ nguyên, mô tả thêm giao dịch nhóm/UUID.
- Kiểm thử cuối: Pint --test đạt; php artisan test đạt 83/83, 1399 assertions (SQLite memory); frontend lint/typecheck đạt, Vitest 21/21 (12 file), build/PWA đạt, JS chung 495,36kB gzip 173,72kB, precache 64 mục. Composer validate --strict đạt. Toàn bộ npm run e2e -- --workers=2 đạt 52/52 (Chrome mobile 360px/desktop 1366px, 6,8 phút); luồng trả góp 35,2s mobile/35,7s desktop ở lượt cuối, không còn test lỗi. git diff --check đạt.
- Hạn chế: chỉ ghi đủ kỳ, không đóng một phần kỳ/khác số tiền lịch, không bỏ tích hàng loạt, các nhóm khác ngày đóng phải lưu riêng; chưa UAT thiết bị/hosting thật, không production. Tiếp theo cần nguồn luận giải có quyền phát hành và UAT gia đình/M8 còn mở.

## Bé nhà mình · chia sẻ với hộ gia đình · 16/12/2026
- Theo yêu cầu mới, thay giới hạn M7j chỉ tác giả đọc bằng chia sẻ tùy chọn một hộ. Cá nhân chỉ hồ sơ mình tạo; Hộ chỉ hồ sơ được chia sẻ vào đúng hộ; Đại gia đình không có module này. Tác giả quản lý, member/viewer khác chỉ đọc toàn bộ hồ sơ/nhật ký. Không đổi dữ liệu ngày sinh/nhật ký hoặc tự bật chia sẻ toàn bộ hồ sơ cũ.
- Môi trường đã kiểm tra: Git sạch từ 2a41f84; Laragon Apache/MySQL chạy, PHP 8.3.30, Composer 2.9.4, Node 24.14, MySQL 8.4.3. Đọc lại PROJECT_PLAN, AGENTS, trạng thái và tài liệu dữ liệu/API/UI trước sửa.
- Migration 000027 thêm child_household_shares, unique child/owner, FK ghép đến đúng tác giả và membership hộ; cascade thu hồi consent khi gỡ membership tác giả, giữ hồ sơ/nhật ký. Người đọc mất membership bị chặn ở request tiếp theo, tái tham gia của tác giả không khôi phục share cũ. Lỗi migration MySQL đầu tiên do đảo thứ tự cột của unique membership, đã sửa theo user_id/household_id và tiếp tục DDL có kiểm schema, không drop/reset/seed. Migration local đã chạy thành công; smoke MySQL dùng dữ liệu giả/rollback đạt cascade và giữ hồ sơ.
- ChildController: scoped read theo tác giả hoặc share+membership, ghi chỉ tác giả, validate hộ owner/member, version/transaction khóa user/profile/membership. NULL thu hồi, PUT vắng trường giữ nguyên; no-store, audit chỉ metadata. DTO can_manage và hộ chia sẻ; metadata danh sách đọc theo lô, không N+1.
- UI ChildrenView: VSelect chọn Chỉ mình tôi/tên hộ trong VDialog 960px, DateField, nhãn chia sẻ và quản lý/chỉ xem, ẩn nút ghi của người đọc. CalendarShell/SideNavigation/UtilityHub mở module trong hộ. Khi thu hồi từ màn hộ, xóa lựa chọn không còn trong danh sách. Sửa sidebar.spec theo phạm vi mới, mở rộng children.spec hai tài khoản/chia sẻ/thu hồi. Lượt E2E đầu gặp race chọn không gian chưa tải xong; đã chờ tên hộ và kết thúc tải trước mở module, không đổi timeout để che lỗi.
- Đã bật chia sẻ đúng hồ sơ local được yêu cầu vào hộ chứa cả hai tài khoản phụ huynh: đối chiếu mapping private, chủ hồ sơ/membership và duy nhất một hộ chung, khóa/transaction, tăng version và audit. Không đổi chủ, không sửa nhật ký; không ghi tên/ID/ngày sinh vào Git. Script ánh xạ và smoke chỉ trong .local đã ignore.
- Tệp thay đổi: backend ChildController, migration 000027, ChildrenTest; frontend ChildrenView, CalendarShell, SideNavigation, UtilityHub và e2e children/sidebar. Tài liệu AGENTS, DATABASE_DESIGN (ERD), DESIGN_SYSTEM, README, docs/API, SECURITY, UAT và CHILDREN.md mới.
- Kiểm thử: Pint --test đạt; php artisan test 86/86, 1459 assertions SQLite memory; ChildrenTest gồm private/chéo hộ/viewer/read-only/thất bại ghi/thay version/thu hồi/mất membership/cascade/rejoin không khôi phục. ESLint/typecheck đạt, Vitest 21/21 (12 file), build/PWA đạt (main 495,37KB gzip 173,72KB, 64 precache). Children E2E riêng 2/2 đạt; bộ children/sidebar/access/tools cuối đạt 8/8 trên Chrome 360px/1366px, 1,8 phút. git diff --check đạt. Đã xem ảnh dữ liệu giả mobile/desktop, không có dữ liệu thật trong ảnh kiểm thử. Không nhận đã chạy lại toàn bộ 52 E2E sau thay đổi này.
- Giới hạn: chia sẻ cả hồ sơ/nhật ký, một hộ/hồ sơ, người nhận chỉ đọc. Chưa quyền đồng quản lý theo tài khoản/từng trường, chưa thử thiết bị vật lý/hosting hoặc UAT gia đình. Bước tiếp: phụ huynh đăng nhập, chọn Hộ gia đình rồi Bé nhà mình để xem; tác giả có thể thu hồi trong Sửa hồ sơ. Không triển khai production.

## Nhập xe hộ gia đình theo yêu cầu · 16/12/2026
- Đã thêm 3 hồ sơ xe vào đúng hộ được xác minh từ mapping private và membership chủ hộ. Chỉ nhập tên/mẫu/biển số đã được cung cấp; không suy diễn odo, ngày mua, bảo hiểm/đăng kiểm, lịch bảo dưỡng hoặc biển số chưa biết. Tên hiển thị chứa biển số theo schema Xe cộ hiện có; không đổi mã nguồn/schema.
- Script nhập chỉ ở .local đã ignore, dùng Registry để kiểm quyền và validate, khóa hộ, kiểm trùng theo biển số chuẩn hóa/mẫu trong đúng hộ, lưu toàn bộ trong transaction. Audit chỉ metadata. Không ghi tên hộ/xe/biển số hoặc mapping ID vào Git; không đọc/in mật khẩu.
- Kiểm tra thực tế: lần đầu created=3/already_present=0; chạy lại created=0/already_present=3, xác nhận không nhân bản/ghi đè dữ liệu cũ. ToolsTest SQLite memory đạt 3/3 với 42 assertions. Không cần migration/build hoặc chạy lại toàn bộ E2E do chỉ nhập dữ liệu local, app không đổi. Không tạo nhắc việc, nhật ký nhiên liệu, giao dịch hoặc triển khai production.

## Nhập lịch đại gia đình theo yêu cầu · 16/12/2026
- Đã thêm 7 sinh nhật và 1 ngày giỗ dương vào đúng đại gia đình từ mapping private, xác minh membership chủ nhóm và quyền CalendarScope. Sinh nhật chỉ là mốc lịch lặp, không điền năm sinh hoặc sửa hồ sơ/gia phả. Nhắc khi mở ứng dụng vào đúng ngày (lead_days=0, mặc định của Editor).
- Script private trong .local, gọi CalendarController để validate/phân quyền và lưu trong transaction, khóa nhóm, kiểm trùng tiêu đề chuẩn hóa/chu kỳ/ngày. Audit chỉ metadata; không chép tên, ngày sinh/mất hoặc ID gia đình vào Git. Lần đầu created=8/already_present=0; chạy lại created=0/already_present=8. Kiểm tra các lần lặp năm hiện tại và năm sau đúng ngày.
- Giỗ âm chưa nhập: ngày dương và ngày âm người dùng cung cấp không khớp khi đối chiếu vietnamese-lunar 2.3.0 (nguồn MIT hiện có); đã hỏi người dùng chọn ngày giữ theo lời dặn hoặc ngày quy đổi. Không tự sửa mốc đã cung cấp. Tiếp tục mục này khi có trả lời.
- CalendarTest thực tế đạt 5/5, 78 assertions trên SQLite memory. Không đổi app/schema nên không migration/build hoặc chạy lại toàn bộ E2E. Không reset/seed, không sửa lịch cũ, không đồng bộ ngày sinh sang tài khoản hoặc gửi thông báo thật.

## M8 local · kiểm chứng sau các module mới · 16/12/2026
- Theo yêu cầu tiếp tục tuần tự, đối chiếu việc còn mở: các mốc nền tảng đã đạt local, M8 tổng thể cần UAT/thiết bị/hosting thật. Hoàn tất phần độc lập có thể làm tại local, không tự đặt ngày giỗ âm đang chờ xác nhận, không mở production hoặc gửi thật. Hàng đợi rõ ở docs/NEXT_TASKS.md.
- Thêm backend/tools/rehearsal-fixtures.php và mở rộng tools/m8-rehearsal.php: chỉ schema nguồn mới nhaminh_m8_<12hex>, 100.000 giao dịch giả và fixture hồ sơ mã hóa/avatar/consent/bé/trả góp. Restore schema/thư mục mới, đối chiếu 68 bảng, APP_KEY và checksum. Sau restore kiểm API hai tài khoản: mask/không plaintext, ảnh private/consent, bé chỉ đọc và thu hồi, trả góp NULL paid_on/undated, batch nguyên VND và chặn UUID trùng/chéo tài khoản. Cả sáu module_checks đạt.
- Cách ly toàn bộ storage của helper PHP qua router và LARAVEL_STORAGE_PATH trước bootstrap, chỉ copy hai fixture file đã biết vào storage mới, giữ restored/private gốc. Từ chối root đã có; lỗi ghi report rút gọn không SQL/message/credentials. Không đổi DB/storage/APP_KEY của app hoặc xóa schema/artifact. Thêm OperationsTest từ chối seed fixture ngoài schema diễn tập trước mọi ghi.
- Hai lượt diễn tập mở rộng thành công. Lượt cuối backup 1961,94ms, restore 9709,03ms, archive 817.229 bytes, 68 bảng, peak 44.040.192 bytes; chi tiết private .local/m8. Báo cáo median 1532,66ms khi chạy đồng thời E2E, không so như benchmark cùng điều kiện/SLA hosting. Lượt đầu mở rộng helper thử đăng nhập lại phiên A bị 409 đúng quy tắc API; đã dùng phiên có sẵn và jar B độc lập.
- Rà soát hồi quy toàn bộ 52 E2E: 49 đạt, 3 lỗi ở kỳ vọng hub cũ 11 thay vì 12 tiện ích (hai viewport) và thao tác liên kết gia phả khi hồ sơ đang tải (desktop). Cập nhật countdowns.spec với 12 mục và Bé nhà mình; khóa VSelect tài khoản theo busy trong ToolsView. Lượt tập trung sau đó phát hiện selector option toàn trang trùng khi menu cũ đang đóng; profiles.spec đã scope theo tên listbox, chờ đóng menu/hoàn tất tải. Lượt cuối profiles/countdowns/tools/calculator/access/children đạt 12/12 ở Chrome 360px/1366px, 2,4 phút; cả 3 lỗi từ bộ chung đã kiểm lại đạt. Không tuyên bố bộ 52 đã chạy lại toàn bộ sau sửa.
- Pint đạt; php artisan test 87/87, 1463 assertions SQLite memory; OperationsTest/FinanceTest tập trung 11/11, 240 assertions. ESLint/vue-tsc đạt; Vitest 21/21 (12 file); build/PWA cuối đạt, 64 precache, main 495,37KB gzip 173,73KB. Composer validate và audit không advisory/abandoned, npm audit full 0 tại thời điểm chạy. Không nâng binary Composer dùng chung hoặc cập nhật dependency không cần thiết.
- Tệp thay đổi: tools/m8-rehearsal.php, tools/rehearsal-fixtures.php, OperationsTest, ToolsView, e2e profiles/countdowns; AGENTS, docs/API, UAT, BACKUP_RESTORE, M8_LOCAL_REPORT, NEXT_TASKS và trạng thái. Không migration/schema ứng dụng mới. Sửa tài liệu cũ về phạm vi Bé nhà mình để không mâu thuẫn quyền chia sẻ đã triển khai.
- M8 tổng thể vẫn chưa nghiệm thu: cần người dùng thử trên điện thoại thật, môi trường staging/HTTPS/cron/Push/rollback và nguồn luận giải có quyền sử dụng nếu muốn hiển thị trong app. Không bịa kết quả các bước chưa làm, không ảnh/dữ liệu thật trong test, không thay ngày âm chưa xác nhận.

## Yêu cầu 1 · cùng ghi nhật ký bé · 16/12/2026
- Đã nghiệm thu local trước chuyển yêu cầu xe. Migration 000028 thêm child_editors, FK ghép share/membership cascade và child_audits.actor_user_id. Chia sẻ cũ mặc định chỉ xem, tác giả chọn từng editor_ids trong hộ owner/member; viewer luôn bị chặn ghi. Editor CRUD nhật ký, không sửa/xóa profile hoặc quản lý chia sẻ. Version profile tăng đúng chủ hồ sơ khi editor ghi, audit chủ/actor tách riêng không nội dung. Vắng editor_ids giữ grants nếu hộ không đổi; [] thu hồi; đổi/bỏ hộ cascade. Không tự cấp grant cho mọi thành viên.
- ChildController/UI ChildrenView/ChildrenTest/children.spec cập nhật quyền và VSelect Chỉ xem/Cùng cập nhật; tài liệu AGENTS, CHILDREN, API, ERD, UAT, DESIGN_SYSTEM. Đã cấp đúng quyền cùng ghi cho tài khoản phụ huynh được yêu cầu trên hồ sơ local qua mapping private/membership/transaction; không đưa tên/ID/ngày sinh vào Git.
- Pint, lint, typecheck, build/PWA đạt; backend toàn bộ 89/89, 1505 assertions; ChildrenTest 7/7, 135 assertions, gồm cập nhật/xóa nhật ký bằng editor, stale version, cấm quản lý profile, chéo hộ/self/viewer, downgrade/rời hộ/thu hồi và bảo toàn lịch sử. Chrome mobile/desktop children.spec 2/2 đạt (60s), chọn quyền bằng Vuetify trong dialog. Chưa thử thiết bị thật.
- Đã nhập riêng giỗ âm theo mốc người dùng vừa xác nhận bằng CalendarController, nhắc đúng ngày/lặp tháng thường; đối chiếu 5 năm, chạy lại không trùng. Giữ lịch dương và các sinh nhật, không sửa ngày mất trong gia phả/tài khoản. Script và dữ liệu thật chỉ ở .local đã ignore.

## Yêu cầu 2 · biển số và loại xe riêng · 16/12/2026
- Thực hiện sau khi yêu cầu 1 đạt kiểm thử và commit df753c3. Migration 000029 thêm tool_records.vehicle_type/license_plate nullable, unique biển trong hộ và CHECK MySQL chỉ vehicles. Không tự backfill từ tên, down từ chối khi còn metadata. Registry chuẩn hóa uppercase bỏ cách/chấm/gạch, validate loại/độ dài, giữ cột khi PUT vắng trường và NULL mới xóa; trùng cùng hộ409, khác hộ độc lập. Khóa hộ/version/quyền cũ giữ nguyên.
- ToolsView/config/vehicles.ts: VSelect Loại xe (Ô tô/Xe máy/Xe máy điện/Chưa phân loại), ô Biển số riêng, icon và nhãn loại/biển ở danh sách/chi tiết. Xe máy điện chặn fuel mới phía server, bỏ lựa chọn Đổ xăng và L/100km ở UI, vẫn giữ nhật ký cũ và hỗ trợ sửa chữa/bảo dưỡng. Chưa nhật ký sạc/kWh. Đã sửa hai cảnh báo vue-tsc do closure đọc detail có thể undefined; lượt cuối typecheck đạt.
- Đã chuyển đúng 3 hồ sơ local theo yêu cầu sang cột riêng và tên mẫu xe gọn: khóa/xác minh hộ và quyền, Registry validate, snapshot trước sửa trong .local ngoài Git. Không đổi ID/người tạo/nhật ký/nhắc/chi tiết khác. Xe chưa có biển giữ NULL. Lần đầu updated=3/verified=3; chạy lại updated=0/verified=3. Không chép tên/biển số/ID thật vào Git.
- ToolsTest thêm chuẩn hóa/trùng/sửa chính mình/NULL/giữ cột/quyền/chéo hộ/loại sai/module khác, xe điện chặn fuel và rollback guard; đạt 5/5, 68 assertions. Backend toàn bộ 91/91, 1531 assertions; Pint/lint/typecheck đạt, Vitest21/21, build/PWA64 mục đạt. E2E tools.spec mở rộng nhập loại/biển, xác nhận hiển thị và bảo dưỡng xe điện không có xăng; bộ chung Chrome 360px/1366px cuối đạt 52/52 (4 worker, 4,9 phút), gồm co-parent/xe EV/profile/sidebar/lịch/financial/PWA update/readiness; đã xem ảnh xe giả, không có dữ liệu thật trong artifacts. git diff --check đạt.
- Rehearsal fixture mở rộng thêm editor thật trên dữ liệu giả và metadata xe: sau restore editor thêm nhật ký được, chỉ tác giả đổi share, loại/biển đúng và member khác không sửa xe tác giả. Diễn tập 100.000 giao dịch giả, 69 bảng, cả 8 module_checks đạt, APP_KEY/checksum/login/IDOR/UUID/undated giữ đúng; không dùng DB/tệp gia đình. Report chỉ ở .local. M8 tổng thể vẫn chờ UAT thiết bị/hosting, không production.
- Tài liệu cập nhật AGENTS, README, API, ERD, DESIGN_SYSTEM, UAT, CHILDREN (loại mâu thuẫn với quyền editor), VEHICLES mới và trạng thái. Không còn việc xác nhận giỗ âm: đã nhập theo ngày người dùng chốt, không sửa ngày dương hoặc suy diễn năm sinh.

## Bổ sung người đã mất và quan hệ vợ chồng · 16/12/2026
- Theo yêu cầu nhập dữ liệu, đã tạo một hồ sơ gia phả có ngày mất người dùng đã cung cấp và nối đúng quan hệ vợ chồng với người hiện có qua mapping private/linked account. Không suy diễn năm sinh/quan hệ cha mẹ khác, không tạo tài khoản hoặc lịch nhắc mới.
- Registry kiểm quyền/validate, khóa đại gia đình, kiểm trùng người/quan hệ và transaction; audit chỉ metadata. Chạy lại kiểm tra created=0/spouse_link_added=0, hồ sơ/ngày mất/quan hệ giữ đúng. Script/dữ liệu thật chỉ .local đã ignore, không có tên/ngày mất/ID trong Git.
- Không đổi mã nguồn/schema. Theo chỉ dẫn mới của người dùng, không chạy test backend/frontend; chỉ kiểm tra trực tiếp các bản ghi vừa nhập và tính không tạo trùng.

## Admin tạo và gán tài khoản theo đại gia đình · 16/12/2026
- Theo yêu cầu mới, bổ sung quyền admin tài khoản riêng từng family; owner mặc định có quyền, có thể cấp/thu hồi cho member. Viewer không có capability, role enum/quyền đọc tài chính/bé/hồ sơ riêng giữ độc lập. Không mở đăng ký công khai hoặc đặt lại mật khẩu tài khoản cũ.
- Migration 2026_12_16_000030 đã áp dụng local MySQL: family_account_admins FK ghép membership; family_account_households liên kết tường minh và approved_by FK membership chủ hộ; users.must_change_password mặc định false. Tạo mới buộc đổi mật khẩu ban đầu; middleware chặn API nghiệp vụ/nhận lời mời bằng 423, cho /me,/me/password,/logout. Hash mật khẩu, không trả/log plaintext, đổi yêu cầu mật khẩu hiện tại và hủy session cũ.
- FamilyAccountController/FamilyAdministration: directory whitelist theo scope, owner cấp admin, chủ hộ thuộc family phê duyệt thêm người; admin tạo tài khoản mới và gán member/viewer vào hộ đã cho phép hoặc tạo hộ trống với người mới làm owner. Không tự thêm admin vào hộ; không tự gán actor, không overwrite email/membership. Khóa family/membership/hộ, transaction, audit metadata, throttle và no-store. Thu hồi phê duyệt chỉ dừng lần thêm tiếp theo; UI nói rõ người được thêm có quyền dữ liệu dùng chung.
- FamilyAccounts.vue dùng lưới full-width, chip/quyền và hai VDialog 960px/lề12px/cuộn; VSelect toàn bộ danh sách. Spaces giữ quyền thành viên/mã mời trong details, shell bỏ chia cột tài khoản chật. Family desktop đổi nhãn Thành viên & tài khoản, mobile Thành viên. Home/store buộc đổi mật khẩu trước mount module.
- Dữ liệu local: dùng mapping private xác minh chủ đại gia đình đã có admin ngầm định, không cần nâng role. Đã liên kết đúng 3 hộ theo quyền người dùng yêu cầu, không sửa tài khoản/mật khẩu/membership cũ. Chạy lại grants_added=0,links_added=0,households_verified=3. Script/mapping ở .local đã ignore, không chép danh tính, ID, tài chính hoặc credentials vào Git.
- Môi trường đã kiểm tra Git/Laragon/PHP8.3.30/Composer2.9.4/MySQL8.4.3/Node24.14.0. Không seed/reset/restore hoặc gửi email, không dịch vụ ngoài/dependency mới. php -l các file PHP đổi đạt; Pint file đổi đạt; route:list có đủ 5 route. frontend lint/typecheck/build đạt, PWA64 precache; Vite cảnh báo main chunk khoảng 508KB (gzip177KB), không lỗi build.
- Theo chỉ dẫn mới của người dùng, không chạy php artisan test, Vitest hay Playwright. Smoke local private dùng toàn dữ liệu giả trong một transaction: 30 kiểm tra tạo/gán, chặn member chưa cấp quyền/viewer/chéo family/hộ chưa phê duyệt/tự gán, giữ owner và email/membership cũ, thu hồi, DTO tối thiểu, hash/password ban đầu và đổi mật khẩu. Tất cả đạt, rollback toàn bộ. Lượt đầu helper chỉ bắt HttpException nên dừng ở AuthorizationException403 hợp lệ; bổ sung handler phù hợp, hai lượt sau đạt30, không lỗi app. Không coi đây là test suite hoặc UAT giao diện/thiết bị.
- File thay đổi: backend migration, FamilyAccountController, FamilyAdministration, RequirePasswordChange, routes/api, AccountController, User, ProfileData, Space; frontend FamilyAccounts, Spaces, store, Home, CalendarShell, SideNavigation; docs FAMILY_ACCOUNTS, API, SECURITY, UAT, NEXT_TASKS, AGENTS, README, ERD, DESIGN_SYSTEM, DEPLOYMENT và trạng thái này.
- Hạn chế/bước tiếp: UI tương tác dialog/đăng nhập đầu tiên và hồi quy chưa chạy theo yêu cầu; chưa có admin reset mật khẩu/email tự động. M8 tổng thể vẫn chờ UAT/thiết bị/hosting; bổ sung fixture diễn tập cho capability/delegation khi được yêu cầu kiểm thử tiếp. Không đánh dấu nghiệm thu toàn bộ milestone hoặc triển khai production.

## Lời mời cài PWA trong web · 16/12/2026
- Đọc kế hoạch/quy tắc/trạng thái và thiết kế PWA hiện có; Git sạch đầu task. Môi trường Laragon có, PHP8.3.30/Composer2.9.4/MySQL CLI8.4.3/Node24.14.0. Chỉ frontend, không truy vấn/sửa DB, không migration/API hoặc dependency mới.
- InstallPrompt.vue bắt beforeinstallprompt, chỉ gọi prompt trực tiếp trong click người dùng, tiêu thụ event một lần; chờ userChoice, hủy/Để sau hoãn7ngày bằng timestamp localStorage (catch khi storage bị chặn). appinstalled/display-mode standalone ẩn lời mời; không coi accepted là đã cài thành công. Safari iPhone/iPad hiện hướng dẫn Safari/Chia sẻ/Thêm vào Màn hình chính, không nút tự cài giả.
- PwaStatus tích hợp thẻ không chặn trang, tạm ẩn khi offline/lỗi máy chủ/lỗi SW/có cập nhật. Responsive nằm trên bottom nav/safe area, theme/font Be Vietnam Pro chung. Chỉ bản build trong secure context và khi có điều kiện hỗ trợ; Vite dev/HTTP LAN không hứa có prompt. Không xin Notification, gửi Push, reload form hoặc tự đăng ký dịch vụ ngoài.
- Rà soát phát hiện FamilyAccounts lần trước thiếu import component Vuetify và handler nhiều câu trong attribute bị formatter no-semi chuyển thành biểu thức Vue không biên dịch được. Đã import rõ component và tách openAssignment vào script. Kết quả build trước trong mục admin là trước lần format cuối; lỗi được phát hiện/sửa ở task hiện tại, không coi bản commit trước là đã được xác minh build sau format.
- Chạy thực tế npm.cmd run lint, npm.cmd run typecheck đạt. Lượt build đầu lỗi template FamilyAccounts như trên; sửa rồi chạy lại lint/typecheck/build đạt, Vite8,51s, PWA64 precache (1718,65KiB). Còn cảnh báo index518,77KB/gzip180,49KB, không chặn build. git diff --check đạt.
- Theo yêu cầu bỏ test BE/FE trước đó, không chạy PHPUnit/Vitest/Playwright. Chưa thử native install prompt/Android/iPhone thật, chưa triển khai hosting hoặc production. Tình trạng đã cài trong một tab Safari thường không thể suy ra chắc chắn; chỉ ẩn chắc khi appinstalled trong phiên hoặc mở standalone. Không tuyên bố đã cài ứng dụng thật.
- File: frontend/src/reminders/InstallPrompt.vue, PwaStatus.vue, account/FamilyAccounts.vue; README, DESIGN_SYSTEM, docs/UAT và IMPLEMENTATION_STATUS. Nguồn đối chiếu: MDN BeforeInstallPromptEvent/Trigger installation from your app UI (https://developer.mozilla.org/en-US/docs/Web/API/BeforeInstallPromptEvent). Bước sau là UAT cài native trên bản HTTPS/localhost build, hoãn/từ chối/standalone/dark mode theo docs/UAT khi người dùng muốn thử.

## Hướng dẫn hosting miễn phí và sử dụng · 16/12/2026
- Tạo docs/HUONG_DAN_HOSTING_MIEN_PHI.md: quy trình bản sao sạch/demo DB mới, build FE + Composer no-dev, import vào schema hosting trống, document root public, env/APP_KEY riêng, SSL/cookie/CSRF, kiểm tra và cập nhật không overwrite DB. Không có script migration công khai, không upload .local hoặc dữ liệu thật; bootstrap tài khoản qua seed giả ở bản sao local, không seed host.
- Đối chiếu nguồn chính thức: InfinityFree giới hạn JS1MB và hạn chế ngoài htdocs; kiểm artifact hiện tại có tesseract-core*.wasm.js khoảng3,9MB. Ghi rõ nguyên bản chưa phù hợp InfinityFree, không hướng dẫn lách đưa source/secret vào public. Hướng dẫn thử HelioHost Johnny miễn phí (có thể phải chờ slot), Toolkit hỗ trợ document root; PHP/extension/giới hạn và tương thích MySQL/MariaDB vẫn phải kiểm trên tài khoản thật, không khẳng định đã nghiệm thu.
- Tạo docs/HUONG_DAN_SU_DUNG.md: bắt đầu5phút, ba phạm vi/quyền, admin tạo/gán tài khoản, lịch/âm/giỗ, PWA, thu chi/trả góp nhiều kỳ, bé chia sẻ/editor, gia phả/xe/căn bếp/OCR/sổ tay và lưu ý khi gặp409/offline. Không bịa chức năng gửi email, thanh toán hoặc Push đã hoạt động.
- README, DEPLOYMENT và docs/DEPLOYMENT thêm đường dẫn dễ tìm và ghi điều kiện InfinityFree mới. Chỉ thay tài liệu, không sửa code/DB/dependency, không tạo tài khoản hosting/upload/mua dịch vụ hoặc bật gửi thật. Không chạy test BE/FE theo yêu cầu hiện có; rà các bước với source/env.example/seed/public htaccess/menu hiện tại, kiểm Markdown link nội bộ và git diff --check.
- Giới hạn: chưa thử đăng ký/upload/import/HTTPS/install trên hosting/thiết bị thật. Hướng dẫn là quy trình có điều kiện, không bằng chứng app đã chạy trên host miễn phí. Muốn chuyển dữ liệu thật cần kế hoạch riêng và quyền rõ ràng; DB local giữ nguyên.

## Chuẩn bị cấu hình x10Hosting riêng · 17/12/2026
- Theo thông tin DB người dùng cung cấp, tạo .local/x10hosting/.env.hosting và README riêng; đã điền host/tên DB/user/password, secure cookie=true, APP_ENV=production, DEBUG=false, Push/Automation=false. Không sửa backend/.env hoặc kết nối Laragon. Không ghi tên DB/user/password vào tài liệu Git.
- APP_URL/SANCTUM_STATEFUL_DOMAINS còn placeholder domain .invalid; APP_KEY để trống có chủ ý, cần khóa đúng môi trường trước triển khai, không tự tạo mới khi chưa rõ DB đã có dữ liệu mã hóa. Chưa có domain hosting hoặc quyền truy cập panel để cấu hình máy chủ.
- Kiểm bằng Dotenv parser đạt cú pháp và các cờ hosting; git check-ignore xác nhận cả hai tệp private bị ignore. Không kết nối localhost trên máy local để thử DB hosting, không migrate/import/seed/upload hoặc chạy test BE/FE. Đây chỉ là cấu hình DB đã lưu riêng, chưa phải môi trường deploy hoàn chỉnh.

## Đối chiếu schema sau import x10Hosting · 17/12/2026
- Người dùng báo đã chuyển các bảng MyISAM trên hosting sang InnoDB, truy vấn kiểm engine còn0dòng; đây là kết quả do người dùng cung cấp, chưa xác minh hosting trực tiếp. Chưa coi import hoàn chỉnh hoặc tự thêm FK khi chưa biết trạng thái hiện tại.
- Tạo .local/x10hosting/kiem-tra-cau-truc.sql từ metadata schema local, không đọc/xuất bản ghi nghiệp vụ: đối chiếu71bảng/InnoDB,131FK theo tên+cột ghép+bảng/cột cha+action và123PK/UNIQUE/CHECK theo tên/loại. Kiểm PK/UNIQUE/CHECK chỉ sự hiện diện, chưa so biểu thức hoặc định nghĩa index. Tệp chỉ SET biến session và SELECT information_schema, không ALTER/INSERT/UPDATE/DELETE/DROP.
- Chạy chính các truy vấn trên schema local nguồn (thay biến schema trong bộ nhớ) đạt0/0/0dòng, xác minh cú pháp MySQL local; chưa chạy MariaDB hosting. Script sinh/metadata/tệp SQL chỉ .local đã ignore; không có credentials hoặc dữ liệu cá nhân trong artifact. Không sửa dữ liệu local/hosting hoặc chạy test BE/FE. Bước sau: người dùng chạy tệp trong tab SQL trên hosting rồi gửi các ràng buộc thiếu/sai để chuẩn bị lệnh sửa có kiểm soát; không import lại toàn bộ DB.

## Bổ sung ràng buộc hosting sau import gián đoạn · 17/12/2026
- Người dùng cung cấp một trang kết quả FK thiếu và7CHECK thiếu sau khi sửa engine; chưa có toàn bộ kết quả FK (phpMyAdmin có thể phân trang25dòng). Không chỉ sửa các tên đã dán, không drop/reimport DB.
- Đối chiếu budgets local có NO ACTION trong khi FK mặc định MariaDB có thể là RESTRICT. Cập nhật audit riêng để normalize hai action tương đương theo tài liệu MariaDB Foreign Keys, vẫn so đầy đủ cột/bảng/cột ghép và các action khác. Chạy lại audit nguồn local0/0/0.
- Sinh .local/x10hosting/01-kiem-tra-du-lieu.sql: SELECT tổng số bản ghi không có cha cho131FK và vi phạm7CHECK, không trả bản ghi/nội dung. NULL trong khóa ghép được xử lý đúng; CHECK không tính NULL là vi phạm. Preflight nguồn local trả0dòng. Lượt đầu metadata MySQL escape dấu nháy ở CHECK enum khiến SQL đọc không parse; đã chuẩn hóa delimiter của7CHECK đã biết, chặn escape bất ngờ và chạy lại đạt.
- Sinh 02-bo-sung-rang-buoc.sql dành MariaDB10.11: bật kiểm FK/CHECK, reset guard=0, tự chạy lại preflight; chỉ khi không vi phạm mới PREPARE/EXECUTE ALTER ADD cho tên còn thiếu. Giữ nguyên constraint hiện có, không DROP/INSERT/UPDATE/DELETE/reset hoặc tắt kiểm tra; không tự sửa định nghĩa khác. DDL commit riêng, cần backup/dừng writer và dừng khi có bất kỳ lỗi nào. Tệp review.txt chỉ để xem DDL, không dùng chạy trực tiếp vì không có guard bỏ qua tên đã có.
- PHP generator syntax đạt, preflight SELECT và audit đã chạy trên MySQL local; chưa chạy PREPARE/ALTER trên local hoặc MariaDB hosting, chưa khẳng định import hoàn chỉnh. Không chạy test BE/FE theo yêu cầu. Script/tệp SQL/review/metadata chỉ .local đã ignore; không credentials hoặc dữ liệu cá nhân trong Git. Không có thay đổi DB hoặc deploy từ agent.
- Người dùng cần chạy01, nếu0dòng thì backup rồi chạy02, cuối cùng audit mới; gửi lỗi/dòng còn lại. PK/UNIQUE/CHECK hiện diện không chứng minh đầy đủ biểu thức/cột index hoặc đủ dữ liệu import; còn phải đối chiếu khi cần và thử quyền trên hosting bằng dữ liệu giả.

## Chuẩn bị gói upload x10Hosting theo domain được cấp · 17/12/2026
- Điền APP_URL HTTPS và SANCTUM_STATEFUL_DOMAINS trong .local/x10hosting/.env.hosting theo domain người dùng cung cấp. DB đã được người dùng chuyển từ local nên giữ đúng APP_KEY nguồn, chỉ cập nhật tệp private, không tạo key mới hoặc sửa backend/.env. Kiểm Dotenv/domain/cookie/debug/key bằng so khớp bool, không in secret.
- Tạo release riêng từ các file backend được Git theo dõi, không đụng working source. Composer install --no-dev --optimize-autoloader --no-scripts từ lock (89package), check-platform-reqs --no-dev và package:discover đạt trên PHP8.3.30 local. Không đặt env hosting trong release khi chạy Composer/Artisan, không kết nối DB hosting/migrate/seed.
- frontend lint/typecheck/build đạt (11,29s, PWA64), còn warning index518,77KB. Copy static+OCR vào public_html, Laravel vào nhaminh_backend cùng cấp. Chỉ index.php của gói được sửa ba đường dẫn maintenance/autoload/bootstrap và usePublicPath(__DIR__), php -l đạt. Không thay index.php nguồn hoặc public root của Laragon.
- Archive private có7627file, dữ liệu giải nén58.422.054bytes, ZIP22.556.892bytes. ZipArchive CHECKCONS và kiểm file bắt buộc đạt. Không .env/DB/file upload cá nhân/node_modules/.git/.local hoặc config/route cache máy local; không tìm đường dẫn workspace trong bootstrap/cache và vendor/composer. Gói, hash/report và hướng dẫn chi tiết chỉ .local đã ignore.
- Hướng dẫn upload private: domain root chứa public_html và nhaminh_backend cùng cấp; env upload riêng vào backend, PHP8.3/8.4+extension, HTTPS/cookie, quyền ghi, kiểm health/login/quyền, không seed/import DB lại. Với private_html/cấu trúc/open_basedir khác cần đối chiếu panel, không đưa source/secret vào public. Chưa chuyển storage/app/private thật, DB có tham chiếu ảnh/tệp cũ có thể chưa đọc được.
- Chỉ kiểm đóng gói/compile, không chạy test BE/FE theo yêu cầu, chưa chạy HTTP package hoặc deploy/SSL/PHP/DB trên hosting. Không bật Cron/Push/email, không upload/gửi thật hoặc thay dữ liệu local. Bước sau người dùng upload gói và env theo HUONG-DAN-UPLOAD.txt rồi kiểm API health bằng trình duyệt.

## Chia sẻ local HTTPS tạm để vợ test qua 4G · 17/12/2026
- Người dùng xác nhận khác mạng/4G và muốn vợ test cùng. Tạo Quick Tunnel miễn phí thay vì tắt cookie HTTPS hoặc chờ SSL x10; không sửa cấu hình/deploy x10, không mở port router, không dịch vụ tự khởi động Windows.
- Tải cloudflared portable2026.12.1 từ GitHub chính thức theo tài liệu Cloudflare, đối chiếu SHA256 với digest release trước chạy, giữ binary/report ngoài Git trong .local/tools. Không tài khoản/token/tên miền trả phí.
- Gateway PHP riêng chỉ bind127.0.0.1:18765, static từ frontend/dist, API/Sanctum qua app local hiện có. Không expose Vite/dev/source/private files; path/extension/host whitelist, API auth giữ nguyên. Chỉ process env override domain HTTPS/Sanctum, Secure cookie tên phiên riêng, debug=false, Push/Automation=false, config cache path riêng; nguyên .env/APP_KEY/DB local. HTTPS proxy được nhận trong router riêng khi host khớp và forwarded proto HTTPS, không sửa trusted proxy toàn app.
- Tunnel-agent Node lọc/discard toàn bộ raw connector logs để không giữ URL/query/header khi có lỗi; gateway stdio ignore, không log access request. Chỉ lưu URL/PID/trạng thái trong .local. Luồng đầu dùng logfile bootstrap đã được thay bằng agent lọc và xóa nội dung raw log do agent tạo, không đụng log người dùng khác.
- Smoke HTTP thật qua URL HTTPS: trang200 đúng app, health200/statusok, guest /me401, /.env404, csrf204, cookieSecure=true, POST đăng nhập giả với CSRF đúng trả401 (không419). Không đọc mật khẩu, đăng nhập tài khoản thật, tạo fixture hoặc gửi email/Push. Không chạy test BE/FE; chưa test trình duyệt/4G của vợ hoặc đăng nhập thành công thực tế.
- Có MO-CHIA-SE.cmd/start.cjs để mở lại và lấy link mới, TAT-CHIA-SE.cmd/ps1 xác minh PID/exe/command trước dừng; dùng ExecutionPolicy Bypass chỉ cho tiến trình helper, không đổi policy máy. Kiểm cú pháp PHP/Node/PowerShell đạt; helper dừng instance đầu đúng hai tiến trình và giữ Laragon/Vite. Agent mới đang chạy, link chỉ ở state private và trả riêng cho người dùng, không commit.
- Quan trọng: đây là cùng DB/storage local, thao tác vợ ghi sẽ lưu dữ liệu đang dùng; quyền tài khoản/hộ/chia sẻ bé không tự mở rộng. Máy/MySQL/các tiến trình cần chạy và không sleep. Link tạm đổi khi mở lại, không SLA, không xem là production hoặc nơi cài PWA ổn định. Hướng dẫn private có đầy đủ cách mở/tắt; không chuyển dữ liệu thật vào fixture/artifact.
- Nguồn: https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/ và trang downloads chính thức. Chưa triển khai hosting thật, thay đổi source duy nhất là trạng thái này.

## Back trên điện thoại và khôi phục phiên PWA · 17/12/2026
- Đọc video bằng skill video-tool:video-understanding: clip16,25s không audio, menu chuyển Trang chủ/Lịch và ở cuối khoảng15–16s về launcher. Clip không có đoạn mở lại/đăng nhập nên chưa kết luận cookie thật bị xóa. Không đưa video/khung hình/thông tin cá nhân vào Git hoặc artifact công khai.
- CalendarShell trước đây dùng tab/view refs, không push route khi đổi màn, phù hợp nguyên nhân Back bỏ qua màn nội bộ. Thêm shellHistory.ts dùng Vue Router/hash cho menu/tab lịch/chi tiết ngày/module sổ gia đình, Back/Forward khôi phục state. Đổi tháng replace entry, không nhét một bước Back mỗi tháng; queue điều hướng tránh bỏ ý định khi nhấn nhanh. Whitelist screen/module theo scope, lọc ngày đúng khoảng; hash không tên/ID hồ sơ/tiền/token, API policy giữ nguyên. Khi Back giữa module registry, tăng visit để khôi phục component đúng module.
- Không tạo vòng history chặn thoát: ở Trang chủ đầu lịch sử Back vẫn có thể đóng app. Chưa route hóa mọi tab/chi tiết nội bộ các module, không bảo đảm mọi gesture khác của hệ điều hành. Không đưa editor/form/ghi chú vào history hoặc tự gửi/lưu form.
- Home chờ kiểm phiên trước hiển thị đăng nhập; mạng/health/API lỗi có trạng thái thử lại, không coi là đăng xuất. Account store khi419 đang có profile: GETcsrf + GETme kiểm phiên, chỉ xóa auth khi401; không replay mutation (đặc biệt tài chính). Giữ backend auth/lifetime/CSRF/cookie hiện tại, không thêm remember-me hoặc lưu token/password vào JS storage.
- Kiểm metadata cookie HTTPS live với request guest: persistent=true, Secure=true, còn120phút; không in cookie hoặc dùng mật khẩu thật. Chưa xác minh vì sao điện thoại mất phiên sau mở lại; host mới/phiên hết hạn hoặc cookie bị trình duyệt xóa vẫn cần đăng nhập.
- PwaStatus chủ động check reg.update khi mở app, chỉ nhắc chứ không reload tự động; người dùng lưu rồi xác nhận cập nhật. Lint/typecheck/build cuối đạt, PWA64 precache1722,05KiB, Vite7,43s; còn cảnh báo main522,26KB/gzip181,80KB. Lượt đầu typecheck chỉ ra showDay dùng trước khai báo; đã di chuyển khai báo trước history và chạy lại đạt. Các lệnh lượt cuối chặn build nếu lint/typecheck lỗi.
- Theo yêu cầu hiện có không chạy bộ test BE/FE/Vitest/Playwright. HTTP smoke qua link tunnel cũ: root/bundle/SW200, SHA256bundle khớp dist mới, SWno-store. Không đăng nhập thật, không nghiệm thu thao tác vuốt/đóng mở PWA trên thiết bị; cần người dùng thử Trang chủ→Lịch→Back, Forward, dialog, cùng URL và mạng chậm theo docs/UAT. DB/localenv/process tunnel giữ nguyên.
- File: shellHistory, CalendarShell, Home, account/store, PwaStatus; DESIGN_SYSTEM, hướng dẫn sử dụng, UAT, AGENTS và trạng thái. Không migration/API/ERD mới hoặc backend change. Gói ZIP x10 đã chuẩn bị trước vẫn là bản cũ; bản dist hiện tại đã phục vụ live qua tunnel, chưa upload lại hosting.

## Admin sửa hồ sơ, avatar và reset tài khoản · 17/12/2026
- Theo yêu cầu bổ sung, owner family có thể quản lý member/viewer gồm delegated admin, delegated admin chỉ người thường; chặn self/owner/admin khác khi không phải chủ. Quyền owner hiện có tự hiệu lực, không đổi role hoặc dữ liệu thật/CCCD/consent. Account được reset là account toàn hệ thống; UI/tài liệu nói rõ admin biết mật khẩu tạm và có khả năng kiểm soát tài khoản đến khi người nhận đổi, không quảng cáo riêng tư tuyệt đối chỉ vì policy module trực tiếp không đổi.
- ManagedAccount kiểm current scope/cap/hierarchy và khóa family/members/user; revision HMAC opaque từ profile/password hash bằng APP_KEY chống admin ghi đè snapshot cũ. Không DB/schema mới: không cần migration/reset/import. Directory thêm basic profile/avatar/revision chỉ cho target can_manage; không select CCCD/remember_token và không trả hash/avatar_path. FamilyMemberAccountController thêm POST profile multipart, POST password và GET avatar riêng, CSRF/auth/throttle6/min/no-store.
- Sửa name/email/DOB/gender/nickname/avatar cần password admin. Đổi email unique, rotate remember_token và hủy sessions target. Reset cần revision/password admin/tên chính xác/password tạm confirmed12–72 và khác mật khẩu cũ; hash/rotate remember_token/must_change_password=true/delete target sessions/audit metadata atomic. Không gửi email, impersonate tự động, trả/log plaintext hoặc replay mutation.
- AvatarFile tách encoder dùng chung với self profile: JPEG/PNG/WebP2MB/2048px → JPEG≤512px bỏ metadata, private storage; kiểm quyền trước xử lý và kiểm lại trong transaction, dọn file mới khi lỗi, xóa file cũ sau commit. CCCD/chia sẻ vẫn do tài khoản, gia phả không tự bật consent.
- API authenticated và invitations/accept thêm Sanctum AuthenticateSession, chặn phiên có hash cũ cả khi request chạy dở lưu lại session sau reset. Tự đổi mật khẩu dùng locked user/fresh Hashcheck và cập nhật guard web trước response để giữ phiên vừa đổi; self sensitive profile cũng so password với locked user để tránh dùng snapshot auth cũ.
- FamilyAccountEditor VDialog960px, DateField1900–hôm nay, VSelect giới tính, VFileInput avatar, xóa/giữ ảnh. Card có avatar/nút Sửa tài khoản/Đặt lại mật khẩu và nhãn Cần đổi mật khẩu. Mật khẩu admin tách rõ mật khẩu tạm; hủy/unmount xóa secret/file khỏi state, không browser storage. Không lưu/đọc credentials thật trong lúc phát triển.
- Kiểm thực tế private smoke:31kiểm tra giả trong một DBtransaction rollback, Storage root riêng .local và avatar hình học. Đạt profile/phiên cũ/revision409/unknown CCCD422, avatar resize/serve/cleanup, DTO whitelist, viewer403/self403/owner/admin bảo vệ/chéo family404/thu hồi403, reset tên sai422/hash/force flag/sessiondelete, đổi password tạm và session hash mới giữ hợp lệ. Không dùng bản ghi thật làm fixture. Không chạy suite PHPUnit/Vitest/Playwright theo yêu cầu hiện có; chưa kiểm dialog/file picker trên thiết bị thật.
- Pint và php-l7file PHP đạt; route:list8route quản trị; frontend lint/typecheck/build cuối đạt, Vite7,49s/PWA64, còn main≈537KB/gzip186KB warning. HTTP qua tunnel cũ root/bundle200, bundle SHA256 khớp dist, guest avatar admin401. Chưa login thật/chỉnh hoặc reset tài khoản gia đình; backend/frontend đang phục vụ bản mới trên local/tunnel, chưa cập nhật gói ZIP/upload x10.
- Tài liệu AGENTS, README, API, ERD, DESIGN_SYSTEM, SECURITY, ACCOUNT_PROFILES, FAMILY_ACCOUNTS, hướng dẫn sử dụng, DEPLOYMENT/UAT và trạng thái đồng bộ. Bước sau: người dùng cập nhật PWA, thử sửa/avatar và reset theo quyền; phần UAT/hosting/M8 tổng thể chưa tự đánh dấu hoàn tất.

## Làm lại nút/icon và thẻ tài khoản · 17/12/2026
- FamilyAccounts dùng thẻ viền mảnh8px, avatar48px/hai initials bỏ nội dung ngoặc, header tên/email rõ, chip role có icon và nhãn Bạn cho tài khoản đang dùng. Nhãn Chủ hộ tách khỏi Chủ đại gia đình, không lặp admin chip cho owner. Hộ thành hàng nền nhẹ thay viền pill đậm.
- Footer Sửa hồ sơ là hành động chính tonal/primary có icon, Gán hộ là phụ có icon. Reset mật khẩu/cấp-thu hồi admin vào VMenu⋯, VListItem icon/title/subtitle, aria-label/title theo người, min touch44px, popup270px và role conditions giữ nguyên. Toolbar Tải lại có icon, phần quản trị gọn với số người. Không endpoint/schema/DB hoặc permission change.
- Kiểm thực tế lint/typecheck/build cuối đạt, Vite8,08s/PWA64, còn cảnh báo main538,80KB/gzip186,34KB. Không chạy backend/Vitest/E2E suite. Riêng rà thiết kế bằng headless Chrome renderer với toàn bộ API bị intercept dữ liệu giả (6thẻ), không cookie thật/mutation DB: desktop1440px, mobile390px, popup và dark mode; không pageerror hoặc tràn ngang. Đã xem các ảnh preview giả, giữ .local ngoài Git, không dùng ảnh/dữ liệu người nhà.
- Tài liệu DESIGN_SYSTEM/FAMILY_ACCOUNTS/hướng dẫn sử dụng cập nhật đường dẫn Sửa hồ sơ và menu⋯. Chỉ frontend + docs, không migration cần chạy hoặc seed. Bản build mới phục vụ qua tunnel hiện tại; người dùng lưu rồi xác nhận Cập nhật PWA, chưa upload lại x10 hoặc thử điện thoại vật lý. Gói ZIP hosting cũ chưa tự thay đổi.

## Gọn lại quyền thành viên, mã mời và không gian · 17/12/2026
- Spaces bỏ row trải ngang ba phía; danh sách có initials/tên/nhãn Bạn, VSelect role128–152px cạnh tên, icon gỡ có aria-label và xác nhận. Quyền owner/member/viewer, payload và endpoint giữ nguyên. Owner mới thấy form tạo/thu hồi mã mời; danh sách mời chờ có email/role và nút thu hồi.
- Desktop chia danh sách + khung mời, <=1050px về một cột. Trường outlined density compact, chỉnh box-sizing border-box trong phạm vi input của các panel để chiều cao40px không bị cộng padding thành56px. Chữ phụ theo --muted, nút vẫn tối thiểu44px. Không đổi CSS field toàn ứng dụng.
- Tạo không gian mở VDialog640px, lề12px/scroll, loại VSelect và tên compact, hủy/đóng, khóa khi busy và hiện lỗi. CalendarShell chuyển AccountForm invite-only vào slot của Spaces để hai thẻ cuối trang cùng grid; nhận mã mời input/nút cạnh nhau, mobile nhỏ xuống hàng. Luồng login/đổi mật khẩu không đổi.
- File: frontend/src/account/Spaces.vue, AccountForm.vue, calendar/CalendarShell.vue; DESIGN_SYSTEM.md, docs/HUONG_DAN_SU_DUNG.md và trạng thái này. Không backend/schema/migration/API/ERD hoặc ghi DB, không dùng người nhà làm fixture.
- Lint/typecheck/build cuối đạt (Vite7,29s/PWA64 precache1755,06KiB); còn cảnh báo main542,96KB/gzip187,39KB. git diff --check đạt. Không chạy bộ test BE/FE theo yêu cầu. Rà giao diện headless Chrome bằng API giả toàn bộ: desktop1440/mobile390 không pageerror/tràn ngang; VSelect role đo40px; mở/chọn loại không gian trong dialog cả hai viewport đạt. Đã xem ảnh giả, chỉ lưu .local ignored. Lượt preview đầu chọn vào input ẩn của Vuetify timeout; đổi mục tiêu sang bề mặt field rồi chạy lại đạt, không sửa hành vi ứng dụng vì lỗi selector này. Chưa thử điện thoại thật/dark mode riêng cho lượt chỉnh này.
- Link chia sẻ hiện tại root/bundle200 và SHA256 khớp dist mới. Người dùng lưu việc rồi xác nhận Cập nhật PWA để nhận bản mới; không tự reload form. Gói hosting ZIP cũ chưa cập nhật, chưa upload hosting. Bước tiếp: người dùng rà trang thành viên trên máy/điện thoại và tiếp tục UAT thực tế.

## Căn hàng Giới tính trong popup sửa tài khoản · 17/12/2026
- FamilyAccountEditor đồng nhất text/select/file field outlined compact, hide-details auto; grid gap16px và khoảng cách hàng16px. Border-box chỉ trong form để VSelect không cộng padding thành chiều cao dư. Không backend, migration hay dữ liệu/quyền thay đổi.
- Lint/typecheck/build đạt (Vite7,68s/PWA64); còn cảnh báo chunk chính >500KB. Rà dialog bằng Chrome với API giả hoàn toàn: chọn Nam thành công, Biệt danh và Giới tính cùng height40px/top387,22px, không pageerror; ảnh .local ignored đã xem. Không chạy bộ test BE/FE, không đăng nhập/chỉnh người dùng thật, chưa thử thiết bị vật lý.
- File: FamilyAccountEditor.vue, DESIGN_SYSTEM.md, IMPLEMENTATION_STATUS.md. Dist mới phục vụ local/tunnel; người dùng cập nhật PWA rồi mở lại popup.

## Mobile: lưới truy cập nhanh và tiện ích · 17/12/2026
- CalendarShell thay các dòng phím tắt lặp bằng quickActions computed lọc scope; dùng go/shortcut hiện có để giữ route/history. Cá nhân10/hộ14/đại gia đình6 mục, bổ sung lối tắt đến các module hiện có; không mở quyền mới hoặc đọc API tài chính chỉ để hiển thị.
- Mobile<=959px icon42px + nhãn11px lưới4cột (<360px3cột), nút tối thiểu76px; đặt sau thẻ hôm nay, trước agenda/lịch nhỏ. Giảm hero padding/title, agenda rỗng padding/font và bỏ min-height thừa, giữ bottom nav5đích và padding an toàn. Desktop giữ layout hai cột; không đổi lịch tính/ngày/nhắc.
- UtilityHub<=599px lưới3cột, icon40px/nhãn11px và chiều cao tối thiểu108px; ẩn mô tả dài/mũi tên trên mobile, aria-label tên tiện ích giữ nguyên. Desktop mô tả đầy đủ như cũ.
- File: frontend/src/calendar/CalendarShell.vue, shell.css, UtilityHub.vue; DESIGN_SYSTEM.md và trạng thái. Không backend/schema/migration hoặc thay đổi DB/dữ liệu.
- Lint/typecheck/build cuối đạt (Vite8,37s/PWA64 precache1758,21KiB); còn cảnh báo main khoảng544KB >500KB. Không chạy bộ test BE/FE theo yêu cầu hiện có. Chrome preview dùng toàn bộ API giả, scope personal/household/family_group ở320px và390px: home shortcuts10/14/6, utility8/12/4, không pageerror hoặc tràn ngang. Đã xem ảnh giả home cá nhân và hub hộ; .local ignored, không ảnh/dữ liệu thật. Chưa thử thiết bị vật lý hoặc nghiệm thu tương tác mọi module.
- Link chia sẻ hiện tại root/bundle200, SHA256 khớp dist mới. Người dùng lưu rồi xác nhận Cập nhật PWA để nhận bản này; ZIP hosting cũ chưa cập nhật. Bước sau: người dùng rà kích thước chữ/độ dễ bấm trên điện thoại thực tế.

## Tên đăng nhập riêng và liên hệ tài khoản · 17/12/2026

- Đọc lại PROJECT_PLAN/AGENTS, trạng thái và tài liệu hồ sơ/quyền/API/ERD; Git đầu lượt sạch. Laragon/httpd/mysqld đang chạy; PHP8.3.30, Composer2.9.4, Node24.14.0, MySQL CLI8.4.3. Không đọc/in credential thật, reset/seed DB hoặc gửi email/MXH.
- Migration000031: username varchar40 unique bắt buộc, email unique nullable, phone_1/phone_2, Facebook/Zalo/TikTok/Instagram, quê quán/nơi ở/nghề nghiệp/giới thiệu nullable. Backfill chỉ username từ email legacy; chuẩn hóa chữ thường/ASCII, ngắn dùng user_ID, trùng thêm hậu tố. Local đã chạy đúng migration này qua helper guard local/loopback; fingerprint toàn bộ trường users cũ trước/sau khớp, username hợp lệ/unique. Mật khẩu/membership/avatar/CCCD encrypted/trường cũ không đổi. Không nhập liên hệ thật hoặc tự tạo tài khoản thực. Down chặn khi users còn dữ liệu.
- Login API nhận username/password, không email fallback; normalized uppercase/trim, Sanctum/CSRF/throttle giữ nguyên. Email chỉ liên hệ, vắng/null được; nếu có vẫn unique. Đổi username/email cần password actor, rotate remember_token, xóa phiên DB cũ; self giữ phiên hiện tại. Admin giữ can_manage/family hierarchy/password/revision, token HMAC gồm trường mới để tránh ghi đè contact snapshot cũ.
- AccountFields là validator chung, hai số điện thoại chuẩn hóa dấu cách/chấm/gạch/ngoặc, giữ0đầu và+ đầu, 7–15số. Mạng xã hội là văn bản tên/số/liên kết, không fetch/mở URL hoặc lưu mật khẩu MXH. Contacts chỉ self/target can_manage, không DTO gia phả hoặc chia sẻ ngầm. Cột CCCD legacy vẫn encrypted/hidden nhưng dừng thu thập: bỏ UI, /me không trả masked, API reject ghi/xóa; không tự purge dữ liệu cũ.
- UI: login dùng Tên đăng nhập; UserMenu/card hiển thị username; self/admin/create có ContactFields chung nhóm Liên hệ/Mạng xã hội/Thông tin thêm, compact40px và responsive. Email tùy chọn. Tạo mới gom liên hệ vào details. Mã mời vẫn email-bound: tài khoản không email cần bổ sung email nếu dùng cách nhận mã này; khách mới chọn thêm username. Chưa gửi email/thông báo email, xác minh số/hộp thư, khôi phục qua email hoặc đồng bộ MXH.
- Kiểm nhanh29điểm bằng controller/DB trên SQLite memory/storage tách hoàn toàn: migration/backfill trùng/bảo toàn cũ/down guard, login username uppercase/no email/wrong pass/email-only422, contacts/null email/format/duplicate/password đổi tên, CCCD reject/masked absent, admin revision409/viewer403/chéo family404/self403, create không email/force-password, invite guest username, DTO cây không liên hệ. Lượt đầu helper lấy revision từ model vừa tạo thiếu giá trị default dẫn409; sửa fixture refresh trước chụp revision rồi chạy lại29đạt, không thay logic quyền vì lỗi fixture.
- Thêm AccountIdentityTest và cập nhật nguồn hồi quy Access/Onboarding/AccountProfiles, selector đăng nhập trong E2E/PWA và parser sandbox/fixture M8 sang demo_*; không chạy PHPUnit/Vitest/E2E/M8 suites theo yêu cầu hiện có. Không coi cập nhật nguồn test là đã chạy test. Pint18file đạt, php-l các file auth/validation/migration đạt; frontend lint/typecheck/build cuối đạt, Vite8,39s/PWA62 precache1763,53KiB, còn cảnh báo main553,77KB/gzip190,09KB >500KB. Typecheck lượt đầu bắt một biến nationalId cũ, đã gỡ và chạy lại đạt.
- Chrome preview với API giả hoàn toàn: login mobile390, self profile mobile390 và admin desktop1440 nhập trường liên hệ không pageerror/tràn ngang; email không required, CCCD0ô. Đã xem ảnh .local ignored. Popup dài scroll có footer giữ, screenshot đầu chụp khi transition chưa ổn định, rà lại dialog hiện và cuộn về đầu. Chưa thử mobile vật lý/dark mode/hosting hoặc login thực bằng mật khẩu gia đình.
- File chính: migration000031, Profiles/AccountFields/ProfileData/ManagedAccount, Models/User, AccountController/FamilyAccountController/FamilyMemberAccountController/InvitationController, bootstrap và factory/seeder; frontend account ContactFields/contactFields/AccountForm/ProfileForm/FamilyAccounts/FamilyAccountEditor/UserMenu/store; nguồn test và công cụ diễn tập đổi hợp đồng login. Docs USER_IDENTITY mới, README/API/ERD/ACCOUNT_PROFILES/FAMILY_ACCOUNTS/SECURITY/DESIGN_SYSTEM/DEPLOYMENT/UAT/hướng dẫn sử dụng/AGENTS đồng bộ.
- Link chia sẻ cũ root/bundle200, SHA256 khớp dist mới; local backend đã chạy schema mới. Người dùng lưu rồi Cập nhật PWA trước khi đăng nhập lại, tên chính xác xem Hồ sơ/thẻ admin; mật khẩu giữ nguyên. Frontend cũ gửi email sẽ422 nên phải cập nhật. Gói ZIP/x10 cũ chưa cập nhật; bước sau UAT đổi username/email và liên hệ bằng tài khoản giả riêng, không tự reset tài khoản thật.

## Gia phả: bố cục quan hệ gọn · 17/12/2026
- ToolsView: giữ cây làm vùng chính; danh sách thành viên phụ nằm trong details. Quan hệ dùng lưới auto-fit tối thiểu310px (3 cột ở viewport1440px, 1 cột390px), thẻ có icon SVG và nút gỡ44px, nhãn truy cập riêng. Không suy diễn/gộp/xóa quan hệ hiện có.
- Liên kết hai người chuyển vào VDialog tối đa960px, lề12px, cuộn; VSelect compact40px, xem trước chiều quan hệ, Hủy/đóng không ghi, chặn cùng một người và xóa lựa chọn trùng khi đổi người thứ nhất. Lưu thành công đóng dialog. Nền popup lấy màu Vuetify trực tiếp do teleport ra ngoài .v-application.
- File: frontend/src/tools/ToolsView.vue, DESIGN_SYSTEM.md, IMPLEMENTATION_STATUS.md. Thay đổi ProfileForm có trước lượt này được giữ nguyên, không đưa vào commit gia phả. Không migration/API/ERD hay thay đổi dữ liệu, backend hoặc chính sách quyền.
- Môi trường: Laragon chạy, PHP8.3.30/Composer2.9.4/MySQL CLI8.4.3 qua đường dẫn bin Laragon; Node24.14.0/npm11.9.0. PATH mặc định không có PHP/Composer/MySQL. Git kiểm tra trước sửa.
- Kiểm tra UI bằng Chrome headless với API chặn và trả dữ liệu giả: desktop1440/mobile390, mở popup, chọn người thứ nhất/thứ hai, đóng bằng Hủy; các field40px, không tràn ngang trang hoặc pageerror. Ảnh minh họa đã xem trong .local ignored. Mock nền notifications bị gọi lặp, nên lượt xem này chỉ xác nhận bố cục/tương tác chọn và đóng popup; không dùng làm kết luận về polling hoặc tích hợp API. Không ghi quan hệ thật, không đọc fixture tài khoản gia đình. Chưa thử thiết bị vật lý, dark mode hoặc luồng ghi/IDOR; không chạy suite BE/FE theo yêu cầu đang áp dụng.
- Typecheck lần đầu phát hiện nhánh kiểm module people không thể tới trong v-else của danh sách; đã bỏ nhánh dư và chạy lại. Bản đầu popup thiếu biến màu khi teleport, đã chỉnh và xem lại ảnh mobile.
- Kết quả cuối: npm.cmd run lint, typecheck, build đều exit0; Vite7,46s, PWA62 precache1770,70KiB. Còn cảnh báo main553,57KB >500KB. Diff-check riêng3file của task đạt; ProfileForm có whitespace tồn tại từ lượt trước, không sửa trong task này. Bước tiếp: người dùng tải lại màn Gia phả để duyệt bố cục trên điện thoại thật.

## Tử vi: hiển thị dữ liệu tra cứu năm · 17/12/2026
- ZodiacView thêm bảng Can Chi, nạp âm của năm và quan hệ địa chi với tuổi đang tra, kèm lời giải thích ngắn theo nhãn quan hệ hiện có. Đổi nhãn để phân biệt thông tin dữ liệu trong ứng dụng với bài luận giải dẫn nguồn bên ngoài; làm rõ chưa có bộ dự báo được cấp quyền cho bốn lĩnh vực.
- Không thêm nguồn dự báo hoặc kết luận về vận hạn/con người. Giữ câu hỏi tự nhìn lại riêng. Cập nhật docs/ALMANAC.md.
- Theo yêu cầu người dùng, không chạy test, lint, typecheck hoặc build; chưa xác nhận tương tác hay responsive. Chưa thử trình duyệt/thiết bị thật. Bước tiếp: người dùng xem lại màn Tử vi và thử chọn các chi/năm khác.

## Xem ngày: tờ lịch và nhắc sóc vọng · 17/12/2026
- DayView mặc định hiển thị kiểu tờ lịch theo ảnh tham khảo, dùng ngày dương lớn và các dữ liệu âm lịch/Can Chi/tiết/ngày giờ đã có; nút chuyển qua lại giữ nguyên giao diện tra cứu trước đây. CSS co giãn theo màn hẹp.
- Thêm lời nhắc mùng 1/rằm bật mặc định trước 3 ngày, cấu hình tắt hoặc chọn 0–30 ngày. Ngày được tính từ lịch âm cục bộ kể cả tháng nhuận; cài đặt localStorage theo ID tài khoản. Khi đang trong khoảng nhắc, Trang chủ hiện nhắc mua đồ thắp hương và nút mở Xem ngày. Không thêm API/schema, không tạo event hoặc bật Push/Cron.
- Hạn chế: nhắc chỉ hiện khi mở ứng dụng; cài đặt không đồng bộ thiết bị. Đã đọc nhanh source liên quan, docs lịch, kiểm Git trước sửa; Laragon/httpd/mysqld hiện chạy, PHP/Composer/MySQL không có trên PATH, Node/npm có trên PATH. Không kiểm tra phiên bản executable Laragon trong lượt này.
- Theo yêu cầu người dùng không chạy test hoặc lint. Sau khi người dùng báo chưa thấy trên app, đã chạy riêng `npm.cmd run build` để cập nhật bundle local: Vite thành công 9,51 giây; chunk chính 558,77KB vượt cảnh báo 500KB. Đây không phải deploy; chưa xác nhận biên giới tháng nhuận, tương tác hay responsive. Chưa thử thiết bị thật. Bước sau: tải lại app/PWA để nhận bundle rồi người dùng kiểm tra tờ lịch, giao diện cũ và các mức nhắc.

## Đổi không gian: trạng thái loading · 17/12/2026
- CalendarShell hiển thị overlay có spinner và tên không gian trong toàn bộ lúc `account.select` lưu lựa chọn, tải lại `/me` và danh sách quyền. Đóng menu trước khi đổi, bỏ qua không gian đang chọn và chặn chọn lặp khi `account.busy`. Tự ẩn cả khi có lỗi.
- Ban đầu dùng Vuetify VOverlay nhưng người dùng báo giao diện neo sai góc và chữ đen. Đã thay bằng lớp phủ fixed trực tiếp trong shell, căn giữa, nền scrim và hộp theme tương phản; spinner vẫn dùng VProgressCircular. Không thay đổi quyền, route, API hoặc dữ liệu.
- Không chạy test hoặc lint. Sau khi sửa, `npm.cmd run build` thành công 8,14 giây, PWA precache 62 mục/1788,94 KiB; bundle local đã cập nhật. Cảnh báo chunk chính >500KB vẫn còn. Chưa kiểm thử UI; để người dùng review loading desktop/mobile, lần đổi thất bại và đổi lại cùng không gian.

## Bé nhà mình: rút gọn nội dung và desktop · 17/12/2026
- Gỡ hero trùng tên trang và tên tài khoản, đoạn giải thích quyền chung đã thể hiện trên từng hồ sơ, đoạn miễn trừ lặp trong chi tiết. Giữ quyền riêng tư/quyền sửa ở dòng từng hồ sơ, giữ empty state và nội dung nhật ký.
- Đưa Thêm hồ sơ/Làm mới vào thanh tác vụ gọn; chỉ hiện dòng trạng thái khi bận/có thông báo; thu gọn tên mục/nút kèm aria-label cụ thể. Desktop thu danh sách xuống cột gọn và nhường không gian cho chi tiết; mobile giữ xếp dọc.
- Không chạy test/lint. Build local thành công (Vite7,87s, PWA62 mục/1788,30KiB); chunk chính vẫn có cảnh báo >500KB. Không đổi API, schema, quyền chia sẻ, dữ liệu hoặc luồng bé. Người dùng review web/PWA thủ công.

## Bé nhà mình: thêm điểm nhấn trực quan · 17/12/2026
- Sau phản hồi giao diện còn đơn điệu, thẻ hồ sơ có icon nền màu, ngày sinh và trạng thái chia sẻ phân cấp rõ, mũi tên chọn và hover/selected state. Giới hạn mỗi card tối đa360px để danh sách rộng tự chia cột; với chi tiết, cột danh sách tối thiểu320px và chi tiết nhận phần còn lại. Thanh tác vụ bỏ khối nền/padding thừa; mobile vẫn một cột.
- Không chạy test/lint. Build local thành công (Vite9,33s, PWA62 mục/1790,10KiB); còn cảnh báo chunk chính >500KB. Không thêm văn bản nội dung hoặc thay nghiệp vụ/dữ liệu. Người dùng review desktop/mobile.

## Tài chính: nhiều sổ và quản lý danh mục · 17/12/2026
- Migration `000036` mở rộng `finance_books` thành nhiều sổ theo đúng cá nhân/hộ; thêm tên, version, lưu trữ mềm cho sổ và version/lưu trữ mềm cho danh mục. Sổ phụ tạo mới được bật ngay. Thêm API danh sách/tạo/đổi tên/lưu trữ/khôi phục sổ; danh sách vẫn kiểm tra membership hiện hành và chỉ trả metadata, không có giao dịch. API tài chính nhận `book_id` tùy chọn và server scope ID qua Book.
- Sổ chính (ID nhỏ nhất) không thể lưu trữ vì quỹ tiết kiệm, nợ và trả góp hiện resolve từ sổ này; sổ phụ lưu trữ mềm, giữ dữ liệu và khôi phục được. Danh mục cho phép đổi tên; xóa là ẩn mềm khỏi lựa chọn mới, giữ tham chiếu và tên lịch sử giao dịch. Loại danh mục hiện có bị khóa để không đổi ý nghĩa giao dịch đã ghi.
- UI có VSelect chọn sổ, dialog tạo/đổi tên/lưu trữ/khôi phục; màn danh mục có đổi tên, xác nhận ẩn và khôi phục danh mục đã ẩn. Lựa chọn sổ đi qua báo cáo, ghi giao dịch, export và recurring sync. Cập nhật `DATABASE_DESIGN.md`, `docs/API.md`.
- Không chạy test/lint/build theo yêu cầu hiện có. Đã áp dụng riêng migration `000036` lên DB local hiện hành; chỉ đổi schema, không seed/reset DB. Lần đầu MySQL từ chối drop unique index còn được FK dùng; migration đã được sửa để gỡ/tạo lại hai FK, lần chạy sau thành công. Chưa xác nhận runtime hay tương tác web/PWA. File chính: migration `2026_12_17_000036`, FinanceBookController, Book/FinanceController, finance routes, BookView/BookEditor/ledger.

## Đính chính tài chính: yêu cầu là quản lý ví · 17/12/2026
- Người dùng làm rõ “sổ thu chi” là ví bên trong sổ tài chính hiện tại, không phải nhiều sổ. Đã gỡ selector/tạo/sửa/lưu trữ nhiều sổ khỏi app/API. Giữ một finance_book mỗi cá nhân/hộ; migration `000037` đã khôi phục unique constraint an toàn, không xóa dòng nào. Cột metadata thừa từ `000036` được giữ nguyên nhưng app không sử dụng.
- Bổ sung sửa tên/loại ví và lưu trữ/khôi phục ví; lưu trữ giữ số dư lịch sử, giao dịch vẫn còn, dừng lịch định kỳ dùng ví đó. Số dư ban đầu không sửa. Report chỉ đưa danh sách ví đã lưu trữ cho chủ sổ.
- Giữ sửa/ẩn/khôi phục danh mục. Migration `000038` thêm version và deleted_at cho ví; hai migration `000037`, `000038` đã áp dụng local sau khi `000037` được sửa truy vấn guard tương thích MySQL ONLY_FULL_GROUP_BY. Không seed/reset DB.
- Không chạy test/lint/build theo yêu cầu người dùng; chưa xác nhận giao diện/runtime. Người dùng tự review màn Finance. Xem `backend/app/Http/Controllers/FinanceController.php`, `frontend/src/finance/{BookView,BookEditor,ledger}`, migrations `000037`–`000038` và `docs/API.md`.

## Tunnel mobile: cập nhật bundle Finance · 18/12/2026
- Điều tra link Cloudflare: tunnel phục vụ Apache/static `frontend/dist`, không phải Vite dev port 5173. Tunnel đang trả bundle cũ `index-CHj3a4KT.js`, chưa có “Quản lý ví”; source mới vì vậy chưa hiện trên điện thoại.
- Chạy `npm.cmd run build` để cập nhật local dist. Vite build thành công 9,36 giây, tạo `index-B39No8Co.js`; HTML hiện trên tunnel dùng đúng hash mới. Không chạy test/lint và không deploy production. Cảnh báo chunk chính 566,39KB > 500KB còn tồn tại.
- Do PWA dùng `registerType: prompt`, thiết bị đã cài có thể cần chấp nhận “Cập nhật” hoặc đóng/mở lại PWA/tải lại trang để nhận cache mới.

## Tiện ích: ghi chi phí vào Thu chi · 18/12/2026
- Thêm lựa chọn không bắt buộc trong form ghi nhật ký xe và ghi nhận thanh toán khoản định kỳ (bao gồm học phí): chọn ví và danh mục chi; số tiền/ngày lấy từ form hiện tại. Giao dịch Thu chi expense và nhật ký được lưu atomic trong cùng DB transaction, server kiểm tra sổ cá nhân/hộ đang bật, quyền ghi và thực thể thuộc đúng sổ. Metadata trả về cho lựa chọn ví/danh mục chỉ gồm id/tên và private,no-store.
- Không thêm tiền vào nhật ký Bé nhà mình vì hồ sơ/nhật ký bé chưa có trường chi phí; không suy diễn số tiền. Không thêm migration.
- Build frontend thành công (Vite 7, PWA 67 mục; chunk chính 566,39 KB vẫn cảnh báo). Không chạy test/lint theo yêu cầu người dùng tự review; chưa xác nhận runtime/thiết bị hoặc backend syntax. Không deploy. File: ToolController, FinanceController/routes, ToolsView, docs/API.md.

## Mở rộng ghi khoản chi từ tiện ích · 18/12/2026
- Mở rộng tùy chọn ghi Thu chi từ nhật ký xe/thanh toán khoản định kỳ sang nhập hóa đơn mua hàng đã duyệt (một giao dịch cho tổng các dòng được chọn) và ghi đóng nhiều kỳ trả góp (một giao dịch cho tổng kỳ được chọn). Cần bật tùy chọn, chọn ví/danh mục; mặc định không ghi thêm giao dịch. Máy chủ cộng tiền từ các dòng/kỳ đã xác thực, lưu atomic cùng thao tác nguồn, kiểm quyền theo đúng sổ và UUID chống trùng.
- Giữ các luồng đã có quy tắc độc lập: góp/rút quỹ tiết kiệm, chia chi đại gia đình; sổ nợ và nhật ký Bé hiện không có luồng chi được phép/liên quan phù hợp. Không gắn số tiền mục tiêu, khoản vay dự kiến, danh sách giá hoặc dữ liệu của Bé thành khoản chi.
- Link xe hiện chỉ nằm trong dialog **Ghi nhật ký xe**, không hiện ở trang danh sách/hồ sơ xe trước khi có khoản chi. Đã kiểm tra Cloudflare HTML tải `index-D3JWpLfl.js` và chunk `ToolsView-CupH76U2.js` có cả tùy chọn lẫn endpoint; mở hồ sơ xe rồi bấm **Ghi nhật ký xe** để thấy.
- Build frontend thành công (Vite 7, PWA 67 mục). Không chạy test/lint hoặc kiểm tra PHP theo yêu cầu người dùng tự review; chưa thử ghi trên thiết bị. Không triển khai production. File thêm: InstallmentBatchController, PriceController, InstallmentsView, ReceiptImport; xem docs/API.md.

## Bundle tiện ích mới trên tunnel · 18/12/2026
- Sau khi mở rộng lựa chọn cho nhập hóa đơn và trả góp, build mới thành công. Đã xác nhận HTML tunnel và `frontend/dist/index.html` đều trỏ `/assets/index-RQf0Klwq.js`; remote tải đúng các chunk `ToolsView-WGn1UU7_.js`, `KitchenView-BWFcffy9.js`, `InstallmentsView-B6S0ue57.js` chứa các checkbox tương ứng.
- Build precache 67 mục (1862,66 KiB); cảnh báo chunk chính 566,39 KB còn. Không chạy test/lint/PHP syntax; chưa ghi thử dữ liệu hoặc kiểm tra tương tác thiết bị. Không deploy production.

## Tiện ích xe: làm rõ tùy chọn ghi Thu chi · 18/12/2026
- Đưa checkbox ghi khoản chi từ cuối form nhật ký xe lên ngay dưới ô Chi phí để dễ thấy trên mobile; ví và danh mục vẫn chỉ mở sau khi người dùng bật. Tùy chọn không hiện ở danh sách xe mà trong form ghi nhật ký.
- Build frontend/PWA thành công. Đã đối chiếu tunnel với `frontend/dist`: cả hai dùng `/assets/index--ltCxWsE.js`, chunk `ToolsView-D9G6JH70.js` có checkbox mới. Không chạy test/lint/backend syntax hoặc ghi dữ liệu thật; chưa xác nhận trực tiếp thao tác trên thiết bị. PWA cài sẵn cần cập nhật/reload.

## Sửa checkbox không render trong ghi chi tiện ích · 18/12/2026
- Tái hiện trên form xe: khối nền có nhưng nội dung checkbox trống. `VCheckbox` chưa import ở ToolsView nên Vuetify không render component. Bổ sung import ở nhật ký xe, hóa đơn bếp và trả góp.
- Chrome cũ tại 127.0.0.1:5173 chạy Vite từ `D:\project\dashDHSXKD\frontend`, không phải repo này. Khởi chạy frontend Nhà Mình Nè tại 127.0.0.1:5174 để review, không dừng tiến trình cũ. Đã xác nhận checkbox có trong form thật tại 5174 và trong bundle Cloudflare mới (`index-By0re8yQ.js`, `ToolsView-BfwTO-qd.js`).
- Build frontend/PWA thành công (69 mục); chunk chính 566,47 KB vẫn cảnh báo. Không chạy test/lint/PHP syntax hoặc gửi giao dịch thật. Không deploy production.

## Bổ sung giao dịch Thu chi cho bản ghi tiện ích đã lưu · 18/12/2026
- Thêm liên kết tùy chọn có khóa ngoại ghép `finance_book_id` + `finance_transaction_id` cho `tool_logs`, `purchase_batches`, `installment_payments`. Migration `000039` chỉ thêm cột nullable; bản ghi cũ không bị suy đoán hoặc tự liên kết.
- Nhật ký xe/khoản định kỳ, kỳ trả góp và hóa đơn mua thực phẩm đã có hành động bổ sung Thu chi ở màn xem/sửa tương ứng. Bản ghi đã liên kết chỉ hiện trạng thái; endpoint kiểm scope/sổ/quyền, ghi giao dịch và liên kết trong cùng transaction. Bản ghi trả góp chưa xác định ngày thực đóng không cho tự gán ngày.
- `npm.cmd run build` thành công; PWA precache 69 mục, chunk chính 566,47 KB vẫn có cảnh báo. Không chạy test/lint/PHP syntax theo yêu cầu người dùng tự kiểm thử. Migration `000039` đã áp dụng vào `nhaminh_local` sau khi bổ sung unique key ghép `(transactions.book_id,id)` để MySQL chấp nhận FK ghép; không reset/seed dữ liệu. Chưa triển khai production.

## Xem ảnh nhật ký Bé: fit và kéo ảnh · 18/12/2026
- Dialog ảnh đặt chiều rộng theo viewport, giới hạn chiều cao theo màn hình; ảnh dùng kích thước tự nhiên + `object-fit: contain` để xem trọn ảnh ngang/dọc khi mở.
- Pan được giới hạn theo vùng ảnh đang zoom và kích thước stage; zoom qua nút/cuộn/bấm đúp, kéo để xem chi tiết sau khi phóng to. Bỏ click đơn để tránh thao tác chạm/drag vô tình đổi zoom.
- `npm.cmd run build` thành công, PWA precache 69 mục; cảnh báo chunk chính 566,47 KB vẫn còn. Không chạy test/lint theo yêu cầu người dùng tự review; chưa kiểm tra thiết bị thật.

## Phân trang danh sách nhiều bản ghi · 18/12/2026
- Registry xe/đồ đạc/khoản định kỳ trước đây gọi tuần tự mọi trang rồi giữ toàn bộ hồ sơ trong frontend. Chuyển sang chỉ tải 30 hồ sơ/trang, có nút trước/sau và tổng số.
- Chi tiết xe/khoản định kỳ trước đây trả toàn bộ tool_logs. Chuyển sang endpoint phân trang 20 nhật ký/trang, lọc loại nhật ký phía server, sắp mới nhất trước; tổng chi phí dịch vụ và tiêu hao vẫn tính trên toàn bộ dữ liệu ở server.
- Nhật ký bé (24/trang), giá thực phẩm (30/trang), lịch sử kỳ trả góp (24/trang) và các list khoản mục/tài chính khác đã có phân trang server. Build frontend/PWA thành công (69 precache); không chạy test/lint/PHP syntax theo yêu cầu người dùng tự review.

## Thu chi gọn và ghi một kỳ trả góp · 18/12/2026
- Danh sách giao dịch Thu chi chuyển sang hàng gọn: nhóm loại/số tiền, ngày/ví/ghi chú và nút sửa/xóa chiếm ít chiều cao hơn; giữ nguyên phân trang hiện có.
- Bổ sung checkbox tùy chọn ghi chi vào Thu chi ngay trong dialog xác nhận trả góp một kỳ. Khi bật, chọn ví/danh mục; giao dịch expense dùng cùng số tiền/ngày thực đóng và được tạo cùng transaction với lịch sử kỳ, lưu liên kết `finance_transaction_id` để chống lặp. Mặc định vẫn chỉ ghi lịch sử trả góp.
- Build frontend/PWA thành công (69 mục precache; cảnh báo chunk chính 566,47 KB còn). Không chạy test/lint/PHP syntax theo yêu cầu người dùng tự kiểm thử; migration liên kết `000039` đã áp dụng local từ lượt trước.

## Giao diện danh sách quản lý trả góp · 18/12/2026
- Thu gọn thẻ hợp đồng: giảm padding, khoảng cách, kích thước biểu tượng và khoảng trắng quanh tổng tiền/kỳ hạn để xem được nhiều nội dung hơn.
- Phân biệt trạng thái bằng màu nhãn và viền: đang trả màu hổ phách, chưa đến kỳ màu xanh lam, đã trả đủ màu xanh ngọc; khoản quá hạn có viền đỏ. Giữ chữ trạng thái để không phụ thuộc riêng vào màu.
- Chỉ thay đổi giao diện; không đổi nghiệp vụ hoặc dữ liệu. Không chạy test/lint/build theo yêu cầu người dùng tự review.

## Trình xem media nhật ký Bé · 18/12/2026
- Thay viewer tự viết bằng Bigger Picture 1.4.8 (MIT, tự host qua npm): cùng một lightbox cho ảnh và video, chuyển giữa các tệp của nhật ký, thumbnail strip, tải tệp, zoom chuột/chạm. Ảnh lớn hơn viewport tự mở ở độ phân giải gốc để kéo ngay; chạm ảnh để thu về vừa khung.
- Video mở trong lightbox với native controls; URL tiếp tục đi qua endpoint private hiện có, có kiểm quyền và no-store. Không thêm CDN hoặc dịch vụ ngoài.
- Không chạy test/lint/build theo yêu cầu người dùng tự review. Chưa xác nhận thao tác trên thiết bị thật.

## Tối giản thẻ và danh sách trả góp · 18/12/2026
- Mỗi khoản ưu tiên tên/trạng thái, tiến độ kỳ, số còn lại và kỳ trong tháng; đã đóng/tổng tiền gom thành dòng nhỏ. Bỏ nội dung trùng, chỉ hiện cảnh báo quá hạn khi có.
- Nhà cung cấp, gốc và ghi chú xem trong dialog Lịch các kỳ. Nút lịch/sửa/xóa và nhóm Thêm giữ ở cuối thẻ gọn; bỏ khoảng trắng kéo giãn giữa các phần. Bổ sung CSS riêng cho list desktop và mobile, màu trạng thái có độ ưu tiên cao hơn CSS RecordView chung.
- Build frontend/PWA thành công (69 precache); còn cảnh báo chunk chính >500KB. Không chạy test/lint; chưa nghiệm thu thiết bị. Không đổi nghiệp vụ/API/DB.

### Căn nút chọn nhiều và bỏ viền đỏ trả góp · 18/12/2026
- Gom xác nhận/bỏ chọn thành nhóm bên phải, thông tin chọn bên trái; mobile xuống dòng gọn. Thẻ/list dùng viền trung tính kể cả quá hạn, giữ cảnh báo chữ và nhãn màu.
- Build frontend/PWA thành công; không chạy test/lint, chưa thử thiết bị.

## Tối ưu khung PWA cho iPhone · 18/12/2026
- Bật viewport-fit=cover và metadata standalone iOS; chừa vùng tai thỏ/thanh Home ở header, điều hướng và vùng nội dung, cả chiều ngang.
- Theo dõi VisualViewport/focus để dialog co theo vùng nhìn còn lại khi bàn phím mở; tạm ẩn thanh điều hướng dưới lúc nhập, ô nhập giữ 16px để tránh iOS tự zoom. Không khóa pinch zoom của trình duyệt.
- Điều hướng sang màn/module mới cuộn về đầu; Back/Forward dùng savedPosition của Vue Router. Việc khôi phục chính xác sau khi nội dung API tải chậm còn cần UAT, không lưu nội dung riêng hay cache API.
- Cập nhật PWA hỏi xác nhận bằng VDialog, banner nhỏ hơn và tránh thanh Home. Chỉ reload khi người dùng xác nhận.
- Build frontend/PWA thành công, 69 mục precache; cảnh báo chunk chính >500KB còn. Không chạy test/lint theo yêu cầu, chưa xác nhận iPhone/Android thật. Cần tự kiểm: mở từ Home Screen, xoay ngang, nhập form dài/dialog + bàn phím, Back/Forward, cập nhật khi đang có nội dung chưa lưu.

### Trang chủ mobile/PWA ưu tiên lời nhắc · 18/12/2026
- Đưa nhóm Cần nhớ/30 ngày tới lên trước nội dung lịch và tiện ích. Thu gọn thẻ ngày hôm nay thành dải ngày + nút mở lịch, bỏ hình trang trí và ẩn tờ lịch lớn riêng trên mobile.
- Truy cập nhanh mobile chỉ hiện bốn lối tắt đầu theo phạm vi và nút Tất cả tiện ích; desktop giữ đầy đủ. Giảm padding, chữ phụ và khoảng cách trong lời nhắc/lịch sắp tới, giữ nút hoàn thành/hoãn.
- Build frontend/PWA thành công 69 precache; không chạy test/lint, chưa thử thiết bị thật. Không đổi nghiệp vụ nhắc hoặc dữ liệu.

### Nhập lịch sử tiêm chủng từ ảnh theo yêu cầu · 18/12/2026
- Đã nhập các dòng đọc rõ vào hồ sơ local được chỉ định, dùng ChildController và transaction, kiểm trùng trước ghi; không đổi cấu trúc hay mã nguồn.
- Đối chiếu sau lưu: 24 bản ghi tiêm chủng; nhật ký khác và metadata tệp giữ nguyên trong lần nhập. Những dòng sửa đè/không rõ và ngày hẹn tương lai chưa nhập.
- Script chứa dữ liệu riêng chỉ nằm trong .local đã ignore; không đưa tên, ngày tiêm hoặc ảnh vào Git. Không chạy test/lint, không triển khai production.

### Nhật ký Bé gọn và lọc nhóm · 18/12/2026
- ChildrenView dùng dòng thu/mở chi tiết, nạp media khi mở, lọc nhóm kết hợp năm/tháng/thứ tự. API kiểm kind sau quyền hồ sơ và phân trang 12 mục; có điều hướng trên/dưới, cuộn về bộ lọc khi chuyển trang.
- Đã build frontend/PWA local; còn cảnh báo chunk chính >500KB. Không chạy test/lint theo yêu cầu; chưa UAT web/mobile/thiết bị. Không đổi DB/dữ liệu hoặc triển khai production. File: ChildrenView.vue, ChildController.php, docs/CHILDREN.md.

### Danh sách hồ sơ tiện ích gọn hơn · 18/12/2026
- Xe cộ/đồ đạc/khoản phí: gom sửa/xóa cùng hàng thông tin, bỏ hàng tác vụ và đường ngăn thừa. Danh sách có khoảng cách và viền riêng từng mục; vùng hẹp dùng icon sửa/xóa 44px kèm aria-label/title, bỏ mũi tên phụ để chừa chỗ tên hồ sơ.
- File: frontend/src/tools/ToolsView.vue, frontend/src/shared/RecordView.vue. Build frontend/PWA local thành công; còn cảnh báo chunk chính >500KB. Không chạy test/lint theo yêu cầu, chưa UAT thiết bị. Không thay nghiệp vụ/API/dữ liệu.

### Chi tiết xe gọn trên web/mobile · 18/12/2026
- Thu gọn tổng quan biển số/km và tổng phí thành hai cột mobile, bỏ dòng km lặp. Bộ lọc nằm cùng hàng lịch sử; chỉ hiện tiêu hao khi đã tính được. Khoản lịch sử có sửa/xóa icon cùng hàng tiêu đề, ngày/km và ghi chú bên dưới; bỏ hàng nút riêng.
- File: frontend/src/tools/ToolsView.vue. Build frontend/PWA local thành công, còn cảnh báo chunk chính >500KB. Không chạy test/lint theo yêu cầu, chưa UAT thiết bị. Không đổi API/dữ liệu/quyền.

### Đặt tác vụ nhật ký ở đầu chi tiết · 18/12/2026
- Đưa Ghi nhật ký xe/Ghi nhận thanh toán lên trước lịch sử. Sửa CSS grid cũ trong ToolRecordDetail làm ngày/km chen ngang hàng tiêu đề; nhóm sửa/xóa nằm sát phải, ngày/km ở dòng dưới cho cả web/mobile.
- File: ToolsView.vue, ToolRecordDetail.vue. Build frontend/PWA local thành công; không chạy test/lint hoặc UAT thiết bị, còn cảnh báo chunk >500KB. Không đổi dữ liệu/API.

### Đồng bộ danh sách/lịch sử gọn · 18/12/2026
- Thêm HistoryControls dùng chung, tìm kiếm phía server và 12 mục/trang cho lịch sử xe/khoản phí, quỹ, sổ nợ, trả góp và Bé; giữ bộ lọc hiện có. Nhật ký Bé có icon sửa/xóa sát phải ngoài phần thu/mở, quỹ/nợ có nút ghi mới phía trên. Tổng tiền/tiến độ vẫn toàn bộ dữ liệu; history_count trả góp không bị bộ lọc làm thay đổi.
- Lịch kỳ trả góp có tìm kỳ/ngày/ghi chú, lọc đã/chưa đóng và phân trang hiển thị. Chuyến đi thu checklist, tìm việc/phân trang và sửa/xóa cùng hàng tiêu đề. Nhóm chia tiền dùng PagedHistory cho khoản chi/thanh toán; API M5 vẫn trả đầy đủ, phân trang chỉ ở UI.
- File chính: năm controller Child/Debt/Installment/Savings/Tool, các view tương ứng, GroupView, TripView, HistoryControls.vue, PagedHistory.vue, TripTasks.vue. Chi tiết API và giới hạn: docs/HISTORY_LISTS.md.
- vue-tsc --noEmit và syntax PHP năm controller đạt; build frontend/PWA thành công, còn cảnh báo chunk chính >500KB. Lần gọi vue-tsc đầu ở root sai thư mục nên chỉ hiện trợ giúp; đã chạy lại đúng frontend thành công. Không chạy test/lint, chưa UAT desktop/mobile. Không thay DB/dữ liệu, không commit/deploy.

### Kiểm tra Push và favicon web · 18/12/2026
- push:status local: configured/enabled/automationEnabled/schedulerActive đều true, giờ gửi 08:00 Việt Nam. Kiểm tra chỉ đọc: 0 subscription, không delivery trong 24 giờ và không job pending đến hạn. TLS CA đọc được/OpenSSL có. Đây chưa phải bằng chứng điện thoại nhận thông báo; cần mở đúng origin PWA, đăng nhập và Bật thông báo rồi người dùng tự Gửi thử. Không chạy worker/gửi thử hay tạo sự kiện thay người dùng.
- index.html thêm rel=icon PNG dùng logo icon-192 hiện có; giữ apple-touch-icon. HTTP local5173 trả favicon khai báo đúng và PNG200. DeviceSettings báo rõ chưa đăng ký thiết bị khi thiếu subscription của auth.
- Build frontend/PWA thành công 73 precache; cảnh báo chunk chính >500KB còn. Không chạy test/lint hoặc nghiệm thu điện thoại. File: frontend/index.html, frontend/src/reminders/DeviceSettings.vue; script chẩn đoán chỉ đọc trong .local ignored. Không thay khóa/env/cấu hình scheduler/dữ liệu.

### Bỏ nội dung ngày trùng ở Trang chủ · 18/12/2026
- Desktop chỉ giữ tờ lịch bên phải, ẩn banner ngày bên trái; Cần nhớ/30 ngày tới lên đầu cột chính. Mobile giữ dải ngày gọn, tờ lịch lớn vẫn ẩn như trước; gỡ import/hình Landscape không còn dùng.
- File: CalendarShell.vue, shell.css. Build frontend/PWA local thành công; còn cảnh báo chunk >500KB, không chạy test/lint hoặc UAT thiết bị. Không đổi dữ liệu/lịch/nhắc.

### Trang chủ thêm lịch tháng âm dương · 18/12/2026
- Vùng dưới Cần nhớ/30 ngày tới trên desktop có lịch tháng riêng, dùng lại MiniCalendar/monthDays; mỗi ô hiện ngày dương và ngày âm nhỏ, ghi tháng nhuận N, đánh dấu hôm nay/ngày lễ, chuyển tháng và về Hôm nay. Bấm ngày mở lịch hiện có. Cột phải vẫn tờ lịch ngày và Truy cập nhanh.
- Mobile/PWA giữ lời nhắc ưu tiên; lịch tháng trong khối thu/mở, mặc định thu gọn, không lặp tờ lịch ngày lớn. Không thêm request API hay đổi thuật toán lịch.
- File: CalendarShell.vue, MiniCalendar.vue, shell.css. Build frontend/PWA thành công 73 precache; không chạy test/lint hoặc UAT thiết bị, còn cảnh báo chunk chính >500KB. Không deploy.

### Thời tiết miễn phí trên Trang chủ · 18/12/2026
- Đã tra nguồn chính thức, chọn Open-Meteo Free API cho sử dụng gia đình phi thương mại, không API key. WeatherCard lazy-load ở cột phải dưới tờ lịch; mobile gọn sau lời nhắc/dải ngày, trước tiện ích. Hiện nhiệt độ/cảm giác/độ ẩm/gió và dự báo ba ngày, mã WMO dịch tiếng Việt, nguồn/license rõ.
- Người dùng chọn tỉnh/thành Việt Nam, nhớ riêng lựa chọn theo tài khoản/thiết bị, không tự lấy GPS hay thông tin hồ sơ. Gọi host cố định qua fetch credentials omit/no-referrer/no-store; cache dự báo chỉ RAM15phút, không cache API trong PWA, có timeout/hủy/lỗi/429 và thời điểm dữ liệu. Không đổi DB/backend/env/dịch vụ trả phí.
- File: frontend/src/weather/api.ts, WeatherCard.vue, CalendarShell.vue và docs/WEATHER.md. vue-tsc --noEmit/build PWA thành công75precache; API thật trả current/ba ngày và CORS*. Không test/lint hoặc UAT thiết bị; không deploy. Còn cảnh báo chunk chính>500KB và phụ thuộc mạng/giới hạn dịch vụ ngoài.

### Thời tiết tự định vị, mặc định Pleiku · 18/12/2026
- Theo yêu cầu mới, Trang chủ tải Pleiku/Gia Lai mặc định rồi tự xin quyền getCurrentPosition; có quyền thì đổi dự báo gần vị trí hiện tại. Từ chối/không hỗ trợ/lỗi định vị giữ Pleiku và vẫn chọn tỉnh/thành được. Định vị một lần, không watch nền; làm tròn tọa độ hai chữ số, không lưu DB/localStorage/log. Chọn thủ công áp dụng lần mở hiện tại.
- Đổi Permissions-Policy geolocation=(self) ở Laravel middleware/public/.htaccess để cho phép chính origin xin quyền; vẫn cần HTTPS/localhost và đồng ý của trình duyệt. Cache RAM thời tiết đổi khóa sang tọa độ để tránh dùng nhầm dự báo khi di chuyển.
- File: WeatherCard.vue, weather/api.ts, SecurityHeaders.php, backend/public/.htaccess, docs/WEATHER.md. vue-tsc và syntax PHP đã qua sau sửa kiểu selectedId; build PWA local thành công. Không chạy test/lint hoặc xin vị trí thật trên thiết bị, chưa UAT cấp/từ chối quyền. Không deploy, không thay DB/env.

### Ba tính năng Trang chủ · 18/12/2026
- Giờ nhắc theo sự kiện và tùy chọn nhắc lại0/1/3/7ngày (đến7ngày sau occurrence, dừng trước kỳ nhắc kế tiếp hoặc khi hoàn thành). Migration000040 additive đã chạy local, sự kiện cũ08:00/không lặp. Inbox/Batch kiểm giờ Việt Nam, hiện trạng quyền/done/hoãn trước gửi, giữ unique chống trùng và retry. Editor VSelect, hộp xác nhận reset chuỗi, giao diện thông báo ghi giờ mới.
- Ngày này năm trước: endpoint children/memories lấy tối đa6nhật ký cùng ngày/tháng của năm trước, qua đúng scope/share/link hiện tại; cover/video endpoint private. Home card/dialog mở sang đúng hồ sơ và bộ lọc nhật ký, không lưu nội dung vào URL/cache.
- HomeShortcuts chọn4–6lối tắt, đổi thứ tự, Hủy/Lưu/Mặc định; lưu chỉ key chức năng theo user/scope-type trên thiết bị, không đồng bộ thiết bị, không mở thêm quyền. Mobile dùng cùng lựa chọn.
- Các file: migration000040, CalendarController/InboxController/ChildController, Inbox/Batch, routes/children, calendar Editor/events/CalendarShell, DeviceSettings/NoticePanel/inbox.ts, ChildrenView/MemoriesCard, HomeShortcuts. Tài liệu: docs/HOME_FEATURES.md, CHILDREN.md, DATABASE_DESIGN.md.
- TypeScript/syntax PHP đạt; route:list xác nhận endpoint mới; build frontend/PWA thành công. Không chạy test/lint theo yêu cầu, chưa kiểm chéo tenant/thiết bị hay gửi Push thực tế. Không tự gửi thử/chạy worker, không seed/reset/commit/deploy; giữ thay đổi workspace khác.
