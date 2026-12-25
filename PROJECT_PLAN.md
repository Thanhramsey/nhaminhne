# NHÀ MÌNH NÈ! — KẾ HOẠCH PHÁT TRIỂN

> 22/12/2026: Người dùng mở rộng Góc chia sẻ thêm ảnh/video theo quyền bài đăng, không sao chép Bé nhà mình. Đếm ngược tự tổng hợp mốc từ lịch/gia phả/hồ sơ bé được chia sẻ và ngày lễ, không tạo bản sao hay Push. Xem docs/FAMILY_POSTS.md và docs/COUNTDOWNS.md.

> Cập nhật phạm vi 20/12/2026 theo yêu cầu người dùng. Bếp tạm ẩn UI, bổ sung gợi ý thực đơn/công thức. Góc chia sẻ cho bài cá nhân và phản hồi là ngoại lệ có chủ đích cho quy ước chưa có bảng tin trong kế hoạch gốc. Mỗi bài thuộc một đại gia đình người đăng chọn. Không liên kết tự động với nhật ký bé. Three.js chỉ đánh giá, chưa tích hợp. Xem docs/FAMILY_POSTS.md và docs/THREEJS_REVIEW.md.

> Tài liệu đặc tả và hướng dẫn thực thi dành cho AI coding agent (Codex, Claude Code hoặc tương đương).
> Phiên bản kế hoạch: 1.1 | 14/12/2026 | Tên miền dự kiến: `nhaminhne.top` (chưa xác nhận đăng ký).

## 1. Mục tiêu và nguyên tắc sản phẩm

Xây dựng bộ công cụ tiện ích cho gia đình Việt Nam, sử dụng trên trình duyệt máy tính và cài đặt như ứng dụng trên Android/iOS thông qua PWA. Phục vụ khoảng 5–15 người ban đầu, có thể mở rộng nhiều hộ và nhiều đại gia đình.

- Không làm lại những gì Zalo/Facebook đã làm tốt: không chat, bảng tin, mạng xã hội, album ảnh hoặc video.
- Tập trung vào những việc cần ghi nhớ, tính toán, theo dõi và phối hợp giữa các thành viên.
- Không bắt buộc ghi thu chi. Tài chính riêng không hiển thị cho họ hàng.
- Ưu tiên thao tác nhanh, tiếng Việt, dễ sử dụng cho người lớn tuổi.
- Không phụ thuộc API trả phí trong MVP; không cần VPS hay phí phát hành app store.
- Dữ liệu thuộc về người sử dụng, có khả năng xuất và sao lưu; không thu thập thông tin đăng nhập ngân hàng.

## 2. Chỉ dẫn bắt buộc cho AI thực hiện

1. Đọc toàn bộ tài liệu này, kiểm tra repository, phiên bản PHP/Node/Composer/MySQL và cấu hình Laragon trước khi sửa code. Không tự ý ghi đè mã nguồn hoặc cơ sở dữ liệu hiện có.
2. Tạo `IMPLEMENTATION_STATUS.md` để ghi quyết định kiến trúc, công việc đã làm, test đã chạy, lỗi và việc còn lại. Cập nhật sau mỗi milestone.
3. Thực hiện theo thứ tự milestone; mỗi milestone phải chạy được và có test trước khi sang milestone tiếp theo. Nếu yêu cầu chưa rõ và liên quan đến mất dữ liệu, bảo mật hoặc lựa chọn không thể đảo ngược, dừng và hỏi người dùng; các quyết định UI nhỏ có thể dùng mặc định rồi ghi lại.
4. Không hardcode mật khẩu, token, khóa VAPID hoặc thông tin thật. Tạo `.env.example`, dữ liệu seed giả lập, `.gitignore`. Không commit `.env`, file backup, dữ liệu cá nhân, `node_modules`.
5. Ưu tiên code đơn giản, dễ bảo trì; không thêm microservice, Redis, Docker, WebSocket, AI API hoặc dịch vụ trả phí khi chưa được yêu cầu.
6. Mọi endpoint truy cập dữ liệu phải kiểm tra quyền ở backend. Không xem ẩn nút trên frontend là biện pháp bảo mật.
7. Không tự mua tên miền/hosting, gửi thông báo thật hoặc triển khai production khi chưa được chủ dự án đồng ý.
8. Không tuyên bố tính năng hoàn thành nếu chưa chạy kiểm thử; ghi rõ những kiểm thử không thể thực hiện, đặc biệt iOS và hosting thật.

## 3. Kiến trúc và môi trường

| Thành phần | Lựa chọn |
|---|---|
| Frontend | Vue 3, TypeScript, Vuetify 3, Vite, Pinia, Vue Router |
| Backend | Laravel REST API, PHP 8.3 mục tiêu; chọn phiên bản Laravel còn được hỗ trợ và tương thích hosting khi cài |
| Database | MySQL, utf8mb4, InnoDB |
| Auth | Laravel Sanctum SPA cookie/session, CSRF, cùng origin khi production |
| PWA | vite-plugin-pwa, manifest, service worker, Web Push VAPID |
| Lịch | FullCalendar bản cơ bản hoặc component phù hợp, thư viện âm lịch Việt Nam đã kiểm chứng |
| Biểu đồ | ECharts |
| Lập lịch | Laravel Scheduler + Cron; database queue nếu cần, worker chạy theo đợt có giới hạn |
| Local | Windows, Laragon, Apache, MySQL, Node.js LTS tương thích, Composer, VS Code/Codex |
| Production | Shared hosting PHP, HTTPS, khoảng 3 GB SSD, không cần Node.js chạy liên tục |

Cấu trúc đề xuất:

```text
C:/laragon/www/nhaminhne/
  backend/          # Laravel
  frontend/         # Vue/Vuetify
  docs/             # API, kiến trúc, hướng dẫn triển khai
  tests/            # E2E nếu cần
  PROJECT_PLAN.md
  IMPLEMENTATION_STATUS.md
  README.md
```

Local: Apache virtual host trỏ vào `backend/public`; frontend chạy Vite, proxy API/auth tới backend để kiểm thử luồng cùng origin. Nếu dùng host khác nhau phải cấu hình Sanctum, CORS và cookie phù hợp, không mở CORS tùy tiện.

Production: build frontend trên máy local/CI (`npm ci`, `npm run build`), triển khai static SPA và Laravel trên cùng HTTPS origin. Document root chỉ chứa file public của Laravel và bản build frontend; source backend, `.env`, `vendor`, storage riêng tư nằm ngoài vùng web công khai. Route `/api/*`, auth, manifest, service worker và assets phải được xử lý đúng, SPA fallback không nuốt lỗi API. Tài liệu triển khai phải mô tả cách cấu hình Apache/LiteSpeed và rollback.

## Yêu cầu tương thích môi trường Hosting

### 1. Môi trường triển khai

Dự án phải hỗ trợ 3 môi trường:

- **Development:** Laragon trên Windows.
- **Testing:** InfinityFree Hosting miễn phí.
- **Production:** AZDIGI Shared Hosting, tên miền `nhaminhne.top`.

### 2. Yêu cầu kỹ thuật bắt buộc

- Frontend Vue 3 + Vuetify 3 phải build thành static files bằng Vite trước khi triển khai.
- Backend Laravel phải tương thích với phiên bản PHP và MySQL/MariaDB của hosting.
- Kiểm tra phiên bản PHP trên InfinityFree trước khi lựa chọn phiên bản Laravel.
- Không yêu cầu Node.js chạy trên hosting.
- Không phụ thuộc Redis, Docker, WebSocket hoặc tiến trình chạy nền liên tục.
- Composer dependencies phải có thể cài đặt tại local và upload thư mục `vendor` lên hosting.
- Hỗ trợ triển khai bằng FTP và File Manager, không bắt buộc SSH.
- Frontend và Backend sử dụng chung tên miền để hạn chế lỗi CORS.
- Cấu hình `.htaccess` phù hợp với Vue Router và Laravel API.
- Bảo vệ `.env`, source code, log và các thư mục chứa dữ liệu riêng tư khỏi truy cập công khai.
- Không hardcode URL, thông tin database hoặc đường dẫn tuyệt đối.

### 3. Tương thích InfinityFree

- Các chức năng nghiệp vụ chính phải hoạt động mà không phụ thuộc Cron Job.
- Hỗ trợ hiển thị lịch nhắc việc khi người dùng mở ứng dụng nếu không có Cron Job.
- Cho phép bật/tắt Web Push Notification và các tác vụ tự động thông qua biến môi trường.
- Không sử dụng Queue Worker chạy liên tục.
- Kiểm thử API, Service Worker, đăng nhập và PWA trên InfinityFree để đảm bảo tương thích với cơ chế bảo vệ trình duyệt của hosting.
- Kiểm soát kích thước file upload và dung lượng lưu trữ.
- Chỉ sử dụng dữ liệu giả lập trong giai đoạn thử nghiệm.

### 4. Triển khai Production

Khi chuyển sang AZDIGI, hệ thống phải hỗ trợ:

- Kích hoạt Laravel Scheduler thông qua Cron Job.
- Gửi Web Push Notification theo lịch.
- Xử lý tác vụ định kỳ bằng Database Queue và Cron nếu cần.
- Sao lưu database tự động.
- Sử dụng HTTPS và tên miền chính thức.
- Giới hạn dung lượng phù hợp với gói hosting 3 GB.

### 5. Khả năng chuyển đổi hosting

- Sử dụng biến môi trường `.env` để cấu hình từng môi trường.
- Quản lý cấu trúc database bằng Laravel Migration.
- Hỗ trợ xuất và nhập dữ liệu MySQL.
- Không phụ thuộc vào dịch vụ độc quyền của nhà cung cấp hosting.
- Khi chuyển hosting không phải thay đổi mã nguồn nghiệp vụ.
- Tạo tài liệu `DEPLOYMENT.md` hướng dẫn triển khai chi tiết trên InfinityFree và AZDIGI.

### 6. Nguyên tắc phát triển

Ưu tiên kiến trúc đơn giản, tiết kiệm tài nguyên, dễ bảo trì và phù hợp Shared Hosting. Không triển khai các công nghệ đòi hỏi VPS hoặc dịch vụ trả phí nếu chưa thực sự cần thiết.

InfinityFree chỉ là môi trường thử nghiệm. Không được hy sinh tính bảo mật, quyền riêng tư hoặc chất lượng kiến trúc của hệ thống để cố gắng tương thích với các giới hạn của hosting miễn phí.

## 4. Mô hình không gian và quyền riêng tư

Ba cấp dữ liệu:

| Không gian | Ai được truy cập | Ví dụ |
|---|---|---|
| Cá nhân | Chủ sở hữu | Ví riêng, khoản vay cá nhân, ghi chú riêng |
| Hộ gia đình | Thành viên được cấp quyền trong hộ | Chi tiêu chung vợ chồng, đồ đạc, thực đơn, lịch riêng |
| Đại gia đình | Thành viên được cấp quyền trong nhóm | Giỗ chạp, gia phả, sự kiện, chuyến đi, chia tiền chung |

Một tài khoản có thể thuộc nhiều hộ/nhóm theo lời mời. Không tự động cấp quyền đọc hộ khác vì cùng một đại gia đình. Chuyển không gian phải hiển thị rõ tên và phạm vi đang thao tác.

Vai trò theo từng không gian: owner (quản lý thành viên/quyền), member (thao tác được cấp), viewer (chỉ đọc). Quản trị kỹ thuật hệ thống không có màn hình xem thu chi mọi hộ. Quyền owner của đại gia đình không kế thừa quyền owner các hộ. Dữ liệu cá nhân không tự chia sẻ với owner hộ.

### Bảo mật bắt buộc

- Tách tenant bằng `household_id` hoặc `family_group_id`, tùy loại dữ liệu; bản ghi cá nhân có `owner_user_id`. Ràng buộc nhất quán phạm vi; không dùng một `tenant_id` mơ hồ cho mọi loại.
- Laravel Policies/Gates, truy vấn scoped theo membership; không nhận tenant ID từ client rồi tin tưởng trực tiếp. Kiểm tra cả quyền đọc, ghi, tìm kiếm, thống kê, xuất dữ liệu, tải file và thông báo.
- Invite token ngẫu nhiên, lưu hash, hạn sử dụng, thu hồi, dùng một lần theo mặc định. Không đăng ký công khai ở bản gia đình thử nghiệm.
- Hash mật khẩu bằng cơ chế Laravel; CSRF, validation, rate limit đăng nhập, session cookie Secure/HttpOnly trong production, chống XSS/SQL injection; HTTPS bắt buộc.
- File hóa đơn riêng tư lưu ngoài public, tải qua endpoint có kiểm tra quyền; giới hạn MIME, kích thước, số lượng.
- Audit log thay đổi quyền và nghiệp vụ quan trọng, không ghi nội dung tài chính hoặc token vào log. Thông báo màn hình khóa mặc định không chứa số tiền nhạy cảm.
- Không cache API tài chính hoặc dữ liệu nhạy cảm trong service worker; khi logout xóa cache dữ liệu người dùng nếu có. MVP chỉ offline app shell, không hứa đồng bộ offline giao dịch.
- Kiểm thử IDOR: tài khoản A không được đọc/sửa/xóa/export file hoặc bản ghi của B dù biết ID.

**Giới hạn cần nói rõ:** phân quyền ứng dụng không ngăn chủ hosting/DB đọc dữ liệu trực tiếp. Không quảng cáo rằng admin kỹ thuật không thể đọc. Nếu gia đình yêu cầu mức riêng tư đó, cần thiết kế mã hóa đầu cuối phía client, quản lý khóa và khôi phục trước khi nhập dữ liệu thật. Không tự triển khai crypto tùy chế; E2EE là milestone nghiên cứu riêng vì ảnh hưởng báo cáo, chia sẻ và phục hồi. Cho phép hộ tắt hẳn module thu chi.

## 5. Danh mục chức năng và mức ưu tiên

### P0 — Nền tảng, lịch và nhắc việc (MVP)

- Đăng nhập, đổi mật khẩu, mời thành viên, tạo hộ/đại gia đình, chọn không gian, phân quyền.
- Trang chủ: hôm nay ngày dương/âm, nhắc việc sắp tới, sự kiện chung, shortcut cá nhân hóa. Không hiện số tiền riêng ở trang chung.
- Lịch âm dương Việt Nam: lịch tháng, chuyển đổi ngày, xem ngày lễ; sinh nhật, ngày cưới, giỗ chạp, lịch hẹn. Chọn phạm vi riêng/hộ/đại gia đình.
- Mở rộng phân hệ Lịch với các tab: Lịch âm dương, Xem tử vi, Xem ngày (chi tiết bên dưới tại mục 8).
- Sự kiện lặp theo ngày dương hoặc âm hằng năm; lựa chọn tháng nhuận và chính sách ngày 29/30 không tồn tại (ngày cuối tháng hoặc bỏ qua, do người dùng chọn).
- Nhắc trước 1/3/7 ngày hoặc tùy chỉnh; nhắc một lần, lặp định kỳ, hoãn/đánh dấu hoàn thành. Inbox thông báo trong app; Web Push tự nguyện, từng thiết bị.
- PWA cài màn hình chính Android/iOS, hướng dẫn cài, trang offline, cập nhật phiên bản an toàn.

### P1 — Thu chi riêng và chia tiền chung

**Thu chi (tùy chọn từng hộ/cá nhân):**
- Ví tiền mặt/tài khoản, danh mục, thu/chi/chuyển ví, giao dịch định kỳ, ngân sách theo tháng, báo cáo và lọc theo khoảng thời gian.
- Ghi nhanh trong vài thao tác: nhập số tiền, danh mục, ví, ghi chú; mặc định ngày hiện tại. Có sửa/xóa với xác nhận.
- Chuyển ví tạo giao dịch liên kết, không tính vào thu hoặc chi. Số dư tính từ số dư đầu kỳ và giao dịch hợp lệ; không sửa số dư tùy tiện.
- Tiền VND lưu số nguyên (BIGINT hoặc DECIMAL không phần lẻ); không dùng float. Giao dịch có người tạo, thời gian, phạm vi. Xuất CSV UTF-8/XLSX theo quyền.
- Import sao kê CSV thủ công ở phiên bản sau; không tích hợp ngân hàng tự động, không đọc SMS hoặc lưu thông tin đăng nhập ngân hàng trong MVP.

**Chia tiền chung:**
- Tạo nhóm chi phí cho chuyến đi, đám giỗ, mua quà bố mẹ; chọn người/hộ tham gia, ai trả, khoản chi, người hưởng.
- Chia đều, theo tỷ lệ, theo số tiền hoặc theo trọng số; kiểm tra tổng phần chia bằng tổng chi, phân bổ phần dư VND xác định.
- Tính số dư ròng, đề xuất thanh toán, xác nhận đã trả/đã nhận, lịch sử. Không truy cập ví riêng của thành viên.
- QR chuyển khoản là tùy chọn, tạo theo dữ liệu người nhận tự cung cấp; không tuyên bố giao dịch thành công chỉ vì đã tạo QR. Chưa tự động đối soát ngân hàng.
- Ví dụ test: A trả 3.000.000đ, B trả 2.100.000đ, C trả 1.200.000đ, chia đều 3 hộ -> C trả A 900.000đ; B không phải trả thêm.

### P2 — Tiện ích tạo khác biệt

| Module | Phạm vi mặc định | Yêu cầu chính |
|---|---|---|
| Gia phả điện tử | Đại gia đình | Cây tương tác, liên kết cha/mẹ/con/vợ/chồng, ngày sinh/mất, ngày giỗ đồng bộ lịch; chống chu trình quan hệ cha-con; kiểm soát thông tin nhạy cảm |
| Lên kèo | Đại gia đình | Đề xuất thời gian/địa điểm, bình chọn, xác nhận tham dự, checklist, liên kết chia tiền |
| Đồ đạc & bảo hành | Hộ | Ngày mua, hạn bảo hành, cửa hàng, serial tùy chọn, hóa đơn, nhắc bảo dưỡng |
| Trợ lý xe cộ | Hộ | Odo, đổ xăng, sửa chữa, thay dầu, bảo hiểm, đăng kiểm; tính L/100 km khi có đủ dữ liệu đổ đầy liên tiếp; nhắc theo km hoặc ngày |
| Các khoản định kỳ | Hộ/cá nhân | Tiền điện/nước, học phí, Internet, dịch vụ đăng ký, bảo hiểm; nhắc gia hạn, theo dõi đã thanh toán |
| Bộ tính toán | Cá nhân, không cần lưu | Lãi tiết kiệm, khoản vay dư nợ giảm dần/gốc cố định, chi phí chuyến đi, trả góp; hiển thị giả định, không coi là báo giá ngân hàng |

### P3 — Tiện ích đời sống

- Hôm nay ăn gì: kho món gia đình, lọc theo nguyên liệu, vòng quay chọn món, kế hoạch thực đơn, danh sách đi chợ; dùng dữ liệu tĩnh/quy tắc trước, không cần AI.
- Tủ lạnh: nguyên liệu, số lượng, hạn sử dụng, nhắc sắp hết hạn.
- Giá lần trước: lịch sử giá theo mặt hàng/đơn vị/cửa hàng, so sánh với lần mua trước.
- Đồ này cất đâu: tìm kiếm đồ dùng theo phòng, tủ, ngăn; theo dõi đồ cho mượn.
- Sổ tay gia đình: thợ sửa chữa, gara, cửa hàng, số liên hệ hữu ích; chia sẻ có chọn lọc.
- Bé nhà mình: cột mốc, chiều cao/cân nặng, lịch học, lịch tiêm chủng do phụ huynh nhập; dữ liệu riêng, không đưa ra chẩn đoán hay tự đề xuất lịch tiêm y tế chưa xác minh.
- Đếm ngược ngày quan trọng, checklist du lịch/về quê, quỹ tiết kiệm, sổ nợ riêng.

### Ngoài phạm vi trước mắt

Chat, bảng tin, album ảnh/video, theo dõi vị trí, AI chatbot trả phí, kết nối tài khoản ngân hàng, app native, thương mại hóa, E2EE chưa được thiết kế, đồng bộ offline phức tạp. Không tự phát triển các mục này.

## 6. Thiết kế dữ liệu đề xuất

Tên bảng là gợi ý; agent có thể chỉnh và ghi quyết định. Dùng migration, foreign key, index phù hợp, timestamps; mọi bảng nghiệp vụ phải có phạm vi và quyền rõ ràng.

| Nhóm | Bảng chính / trường quan trọng |
|---|---|
| Identity | `users`, `households`, `household_members`, `family_groups`, `family_group_members`, `family_group_households`, `invitations`, `user_preferences` |
| Lịch | `events` (scope, owner, title, calendar_type, solar_date hoặc lunar_day/month, leap_policy, recurrence, timezone), `event_occurrences`, `reminders`, `notification_deliveries`, `push_subscriptions` |
| Thu chi | `wallets`, `expense_categories`, `transactions` (wallet_id, amount, type, occurred_at, transfer_group_id), `budgets`, `recurring_transactions` |
| Chia tiền | `expense_groups`, `expense_group_members`, `shared_expenses`, `expense_allocations`, `settlements` |
| Gia phả | `family_people`, `family_relationships` (from_person_id, to_person_id, relation_type), liên kết user tùy chọn |
| Lên kèo | `plans`, `plan_options`, `plan_votes`, `plan_participants`, `checklists`, `checklist_items` |
| Tài sản | `assets`, `asset_maintenance`, `attachments`, `vehicles`, `vehicle_logs`, `recurring_bills` |
| Đời sống | `recipes`, `ingredients`, `meal_plans`, `shopping_lists`, `shopping_items`, `pantry_items`, `price_history`, `household_items`, `contacts`, `child_profiles`, `child_records` |
| Hệ thống | `audit_logs`, `jobs`, `failed_jobs`, `notifications` |

- Unique membership theo user + scope; index `(scope_id, occurred_at)` cho báo cáo, `(status, scheduled_at)` cho hàng chờ nhắc việc.
- Dùng UTC cho timestamp, timezone mặc định `Asia/Ho_Chi_Minh`; ngày sự kiện cả ngày lưu DATE riêng để tránh lệch ngày do timezone.
- Ngăn nhắc trùng bằng unique idempotency key theo occurrence, reminder, user, channel. Không lưu vô hạn occurrences: sinh theo cửa sổ thời gian hữu hạn và tái tính khi sửa sự kiện.
- Sử dụng DB transaction cho chuyển ví, phân bổ chi phí và xác nhận thanh toán; kiểm tra concurrency.
- Dữ liệu tài chính và sức khỏe không đưa vào seed thật hoặc log. Xóa dữ liệu có quy trình xác nhận, lưu giữ theo chính sách minh bạch; không soft-delete vô thời hạn mọi dữ liệu.

## 7. API và UX

REST JSON, version `/api/v1`. Định dạng lỗi thống nhất, pagination, validation 422, 401/403/404 đúng ngữ cảnh; không tiết lộ bản ghi tenant khác.

Nhóm endpoint: `/me`, `/households`, `/family-groups`, `/invitations`, `/events`, `/calendar`, `/reminders`, `/notifications`, `/push-subscriptions`, `/wallets`, `/transactions`, `/budgets`, `/expense-groups`, `/shared-expenses`, `/settlements`, `/family-people`, `/relationships`, `/plans`, `/assets`, `/vehicles`, `/recurring-bills`, `/exports`. Document API thực tế bằng OpenAPI hoặc Markdown, bao gồm request/response, quyền, lỗi. Không cần tạo endpoint cho module chưa triển khai.

### Giao diện

- Brand: **Nhà Mình Nè!**; tagline: Chuyện nhà mình, quản lý cùng nhau.
- Màu đề xuất: xanh ngọc `#167C68`, xanh đậm `#164E43`, kem `#FFF8ED`, vàng ấm `#E5B65B`. Font bắt buộc: **Be Vietnam Pro** (theo yêu cầu “BE VIETNAM ME PRO”), tự host WOFF2 có hỗ trợ đầy đủ tiếng Việt, giữ giấy phép font; dùng `font-display: swap`. Cấu hình typography Vuetify 3 và CSS toàn cục để đồng nhất web/PWA, kể cả form, dialog, lịch và biểu đồ ECharts; fallback sans-serif. Đảm bảo contrast, dark mode tùy chọn sau.
- Desktop: sidebar, thanh chọn không gian, nội dung responsive; dashboard không nhồi biểu đồ tài chính.
- Mobile: bottom nav Trang chủ / Lịch / Thêm nhanh / Tiện ích / Cá nhân. Không có mục bảng tin.
- Home: ngày âm/dương, nhắc sắp tới, lịch chung, shortcut module được bật, tổng hợp việc hôm nay. Thu chi riêng chỉ hiện khi chủ động bật và đúng không gian.
- Mobile-first, nút chạm khoảng 44px trở lên, chữ dễ đọc, skeleton/empty/error state, xác nhận thao tác phá hủy, hỗ trợ bàn phím. Không dùng animation nặng.
- Các số liệu mockup chỉ là dữ liệu minh họa; không nhúng thông tin cá nhân thật.

## 8. Nhắc việc, lịch âm và PWA

- Chọn thư viện lịch âm có license phù hợp, hỗ trợ lịch Việt Nam UTC+7; kiểm tra nguồn và thuật toán trước khi tích hợp. Không dùng lịch Trung Quốc thay cho lịch Việt Nam mà không xác minh.
- Test round-trip âm/dương, tháng nhuận, giao thừa, ngày 29/30, năm nhuận, ngày 31, chuyển năm, múi giờ. Đối chiếu một tập ngày đã xác minh với lịch Việt Nam đáng tin cậy.
- Cron gọi `php artisan schedule:run` theo chu kỳ hosting cho phép; nếu không hỗ trợ 1 phút thì chọn chu kỳ thực tế và hiển thị độ trễ phù hợp. Job xử lý batch giới hạn, có lock chống chạy chồng, retry/backoff, theo dõi thất bại. Database queue chạy theo đợt nếu cần, không giả định có daemon.
- Web Push: VAPID key phía server, subscription riêng từng thiết bị, unsubscribe và xóa subscription 404/410; không yêu cầu quyền ngay lúc mở app. Inbox trong app làm fallback. Web Push không bảo đảm đúng từng giây, cần Internet và quyền hệ điều hành.
- iOS hỗ trợ Web Push cho web app thêm vào màn hình chính từ iOS 16.4; kiểm thử thiết bị thật trước khi công bố. Android kiểm tra cài PWA và thông báo khi đóng app.
- Service worker cache asset versioned, không cache dữ liệu riêng tư; có thông báo cập nhật, không làm mất form đang nhập. Không phụ thuộc SMS hoặc truy cập notification ngân hàng từ PWA.

### 8.1. Xem tử vi và xem ngày

- **Lịch âm dương:** giao diện tháng có ngày dương lớn, ngày âm nhỏ, ngày lễ/Tết, tháng nhuận, ngày hôm nay; bấm một ngày để mở chi tiết. Cho phép chuyển đổi âm/dương và tạo nhắc việc ngay từ ngày đang xem.
- **Xem ngày:** hiển thị ngày/tháng/năm âm dương, Can Chi ngày/tháng/năm, tiết khí, giờ hoàng đạo/hắc đạo, ngày hoàng đạo/hắc đạo và các thông tin dân gian nếu có nguồn dữ liệu đáng tin cậy. Cho phép chọn ngày khác hoặc tìm ngày theo mục đích (cưới hỏi, khai trương, xuất hành, nhập trạch, động thổ); đây là gợi ý văn hóa tham khảo, không khẳng định ngày nào bảo đảm may mắn.
- **Xem tử vi:** cho phép xem theo 12 con giáp, năm sinh và năm cần xem; gợi ý bổ sung tử vi theo ngày/tháng/năm, tổng quan công việc, tài chính, tình cảm và đời sống dưới dạng nội dung giải trí/tham khảo. Không tự suy diễn hoặc tạo nội dung dự đoán ngẫu nhiên rồi gắn nhãn tử vi chính xác. Chưa mặc định triển khai lập lá số Tử Vi Đẩu Số đầy đủ.
- Tách thuật toán lịch có thể kiểm chứng khỏi nội dung luận giải dân gian. Ghi nguồn, phương pháp, phiên bản dữ liệu và các trường hợp khác biệt giữa trường phái; nếu chưa có nguồn hợp lệ thì hiển thị chưa có dữ liệu. Không dùng API trả phí, không sao chép nội dung có bản quyền khi chưa được phép.
- Thông tin ngày/giờ sinh nếu cần chỉ thu thập tự nguyện, mặc định riêng tư, không bắt buộc lưu, không gửi sang bên thứ ba. Không dùng tử vi để đưa ra khuyến nghị y tế, tài chính hoặc quyết định quan trọng.
- UX: trên mobile mở chi tiết ngày dạng trang hoặc bottom sheet; desktop có lịch và panel chi tiết. Tab tử vi/xem ngày tách rõ khỏi lịch sự kiện. Kiểm thử Can Chi, tiết khí, quy tắc giờ và ngày theo nguồn đã chọn, tháng nhuận, UTC+7, hiển thị tiếng Việt, quyền riêng tư và trạng thái thiếu dữ liệu.

## 9. Roadmap triển khai và nghiệm thu

| Milestone | Công việc | Điều kiện nghiệm thu |
|---|---|---|
| M0 | Khởi tạo repo, môi trường, lint/test/build, DB, README | Local chạy được, migration/seed giả lập, frontend gọi API, build thành công |
| M1 | Auth, hộ/nhóm, membership, invite, policies, settings | Test quyền chéo tenant, lời mời hết hạn, login/logout, chuyển không gian |
| M2 | App shell responsive, Be Vietnam Pro, lịch âm dương, sự kiện và nhắc việc | Lịch đúng bộ test; recurrence và phạm vi đúng; UI mobile/desktop; font đồng nhất |
| M2b | Xem ngày, xem tử vi theo mục 8.1 | Nguồn và phương pháp rõ ràng; test dữ liệu lịch, quyền riêng tư, trạng thái thiếu dữ liệu |
| M3 | PWA, inbox, scheduler, Web Push | Build/install, chống gửi trùng, xử lý subscription lỗi; test Android/iOS hoặc ghi rõ chưa test |
| M4 | Thu chi tùy chọn, ví, ngân sách, báo cáo/export | Test số dư, chuyển ví, quyền riêng tư, export chỉ đúng phạm vi |
| M5 | Chia tiền và lên kèo | Tổng phân bổ khớp, test làm tròn, thanh toán, quyền nhóm, bình chọn |
| M6 | Gia phả, bảo hành, xe, định kỳ, bộ tính | Test nghiệp vụ, liên kết nhắc ngày, quyền dữ liệu |
| M7 | Tiện ích đời sống P3 | Triển khai từng module theo nhu cầu sử dụng thực tế, không bắt buộc tất cả |
| M8 | Hardening, backup/restore, staging, production | UAT gia đình, test restore, HTTPS, cron/push thật, checklist bảo mật, rollback |

MVP dùng thử nội bộ = M0–M3. Bản gia đình hữu dụng = thêm M4–M5. M6/M7 mở rộng sau. Không ấn định deadline khi chưa biết thời gian phát triển và mức độ kiểm thử.

### Kiểm thử tối thiểu

- Backend: PHPUnit/Pest theo cấu hình dự án, feature tests cho auth, policies, invite, CRUD, tính tiền, scheduler, upload/export và dữ liệu chéo tenant.
- Frontend: Vitest cho logic, E2E Playwright hoặc tương đương cho login, tạo sự kiện, ghi chi nhanh, chia tiền, responsive.
- Chạy test/lint/typecheck/build trước khi đánh dấu milestone xong. Kiểm tra môi trường sạch bằng hướng dẫn README.
- Seed tối thiểu 3 hộ, 1 đại gia đình, user cá nhân và các quyền khác nhau để test việc không lộ tài chính. Không seed mật khẩu production.
- Kiểm tra với dữ liệu mô phỏng nhiều năm, khoảng 100.000 giao dịch, phân trang và query index; không tuyên bố benchmark nếu chưa đo.

## 10. Hosting, vận hành và chi phí

- Dự kiến shared hosting khoảng 3 GB SSD RAID-10; RAM 1 GB, CPU 2 vCPU mục tiêu. Giá tham khảo từ thảo luận: 348.000đ/năm hosting + 78.000đ tên miền nếu mức đó còn áp dụng = 426.000đ/năm, chưa VAT/gia hạn. Chưa xác minh gói thực tế hoặc tình trạng tên miền.
- Trước khi mua kiểm tra PHP và extensions Laravel cần, DB version, SSH/Composer hoặc quy trình build vendor local tương thích, document root, Cron, SMTP nếu dùng, outbound HTTPS cho Push, SSL, quota inode, backup, RAM/CPU limits, giá gia hạn.
- 3 GB đủ khởi đầu cho dữ liệu chữ; không đảm bảo đủ 5–10 năm nếu upload nhiều ảnh. Nén ảnh, giới hạn kích thước, quota từng hộ, theo dõi dung lượng; backup ngoài hosting. Không đưa node_modules hoặc các bản build cũ lên server.
- Backup DB hằng ngày và file đính kèm định kỳ, mã hóa bản backup lưu ở nơi khác, chính sách giữ bản sao (đề xuất 7 ngày + 4 tuần), thử restore. RAID không thay backup.
- Production: APP_DEBUG=false, secret riêng, HTTPS, cron, cấu hình log rotation, rate limit, giám sát quota; backup trước migration, tài liệu rollback app và DB. Không cùng tài khoản hosting với dữ liệu khách hàng thương mại nếu có thể tránh.
- Chưa mua hosting trong giai đoạn local. Không mặc định phải sử dụng dịch vụ trả phí ngoài hosting/domain.

## 11. Deliverables cần có trong repository

- `README.md`: setup Laragon, Node/Composer, env, migration/seed, start frontend/backend, test/build.
- `docs/ARCHITECTURE.md`, `docs/DATABASE.md` (ERD Mermaid), `docs/API.md`, `docs/SECURITY.md`, `docs/DEPLOYMENT.md`, `docs/BACKUP_RESTORE.md`, `docs/UAT.md`.
- `.env.example`, migrations, factories/seeders, test suites, cấu hình PWA, tài liệu quyền và giới hạn riêng tư.
- `IMPLEMENTATION_STATUS.md`: milestone, checklist, quyết định, lỗi tồn, test evidence, bước tiếp theo.




## 12. Prompt khởi động dành cho Codex/AI coding agent

Sao chép đoạn sau vào AI trong workspace local:

```text
Hãy đọc toàn bộ PROJECT_PLAN.md trong thư mục dự án Nhà Mình Nè.
Kiểm tra môi trường Laragon, PHP, Composer, MySQL, Node và repository hiện tại.
Tạo IMPLEMENTATION_STATUS.md và bắt đầu M0, sau đó M1 nếu M0 đã nghiệm thu.
Sử dụng Vue 3 + TypeScript + Vuetify 3 + Pinia + Laravel REST API + MySQL.
Dùng font Be Vietnam Pro nhất quán trên web và PWA. Phân hệ lịch có lịch âm dương, xem tử vi và xem ngày theo mục 8.1.
Thiết kế phân quyền cá nhân/hộ/đại gia đình ngay từ đầu, test chống truy cập chéo tenant.
Không xây dựng bảng tin, chat, album ảnh, không dùng dịch vụ trả phí hoặc triển khai production.
Không nhập dữ liệu cá nhân thật. Không hardcode secret. Không ghi đè dữ liệu hiện có.
Mỗi milestone phải có migration, tài liệu, test và UI chạy được tương ứng.
Chạy lệnh kiểm thử thực tế, sửa lỗi, cập nhật trạng thái và báo rõ các hạn chế.
Chỉ triển khai milestone tiếp theo sau khi milestone trước đáp ứng điều kiện nghiệm thu.
Ưu tiên hoàn thành bản MVP M0–M3 trước, không làm tất cả tính năng cùng lúc.
```

---

Tài liệu là kế hoạch thiết kế, không phải mã nguồn đã triển khai. Các quyết định như E2EE, phiên bản package cụ thể, thư viện lịch âm và cấu hình hosting cần xác minh trong quá trình thực hiện.
