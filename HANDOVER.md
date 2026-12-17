# Bàn giao Nhà Mình Nè!

Cập nhật 17/12/2026. Đối chiếu source tại HEAD `88ffdc1` và working tree hiện tại. Tài liệu này là điểm vào cho session mới; lịch sử bằng chứng chi tiết nằm trong IMPLEMENTATION_STATUS.md. **Đã triển khai đến M8a local; M8 tổng thể chưa nghiệm thu.** Không hiểu “đến M8” là đã chạy production hay hoàn tất kiểm thử thiết bị/hosting.

## 1. Bắt đầu session mới

Sửa mới nhất lỗi thêm bé: migration000032 đã áp dụng riêng vào DB local nhaminh_local, kiểm metadata đủ cột/link và bảng share. Nguyên nhân trước đó source mới chạy trên schema cũ khiến GET/POST lỗi. ChildController đã sửa nhóm quyền query và đọc share theo scope; ChildrenView khóa nút Thêm trước tải thành công. Không seed/reset/đọc hồ sơ thật; không chạy test/lint. PHP syntax đạt; chưa UAT tạo bé hoặc chéo tenant/thiết bị. Các dòng lịch sử ghi chưa migration000032 bên dưới là trạng thái trước lần sửa này.

1. Đọc AGENTS.md, toàn bộ PROJECT_PLAN.md, bản tổng kết hiện hành ở đầu IMPLEMENTATION_STATUS.md và HANDOVER.md.
2. Đọc DESIGN_SYSTEM.md, DATABASE_DESIGN.md, docs/ARCHITECTURE.md, docs/API.md, docs/SECURITY.md; khi sửa module đọc tài liệu chuyên biệt tương ứng.
3. Chạy git status/diff trước khi sửa. Working tree gồm diff có từ trước ở `frontend/src/account/ProfileForm.vue` và phần bỏ hint tên đăng nhập trong `frontend/src/account/AccountForm.vue`, cùng các cập nhật bố cục chia tiền, đổi mật khẩu và icon lịch tại `frontend/src/activities/ActivitiesView.vue`, `frontend/e2e/activities.spec.ts`, `frontend/src/account/AccountForm.vue`, `frontend/src/account/store.ts`, `frontend/src/calendar/CalendarShell.vue`, `frontend/src/calendar/calendar.css` và `DESIGN_SYSTEM.md`. Lượt mới thêm thay đổi chưa kiểm thử cho Bé nhà mình và migration 000032; xem mục mới đầu IMPLEMENTATION_STATUS. Giữ các diff, không reset hoặc gộp tùy tiện. Các thay đổi mới nhất chưa được kiểm tra theo yêu cầu người dùng.
4. Chỉ nhận việc tiếp theo khi rõ phạm vi; không tự mở milestone mới, refactor hoặc bật gửi thật. Bàn giao này không cấp quyền triển khai hosting/production.
5. Tuyệt đối không seed/reset/restore đè DB local. Không đọc/in credential trong .local hoặc .env. Không dùng dữ liệu gia đình hiện có làm fixture.

## 2. Kiến trúc và môi trường

- Workspace Windows: D:\AI\laragon\www\nhaminh. Backend Laravel REST `/api/v1`, Sanctum cookie session/CSRF; frontend Vue3 + TypeScript + Pinia + Vue Router + Vuetify3 + Vite. Font Be Vietnam Pro tự host qua @fontsource; MySQL InnoDB/utf8mb4, ngày nghiệp vụ Việt Nam UTC+7.
- composer.json yêu cầu PHP^8.3, Laravel^13.17, Sanctum^4.5, Minishlink Web Push^11, OpenSpout^4. package.json: Vue^3.5.47/Vuetify^3.13.8/Vite^7.3.8/TypeScript^5.9.3/Pinia^3.0.4. Lockfile là nguồn phiên bản cài thực tế, không nâng dependency lúc tiếp nhận.
- Lần kiểm môi trường gần nhất: PHP8.3.30, Composer2.9.4, MySQL CLI8.4.3, Node24.14.0, npm11.9.0. Laragon/httpd/mysqld đang chạy khi bàn giao; số tiến trình không chứng minh DB/port ứng dụng nào đang phục vụ. Apache2.4.66 theo biên bản local trước.
- PHP/Composer/MySQL không trên PATH shell mặc định. Bin có tại D:\AI\laragon\bin\php\php-8.3.30-Win32-vs16-x64, bin\composer, bin\mysql\mysql-8.4.3-winx64\bin. Dùng terminal Laragon hoặc thêm PATH trong phiên, không sửa hệ thống tùy tiện.
- Vite dev127.0.0.1:5173; API proxy mặc định127.0.0.1:8000, đổi bằng API_PROXY. Preview127.0.0.1:4173. Cùng host/origin để cookie hoạt động, không trộn localhost/127.0.0.1.
- Không sao chép giá trị DB/password/APP_KEY/session/VAPID vào tài liệu. Schema local theo lịch sử là nhaminh_local, nhưng phải kiểm đích hiện hành riêng trước lệnh DB; lượt bàn giao không đọc env hay kết nối DB để xác nhận. Trước đây có chuẩn bị x10Hosting và tunnel HTTPS local; không xem chúng là triển khai đang khỏe hoặc bản phát hành đã duyệt. URL tunnel, credential và gói chứa cấu hình ở .local, không đưa vào Git.

## 3. Chức năng M0–M8 đối chiếu source

“Có source” và “đã kiểm thử” là hai cột riêng; mức kiểm thử ở mục4.

| Mốc | Chức năng hiện có | Mức hoàn tất |
|---|---|---|
| M0 | Laravel/Vite, schema nền, health API, cấu hình local, tooling | Đã nghiệm thu local lịch sử |
| M1 | Đăng nhập, session/CSRF, đổi mật khẩu, không gian cá nhân/hộ/đại gia đình, membership, mời/thu hồi, policy | Đã nghiệm thu nền; mở rộng định danh/admin xem mục4 |
| M2 | Shell responsive, lịch âm dương, sự kiện/recurrence dương và âm, nhắc khi mở app, phạm vi | Đã nghiệm thu local lịch sử |
| M2b | Xem ngày, Can Chi, tiết khí/giờ theo phương pháp có nguồn, tử vi tham khảo | Có source/kiểm local; nội dung luận giải đầy đủ còn thiếu quyền phát hành |
| M3 | PWA shell/offline/cập nhật có xác nhận, inbox, subscription/worker nhắc có cờ, lời mời cài | Kiểm local lịch sử; chưa nghiệm thu Push/thiết bị thật |
| M4 | Bật/tắt sổ cá nhân/hộ, ví, danh mục gợi ý, thu/chi/chuyển ví, lặp, ngân sách, báo cáo CSV/XLSX | Đã nghiệm thu local lịch sử |
| M5 | Lên kèo, bình chọn/chốt/tham dự/checklist; nhóm chi, phân bổ nguyên VND, xác nhận trả/nhận | Đã nghiệm thu local lịch sử |
| M6 | Gia phả/cây/quan hệ, tài sản/bảo hành/file private, xe/nhật ký, khoản định kỳ/nhắc, bộ tính | Đã nghiệm thu nền; metadata xe và cây có các đợt bổ sung |
| M7a | Kho món, thực đơn tuần, danh sách đi chợ | Đã nghiệm thu local lịch sử |
| M7b | Tủ lạnh/lô/tồn/hạn; dự tính mua thêm theo ngày bữa | Đã nghiệm thu local lịch sử |
| M7c | Giá mua trước, OCR hóa đơn cùng origin trên trình duyệt, duyệt dòng rồi nhập tủ | Đã nghiệm thu local bằng ảnh giả; chưa điện thoại/host thật |
| M7d | Đồ cất đâu, vị trí/cho mượn/trả/lịch sử | Đã nghiệm thu local lịch sử |
| M7e | Sổ tay liên hệ riêng/cả hộ, tìm/lọc, thao tác gọi/email do bấm | Đã nghiệm thu local lịch sử |
| M7f | Checklist chuyến đi, mẫu/tiến độ/chia sẻ hộ | Đã nghiệm thu local lịch sử |
| M7g | Tiện ích full-width, đổi âm dương, đếm ngược ngày theo server | Đã nghiệm thu local lịch sử |
| M7h | Quỹ tiết kiệm, góp/rút ghi chép độc lập với ví | Đã nghiệm thu local lịch sử |
| M7i | Sổ nợ riêng, khoản trả/hủy, còn lại | Đã nghiệm thu local lịch sử |
| M7j | Hồ sơ bé/nhật ký; share hộ, đại gia đình chỉ xem, liên kết tài khoản bé | Mở rộng UI/API/schema ở working tree; chưa kiểm thử/diễn tập migration |
| M8a | HTTP hardening, readiness, CLI backup AES256/restore sandbox, đo báo cáo dữ liệu lớn, PWA update | Local đã diễn tập; M8 tổng thể còn mở |
| Bổ sung | Trả góp hợp đồng/lịch kỳ, đã/đang trả, ghi đóng nhiều kỳ, ngày thực đóng/undated, export/đóng/purge | Đã có kiểm local lịch sử |
| Bổ sung | Profile/avatar/consent gia phả, admin tạo/gán/sửa/reset tài khoản; username và liên hệ | Có source; không áp kết quả hồi quy cũ cho các đợt mới |

Không triển khai Three.js, chat, bảng tin, album, AI bên ngoài trả phí hoặc tự thanh toán. Bộ tính chỉ ước tính, OCR phải người dùng duyệt, tử vi không bịa dự báo.

## 4. Bằng chứng kiểm thử và phần dở

- Mốc M8a15/12: biên bản ghi PHPUnit69/69 (1160assertions), Vitest16/16, Playwright42/42, lint/typecheck/build/Pint; đó là snapshot khi đó, không phải kết quả chạy lại hiện nay.
- Bố cục tạo nhóm chi M5: lint/typecheck/build và E2E hai tài khoản giả mobile360/desktop1366 đạt; `ActivitiesTest` hiện 2/6 do 4 lỗi auth 401/JSON expectation, chưa xử lý trong task UI. Không thay đổi nghiệp vụ hoặc API.
- Đổi mật khẩu: API validation `errors.password` confirmation mismatch được hiển thị bằng tiếng Việt; có nút hiện/ẩn cho từng ô mật khẩu trong AccountForm. Chưa chạy test/lint/build theo yêu cầu người dùng; cần review và kiểm tra UI thủ công.
- Lịch tháng: icon theo tiêu đề sự kiện (sinh nhật, giỗ, kỷ niệm/cưới, sự kiện chung), tối đa hai biểu tượng mỗi ngày và số đếm phần còn lại; có chú giải và nhãn truy cập kèm tên sự kiện. Chưa chạy test/lint/build theo yêu cầu người dùng.
- Mốc sau editor bé/xe16/12: docs/NEXT_TASKS và trạng thái ghi91backend,52/52E2E đạt. Restore cuối ghi69bảng/100.000giao dịch giả/8nhóm kiểm tra đạt. Nội dung mới sau000029 chưa được bao phủ bởi diễn tập ấy.
- Admin tạo/gán tài khoản000030: có syntax/lint/typecheck/build và smoke transaction giả rollback theo lịch sử; không chạy full BE/FE suites theo yêu cầu người dùng.
- Admin sửa/reset: biên bản ghi31kiểm tra giả rollback, bao gồm phiên/revision/avatar/quyền. Username/contact000031: biên bản ghi29điểm smoke SQLite memory/storage riêng; đã cập nhật nguồn test, chưa chạy PHPUnit/Vitest/E2E suites tương ứng. File AccountIdentityTest.php tồn tại không có nghĩa đã chạy.
- Back/PWA: đã sửa route history/khôi phục phiên và HTTP smoke bản build; chưa tái hiện/kiểm thao tác vuốt, thoát/mở lại trên điện thoại thật.
- UI mới nhất gia phả: lint/typecheck/build exit0, Chrome headless API giả1440/390px, lưới3/1cột, VSelect40px, chọn người/Hủy popup, không pageerror/tràn ngang. Đã xem ảnh giả .local. Không kiểm API ghi quan hệ thật hay thiết bị vật lý. Mock notifications gọi lặp trong script preview; cần kiểm bằng mock đúng hợp đồng/quan sát tích hợp trước khi kết luận lỗi polling của app.
- Build gần nhất: Vite7,46s; PWA62precache1770,70KiB; chunk chính553,57KB, còn cảnh báo >500KB. Không coi build/lint là hồi quy chức năng.
- ProfileForm working tree: sửa height40px đã được lint/typecheck/build cùng working tree; chưa có xác nhận cuối từ người dùng về hình thức hoặc kiểm field lỗi/validation. Diff còn bỏ hint/mô tả và whitespace; cần review trước commit riêng.
- Bàn giao này chỉ đọc source/tài liệu/Git và kiểm tài liệu mới; không chạy lại suite, audit dependency, migration, backup hay diễn tập M8. Các số đo trên dẫn lại biên bản, không kết quả mới.
- Chưa nghiệm thu: Android/iPhone/PWA gesture/cookie, hosting HTTPS/rewrite/permissions/quota, Cron/Push thật, restore/rollback staging, UAT gia đình. Không ghi đã triển khai hoàn tất M8.

## 5. Yêu cầu bổ sung sau PROJECT_PLAN

Các quy tắc hiện hành ở AGENTS.md và docs module ưu tiên cho triển khai hiện có:

- Web dùng hết chiều ngang bên cạnh sidebar, ít bo góc6–8px; menu nhóm theo scope, collapse/expand, brand/footer cố định, phần giữa cuộn. Mobile5đích, shortcut icon+chữ nhỏ theo lưới. Account góc phải: sửa hồ sơ/theme/password/logout.
- VSelect Vuetify3 cho mọi danh sách; DateField.vue/VDatePicker cho ngày, không native select/date. Form compact40px/box-sizing border-box, Be Vietnam Pro cả web/PWA. Thêm/sửa bằng dialog tối đa960px, lề12px/cuộn; editingId độc lập selection. Tiện ích/calculator/list full-width.
- Gia phả cây theo thế hệ/cặp đôi/SVG, avatar private theo consent; danh sách phụ thu gọn, quan hệ lưới thẻ và liên kết qua dialog (commit b202efb).
- Trả góp: không sao chép sheet/dữ liệu thật vào repo; số nguyên neo ngày gốc, phần lẻ cuối; batch tối đa120kỳ atomic, UUID chống trùng + version, chọn một ngày thực đóng mỗi nhóm, lịch sử undated không tính vào thực đóng tháng. Xóa dòng mô tả nhập sheet khỏi UI. Góp chỉ ghi sổ, không đổi ví.
- Bé: người tạo chia sẻ cả hồ sơ/nhật ký với hộ mình là owner/member, chọn editor trong hộ; mẹ có thể cùng cập nhật khi được chọn. Chỉ tác giả quản lý profile/share; viewer luôn đọc; mất membership thu hồi ngay. Không kế thừa quyền đại gia đình.
- Xe có vehicle_type/license_plate riêng, chuẩn hóa/unique trong hộ; không parse legacy name. Xe điện chặn fuel mới, giữ lịch sử cũ.
- Admin tài khoản theo đại gia đình: capability riêng, owner implicit admin; delegated không quản lý owner/admin; chặn self. Gán hộ cần chủ hộ phê duyệt, không tự gia nhập/chiếm owner. Reset là kiểm soát tài khoản toàn hệ thống, cần password admin+tên đúng+revision, hủy phiên/buộc đổi password; không gửi thật.
- Username lowercase3–40[a-z0-9._-] dùng đăng nhập; email chỉ liên hệ nullable unique. Hai số điện thoại, MXH Facebook/Zalo/TikTok/Instagram, quê/nơi ở/nghề/giới thiệu tùy chọn; không tự mở/fetch MXH. Contacts chỉ self/admin can_manage, không DTO gia phả. CCCD ngừng thu thập: không UI/DTO masked, reject ghi/xóa; giữ encrypted hidden legacy/APP_KEY, không tự purge.
- Avatar JPEG/PNG/WebP2MB/2048px, tái mã hóa JPEG512 bỏ metadata/private/no-store. Chia sẻ từng trường/từng family do chính tài khoản, mặc địnhfalse; liên kết account không tự bật consent.
- PWA cài qua prompt trình duyệt khi đủ điều kiện, không cài âm thầm; iOS hướng dẫn thủ công. Đổi màn dùng router/history, không tạo vòng history giữ người dùng; /me lỗi mạng không logout,401 mới xóa UI session,419 không tự replay ghi.
- Người dùng đã yêu cầu một số dữ liệu gia đình local và xác nhận mốc lịch âm cụ thể; phần này đã nhập có kiểm trùng theo biên bản. Không chép lại tên/ngày/biển số/tài chính vào tài liệu này; xem mapping private khi có ủy quyền. Không tự suy diễn ngày sinh/ngày thực đóng.
- Yêu cầu tiết kiệm thời gian: các đợt mới gần đây không chạy suite BE/FE; chỉ smoke/syntax/lint/typecheck/build và nêu giới hạn. Không tự đánh dấu nghiệm thu hồi quy.

## 6. Database, migration, API và phân quyền

- Source có3migration Laravel nền và31migration nghiệp vụ000001–000031. **34file tổng**, latest2026_12_17_000031_add_login_and_contact_fields_to_users.php. Không suy ra34đã áp lên mọi DB. Bàn giao không chạy migrate:status; lịch sử nói local đã áp000031 và bảo toàn trường cũ. Khi tiếp nhận chỉ kiểm `php artisan migrate:status` sau xác định env/DB đúng, không seed.
- Nhóm000001–000005: spaces/access/calendar/calendar basis/inbox.000006finance;000007activities;000008–000010tools/audits/extension;000011–000020kitchen/pantry/prices/items/contacts/trips/countdowns/savings/debts/children;000021lifecycle;000022operations;000023report index;000024–25installments/undated;000026profile/consent;000027–28child share/editor;000029vehicle metadata;000030family account administration;000031username/contact.
- Chi tiết bảng/ERD/FK: DATABASE_DESIGN.md và migration là nguồn triển khai; docs/DATABASE.md chỉ đọc kèm. Identity/membership, finance_books, transactions, tool_records/family_relationships, child_profiles/child_records/share/editor, installments, audit và vận hành tách scope; không nhận tenant/book từ client rồi tin.
- Auth web+Sanctum+AuthenticateSession+RequirePasswordChange, CSRF trước login/ghi, throttle login8/phút và các endpoint nhạy cảm; status401/403/404/409/422 theo hợp đồng. Middleware no-store/security headers. Session/password rotation và revision HMAC opaque, không trả hash/path/secret.
- Routes thật ở backend/routes/api.php và các file calendar/finance/activities/tools/kitchen/items/contacts/trips/countdowns/savings/debts/children/installments.php. docs/API.md mô tả payload. Prefix `/api/v1`; health; login/logout/me/profile/password/space/sharing/avatar; spaces/invitations; family-administration; tools/{scope}/{space}/{module}; installments/{scope}/{space}; children và các module còn lại. Không coi endpoint CLI ops là HTTP API.
- Scope personal(owner_user_id), household(household_id), family_group(family_group_id), membership theo scope. Owner family không đọc ví/hộ riêng. Book gate mọi truy vấn/export tài chính; savings personal/hộ khi bật sổ, debts personal, installments personal/hộ. M5 danh sách group riêng. Viewer đọc, member theo tác giả từng module; pantry/checklist có quy tắc chia sẻ riêng, contacts private lọc trước search/page.
- Ghi nghiệp vụ cần version/lock/DBtransaction, UUID chống trùng khi module yêu cầu. File download/export kiểm quyền như API; không public symlink avatar/hóa đơn. Không cache API trong PWA.
- APP_KEY hiện hữu phải giữ cho dữ liệu encrypted legacy và backup; không key:generate khi nâng cấp. Không DROP/migrate:fresh/restore đè. Backup AES256 CLI vào ngoài public, maintenance/dừng writer; restore chỉ schema local mới nhaminh_restore_<12hex>/thư mục mới với quyền hẹp. Xem docs/BACKUP_RESTORE.md.

## 7. Khởi chạy/build/kiểm thử

Dự án hiện có dependencies/env/DB: không làm lại bước “Cài mới” hoặc seed của README.

```powershell
# Terminal Laragon 1, backend; giữ env/APP_KEY/DB hiện hữu
Set-Location D:\AI\laragon\www\nhaminh\backend
php artisan serve --host=127.0.0.1 --port=8000
# Terminal 2, frontend
Set-Location D:\AI\laragon\www\nhaminh\frontend
npm.cmd run dev
```

Nếu cần cài dependencies theo lock: composer install ở backend và npm.cmd ci ở frontend (dừng dev trước). Chỉ migrate sau backup/kiểm đích và quyền; không chạy key:generate/--seed vào app này.

```powershell
# frontend
npm.cmd run lint
npm.cmd run typecheck
npm.cmd test
npm.cmd run build
npm.cmd run preview
# backend (terminal khác)
php vendor/bin/pint --test
$env:OPENSSL_CONF = Join-Path (Split-Path (Get-Command php).Source) 'extras\ssl\openssl.cnf'
php artisan test
# frontend sau build, khi đã chuẩn bị môi trường giả riêng
npm.cmd run e2e
```

- PHPUnit config dùng SQLite:memory:, mail array/cache array/session array. Chỉ chạy khi đã xác minh config testing không override sang DB thực; không dùng RefreshDatabase trên MySQL local.
- Playwright config có projects mobile360/desktop1366, Chrome cài sẵn; webServer preview4173 nhưng baseURL mặc định5173. Đọc spec: nhiều ca dùng sandbox SQLite/storage riêng (frontend/e2e/sandbox.ts), một số ca legacy cần server dev/API và tài khoản demo có env E2E_PASSWORD_A/B. Không chạy blanket E2E vào tài khoản/DB gia đình. Dựng bản demo biệt lập và đọc từng helper trước.
- Chọn bộ theo AGENTS: FinanceTest/ActivitiesTest/ToolsTest/ChildrenTest/InstallmentsTest/AccountProfilesTest/AccountIdentityTest... cùng spec liên quan; có file test không chứng minh pass. Chỉ chạy suite hồi quy khi phạm vi công việc tiếp theo cho phép; giữ yêu cầu không chạy suite gần đây cho tới khi có chỉ dẫn thay thế.
- `npm run build` chuẩn bị OCR từ dependency khóa vào public/ocr rồi build; giữ toàn dist/ocr. Chỉ app shell được SW cache, OCR/API không precache. Dev5173 không dùng để nghiệm thu SW, dùng preview/HTTPS.
- Operations: `php artisan ops:check` trả bool, có thể exit1 do local thiếu HTTPS/cookieSecure/quyềnDB giới hạn. `ops:backup`, `ops:restore-sandbox` và `backend/tools/m8-rehearsal.php` xem docs; không chạy như smoke thông thường, tạo artifact/schema riêng và không xóa hàng loạt.

## 8. Lỗi, giới hạn và nợ kỹ thuật

1. Chưa full regression sau admin/username/contact000030–31 và giao diện mới. Restore fixture M8 chưa bao phủ hai đợt này; source helper/login đã đổi, cần diễn tập lại đúng schema/storage giả.
2. ProfileForm diff chưa commit/review; clone HEAD không đủ working tree hiện tại. Không có tính năng khác được xác nhận đang code dở trong lượt bàn giao; các mục mở là UAT, kiểm chứng và nội dung có nguồn.
3. Chunk JS chính>500KB; OCR static khoảng25MB và file core JS gần4MB. Chưa tối ưu để đáp ứng host giới hạn file. Không refactor lúc bàn giao.
4. Nội dung tử vi còn thiếu bộ luận giải có quyền phát hành; hiện kiến thức lịch/quy ước dân gian/câu hỏi tự nhìn lại và liên kết nguồn, không lá số đầy đủ/dự báo ngẫu nhiên.
5. Back/phiên PWA chưa xác nhận thực tế trên điện thoại; cài PWA phụ thuộc trình duyệt/HTTPS. Cron/Push tắt mặc định theo source, không đảm bảo nhắc lúc đóng app.
6. Local trước đây dùng DBuser quyền rộng/HTTP; chưa sẵn sàng production. ComposerCLI2.9.4 có cảnh báo nâng cấp bảo mật theo audit trước; chưa tái audit trong lượt này. Override glob/minimatch cần theo dõi upstream. Không hiểu audit cũ0 là an toàn hiện tại.
7. CSP còn tối thiểu, chưa strict script/style; chưa SLA/tải đồng thời. Báo cáo100.000giao dịch là CLI local/fixture, không hiệu năng shared hosting.
8. Các ZIP/config x10 cũ chưa phản ánh source mới; SSL trước đó bị quota provider theo trao đổi người dùng. Không xác minh tình trạng domain/SSL/DB hosting trong bàn giao. SQL import từng gián đoạn/MyISAM; người dùng báo đã xử lý nhưng không coi schema hosting đã được agent nghiệm thu.
9. README còn câu lịch sử “M7a ... các phần Tủ lạnh/... chưa triển khai”, mô tả Bé chỉ owner ở vài đoạn DEPLOYMENT; thông tin này đã bị source000027–28 thay thế. Dùng tổng kết này, AGENTS và docs module mới để đọc đúng; chưa biên tập lại toàn bộ tài liệu cũ. NEXT_TASKS là hàng đợi16/12, thiếu các đợt17/12, không dùng làm xác nhận toàn bộ đã xong.
10. Preview mock gia phả từng có nhiều request notifications; chưa có bằng chứng đó là lỗi thật. Cần mock response đúng shape rồi kiểm, không kết luận/đổi polling từ hiện tượng fixture.

## 9. Việc còn lại trước thử nghiệm InfinityFree

**Hiện chưa đủ bằng chứng tương thích để upload nguyên bản.** Đây là blocker theo tài liệu đã ghi, không phải kiểm tra lại chính sách nhà cung cấp hôm bàn giao. docs/HUONG_DAN_HOSTING_MIEN_PHI.md dẫn giới hạn JS1MB trong khi OCR core gần4MB, cùng hạn chế đặt source ngoài htdocs. Cần xác minh lại trên tài khoản/nguồn nhà cung cấp trước quyết định. Không đưa .env/vendor/storage ra public hoặc gỡ constraint để lách.

1. Kiểm PHP thực đáp ứng composer.lock/PHP8.3+, extensions PDO MySQL, mbstring, OpenSSL, ZIP AES/libzip nếu cần vận hành, GD/JPEG, fileinfo, DOM/XML/XMLReader, cURL; Composer check-platform-reqs trên môi trường tương thích. Kiểm quota/file/inode/timeout và file OCR sau upload không bị xóa.
2. Chốt phương án document root/public/source private được bảo vệ và tương thích OCR hợp lệ; nếu host không đáp ứng thì dừng, không gọi bản này đã hỗ trợ InfinityFree. Tắt module OCR/chia bundle nếu sau này chọn phải là task riêng được duyệt, chưa làm.
3. Tạo bản clone/build và DB demo mới, dữ liệu giả; schema đúng InnoDB, FKghép/CHECK/unique đủ, không MyISAM. Thử MySQL/MariaDB theo version thực. Không upload DB gia đình hoặc credential trong hội thoại.
4. Đồng bộ backend/frontend/migration000031; review/commit riêng ProfileForm nếu cần mang theo. Làm gói sạch có vendor production+dist/ocr, không env local/.local/SQL/log/session/tests/node_modules. Không dùng ZIPx10 cũ.
5. HTTPS hợp lệ, rewrite API/SPA/static đúng, cookieSecure/HttpOnly/SameSite/Sanctum cùng origin, CSRF/login/logout/forcepassword/Back/PWAupdate qua HTTPS. File thiếu không trả index.html giả, dotfiles/storage/backup truy cập bị chặn.
6. Chạy hồi quy trên demo riêng, nhất là chéo family/viewer/revoke/duplicate/admin hierarchy/reset/revision/first-password/delegatedhousehold/username/emailnull; bé editor/share/revoke, trả góp batch/undated, private avatar/file/export. Chốt UAT Android/iPhone với2tài khoản giả.
7. Diễn tập restore/rollback staging có bảo toàn APP_KEY/privatefiles/consent và module mới000030–31, backup ngoài host+retention/quota giám sát. Tool restore tự động hiện chỉ local; không tự bỏ guard để chạy host.
8. Giữ PUSH_ENABLED=false/AUTOMATION_ENABLED=false, không bật Cron/Push/email thật; muốn thử gửi thật cần phạm vi cho phép riêng. Không dựa free hosting có cron/worker.
9. Chỉ ghi đạt sau bằng chứng trên tài khoản thật; M8 tổng thể còn mở cho đến khi nghiệm thu UAT/vận hành.

## 10. Tài liệu tra cứu

- IMPLEMENTATION_STATUS.md: lịch sử và snapshot hiện hành; PROJECT_PLAN.md: kế hoạch gốc.
- AGENTS.md: quy tắc bắt buộc; DESIGN_SYSTEM.md: giao diện mới; DATABASE_DESIGN.md: ERD/quyền.
- docs/API.md, SECURITY.md, ARCHITECTURE.md: API/kiến trúc/bảo mật.
- docs/USER_IDENTITY.md, FAMILY_ACCOUNTS.md, ACCOUNT_PROFILES.md, CHILDREN.md, INSTALLMENTS.md, VEHICLES.md: nghiệp vụ mới.
- docs/CALENDAR.md, ALMANAC.md, RECEIPTS.md: nguồn lịch/nội dung/license/OCR.
- DEPLOYMENT.md, docs/HUONG_DAN_HOSTING_MIEN_PHI.md, BACKUP_RESTORE.md, M8_LOCAL_REPORT.md, UAT.md: triển khai/kiểm chứng.
- docs/HUONG_DAN_SU_DUNG.md: sử dụng; .local chỉ lưu private artifact theo quyền hiện có, không đọc/in mật khẩu hay đưa lên Git.

## Tử vi: hiển thị dữ liệu tra cứu năm · 17/12/2026
- ZodiacView hiện có thẻ Can Chi, nạp âm năm xem và quan hệ địa chi với tuổi đang tra; đây là thông tin lịch/quy ước dân gian, không phải dự báo. Liên kết VietNamNet 2026 vẫn là nguồn ngoài, không sao chép nội dung.
- Không chạy kiểm thử/lint/build theo yêu cầu người dùng. Người dùng cần tự kiểm tra các lựa chọn con giáp/năm sinh và màn hình trên thiết bị của họ.
- Chưa có dữ liệu luận giải bốn lĩnh vực được cấp quyền để phát hành trong ứng dụng. Tham khảo docs/ALMANAC.md và mục tương ứng mới nhất trong IMPLEMENTATION_STATUS.md.

## Xem ngày: tờ lịch và nhắc sóc vọng · 17/12/2026
- Xem ngày mặc định hiện tờ lịch theo ảnh tham khảo; nút “Xem giao diện cũ”/“Xem tờ lịch” chuyển đổi bố cục. Dữ liệu lịch không đổi thuật toán.
- Nhắc mùng 1/rằm bật sẵn trước 3 ngày; có thể tắt hoặc chỉnh 0–30 ngày. Setting lưu riêng theo tài khoản trong localStorage của thiết bị. Trong khoảng nhắc, Trang chủ hiện nhắc mua đồ thắp hương. Chỉ hiện khi app mở; không gửi Push/Cron, không tạo sự kiện.
- File: `frontend/src/calendar/almanac/DayView.vue`, `frontend/src/calendar/lunarObservances.ts`, `frontend/src/calendar/almanac/almanac.css`, `frontend/src/calendar/CalendarShell.vue`, docs/CALENDAR.md, docs/ALMANAC.md, DESIGN_SYSTEM.md, IMPLEMENTATION_STATUS.md.
- Không chạy test hoặc lint theo yêu cầu người dùng. Sau phản hồi chưa thấy trên app, chạy `npm.cmd run build`: thành công 9,51 giây; chunk chính 558,77KB có cảnh báo >500KB. Chưa kiểm thử tương tác, tháng nhuận hay thiết bị; cần tải lại app/PWA và người dùng review/test thủ công. Không phát production.

## Đổi không gian: trạng thái loading · 17/12/2026
- CalendarShell bật lớp phủ loading mang tên không gian khi đang đổi và nạp `/me`/quyền; bỏ qua thao tác chọn lại không gian đang hoạt động. Bản VOverlay đầu hiển thị sai vị trí/màu; đã sửa thành fixed overlay căn giữa trong shell, theme-aware. Dùng chung web/PWA desktop và mobile.
- Không chạy test hoặc lint. Sau khi sửa giao diện, build thành công (Vite8,14s, PWA62 mục/1788,94KiB), bundle local được cập nhật; cảnh báo chunk chính >500KB còn. Người dùng tự review quá trình chuyển và lỗi mạng; không triển khai production.

## Bé nhà mình: rút gọn giao diện · 17/12/2026
- ChildrenView bỏ hero trùng tiêu đề/tên người dùng, phần giải thích quyền chung và disclaimer dài lặp. Giữ trạng thái chia sẻ/quyền từng hồ sơ, bản ghi và empty state. Thanh tác vụ compact; text các hành động ngắn hơn, aria-label giữ rõ. Desktop dùng cột danh sách hẹp + chi tiết rộng, mobile vẫn xếp dọc.
- Không chạy test/lint. Build thành công (Vite7,87s, PWA62 mục/1788,30KiB); còn cảnh báo chunk >500KB. Người dùng review thủ công trên web/app. Không chỉnh API/schema/quyền hoặc dữ liệu.

## Bé nhà mình: thêm điểm nhấn trực quan · 17/12/2026
- Card hồ sơ có icon nền mềm, ngày sinh/trạng thái, chỉ rộng tối đa360px và hover/selected state. Chi tiết nhận rộng trên desktop, mobile vẫn xếp dọc; bỏ nền/padding thừa ở toolbar.
- Không chạy test/lint. Build thành công (Vite9,33s, PWA62 mục/1790,10KiB); cảnh báo chunk chính >500KB còn. Người dùng review thủ công; không đổi nghiệp vụ/API/dữ liệu.

## Bé nhà mình: share đại gia đình và liên kết tài khoản · 17/12/2026
- Share hồ sơ/nhật ký tới một đại gia đình độc lập với share hộ; chỉ thành viên đúng group đọc. Group view chỉ đọc được khóa ở cả UI và API; không làm lộ share hộ trong DTO group. Thêm link account duy nhất/hồ sơ, tài khoản đó xem tất cả hồ sơ và nhật ký nhưng không sửa; avatar private/no-store, chỉ family reader thấy nếu tài khoản bé bật consent cho đúng group. Người dùng xác nhận mục đích là để bé lớn lên xem lại nội dung bố mẹ ghi.
- Migration `000032` additive; chưa áp dụng DB. Thêm Children vào điều hướng/tiện ích group, cải thiện gap giữa các VSelect và hiển thị avatar.
- Không chạy test/lint/build theo yêu cầu. Chưa UAT, chưa thử migration/API/desktop/Android/iOS. Người dùng tự test/review và commit. Xem `docs/CHILDREN.md`, `DATABASE_DESIGN.md` và đầu IMPLEMENTATION_STATUS.md.
