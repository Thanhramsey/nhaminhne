# Bàn giao Nhà Mình Nè!

## 25/12/2026 · Truyện tranh
- Source: backend/app/Comics (Mobi, Importer, Library), ComicController, routes/comics*.php, frontend/src/reader/Comic*.vue, comics.ts, pageGestures.ts. Tài liệu docs/COMICS.md.
- Thêm truyện: đặt vào backend/books/<bộ>/ rồi `php artisan comics:import`. Hosting: chép storage/app/comics và migrate.
- Còn lại: UAT trên điện thoại thật; nút Back của Android chưa đóng riêng trình đọc; chưa có đọc offline.

## 22/12/2026 · Desktop quản lý Tunnel
- Shortcut Quản lý Nhà Mình Nè ở Desktop OneDrive trỏ .local/manage-fixed-share.ps1 (PowerShellSTA/ẩn console, WinForms). Xem tiến trình/cổng, bật/sửa kết nối, restart xác nhận, mở site; đóng UI không dừng web, không đăng ký auto-start.
- Restart chỉ xử lý named-share agent/gateway/Tunnel qua PID+exe+command+creationtime, không MySQL hoặc process không khớp; refuse khi cổng18865 vẫn bị chiếm. Mutex serialize. Token không đưa vào shortcut và .local ignored.
- Cú pháp/status-only/shortcut nội dung/cửa sổ mở đã kiểm;3trạng thái đang chạy. Không restart/dừng thật hoặc test/lint/ghi DB. Trạng thái local không thay kiểm health Cloudflare/site từ ngoài.

## 22/12/2026 · Admin đổi tên không gian
- Build frontend/PWA đạt150precache, còn cảnh báo chunk>500kB cũ.
- SpaceController::rename và FamilyAccountController::renameHousehold, PATCH name/expected_name≤80. Owner hộ; owner/admin family cho tên family và hộ được liên kết/phê duyệt còn hợp lệ. Transaction/lock/current capability,409 stale-name, no-store/throttle/audit metadata. Không quyền đọc dữ liệu hộ mới hoặc migration/ghi dữ liệu thật.
- Spaces Đổi tên cạnh không gian; FamilyAccounts Quản lý tên các hộ và bút chì, RenameSpaceDialog. Sau lưu load directory + account để shell/sidebar đổi theo. Tài liệu API/FAMILY_ACCOUNTS/DATABASE_DESIGN có phạm vi.
- Typecheck/PHPsyntax đạt; không test/lint/UAT hoặc kiểm chéo tenant/revoke thực tế, không commit.

## 22/12/2026 · Truyện chỉ giữ bản thu
- Build frontend/PWA thành công150precache, còn cảnh báo chunk>500kB cũ.
- Theo yêu cầu mới bỏ Đọc cùng bé/thanh chuyển chế độ và sáu truyện TTS trong catalogue, gỡ chú thích RSS cuối StoryPodcasts. Giữ Truyện hôm nay, tìm kiếm/phân trang, kênh và player. Không đổi backend/DB/quyền hoặc chạy test/lint/UAT.

## 22/12/2026 · Phối chill/thiên nhiên và gợi ý truyện
- usePlayer quản lý thêm lớp Web Audio từ WAV sinh tại máy cho nhạc collectionchill, không decode audio ngoài; bật/tắt/âm lượng riêng và preset/Áp dụng trong ListenPlayer. Pause/hẹn tắt/release/stop/chuyển loại dọn AudioContext; callback cũ kiểm instance trước phát, blob thu hồi khi decode xong. Đổi bài chill giữ opt-in, thu nhỏ giữ nghe. Không tự phát hoặc lưu audio/profile.
- GET kids-stories/{channel} thêm today.date/ngàyVN và3items ổn định ngày+ID từ toàncatalogue, không theo trang/query/cá nhân. StoryPodcasts thẻ Truyện hôm nay, hàng đợi3gợi ý, ẩn lúc tìm; đổi kênh xóa gợi ý cũ. Giữ auth/no-store/cachemetadata công khai30phút.
- Typecheck/PHPsyntax/build150precache đạt, không test/lint/UAT phát thật, còn chunk>500kB. Cần kiểm mix/play/pause/hẹn tắt/đổi bài và khóa màn Android/iOS; nguồn nhạc cũ có lần timeout. docs/API.md và LISTEN_COLLECTIONS.md có quy ước mới. Không đổi dữ liệu thật/commit.

## 22/12/2026 · Kho nghe cho bé mở rộng
- StoryPodcasts.vue và GET /api/v1/kids-stories/{unin|fairytales|vnpodcast}:3RSS tiếng Việt, tìm kiếm/phân trang12tập, mặc định bản thu thay TTS; giữ6truyện tự biên soạn ở Đọc cùng bé. Nguồn cố định/auth/no-store, XML≤3MB/NONET/chặn DOCTYPE/không redirect, enclosure Anchor theo feed, lọc explicit; cache metadata công khai30phút, không lưu audio/DB/Push.
- Động vật4→10tiếng CC0, xe cộ3; chill4→34bản catalogue Incompetech, ru ngủ2→8; tìm/lọc/paging10, hàng đợi theo lọc. Credits nguồn cụ thể và docs/LISTEN_COLLECTIONS.md/CONTENT_SOURCES.md/API.md.
- Typecheck/build PWA thành công150precache; PHP syntax đạt.3RSS/audio mẫu206,6preview tải được. Nhạc Incompetech mới timeout tại máy hiện tại dù catalogue đọc được: chưa nhận phát đủ34bản. Chưa nghe đánh giá bằng tai/UAT Android/iOS; không test/lint/commit/ghi dữ liệu thật. Bước kiểm tiếp: người dùng cập nhật PWA, chọn3kênh và kiểm giọng/seek/hẹn tắt; kiểm lại kết nối MP3 nguồn nhạc nếu lỗi.

## 22/12/2026 · Menu Cho bé và nhạc nền chill
- Nghe & thư giãn thêm tab Cho bé: truyện/ru ngủ/động vật/xe cộ. collections.ts chứa6truyện tự biên soạn,7bản thu CC0 (6tệp mới public/listen/kids, chim Blanket cũ),2track ngủ. Thư giãn có4track instrumental chính chủ incompetech CC BY4.0, phát remote có credits.
- ListeningCollection UI4nhóm/thẻ gọn, usePlayer quản lý story SpeechSynthesis giọngvi, music loop, sound one-shot; seek/hẹn tắt/volume/mini/MediaSession dùng chung, stop/release hủyutterance. Thiếu giọng Việt báo lỗi và có chữ để đọc, không dùng giọng Anh thay thế hay gửi dữ liệu bé.
- TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint/UAT/phát thử thật.4MP3 range206 và6tệp CC0 tải thành công; chưa đánh giá âm thanh bằng tai/khóa màn Android/iOS. docs/LISTEN_COLLECTIONS.md và credits liệt kê nguồn cụ thể.

## 22/12/2026 · QR home mở từ toàn thanh
- PaymentQr header home là button toàn chiều ngang, chevron không còn nút con; chạm/Enter/Space mở dialog, QR trống mở profile. Fade160ms opacity, decode blob trước render và giữ trong bộ nhớ khi mở lại, cleanup khi unmount; vẫn tải sau thao tác người dùng.
- TypeScript/build PWA đạt150precache; còn chunk>500kB. Không test/lint hoặc UAT/đo hiệu năng điện thoại, không đổi API/quyền/tệp thật.

## 22/12/2026 · DNS đã lưu sau re-auth, công khai đang chờ
- iNET cần re-auth riêng khi thay DNS; lần đầu chỉ nhìn trạng thái UI tạm nên báo thành công sớm. Người dùng đã xác thực và lưu; reload trang xác nhận kinsley/kolton Cloudflare persisted. Đã nhấn Check nameservers now; DNS công khai vẫn NS cũ/không A, HTTPS chưa resolve lúc kiểm.
- MySQL đã dừng trong khi gateway/tunnel vẫn chạy; .local/start-fixed-share.ps1 khởi động lại, database health200. Không sửa DB/dữ liệu thật. Chờ DNS rồi kiểm HTTPS, /me401 chưa cookie, CSRF204; chưa nghiệm thu đăng nhập/PWA qua tên miền.

## 22/12/2026 · Chặn QR bị xám
- Vùng xám có trong fileprivate đã lưu (chỉ kiểm pixel, không đọc QR/nội dung tài khoản); không phải CSS. Frontend paymentQrImage decode bằng browser, chuyển PNG cùng kích thước trước gửi; backend chặn mọi warning decode thay vì nhận ảnh GD trả về một phần. Không khôi phục/sửa ảnh thật đã mất vùng, người dùng cần đổi lại ảnh gốc.
- PHP syntax, TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint/upload thật/UAT điện thoại. Giữ quyền/version/CSRF/no-store và không log ảnh/payload.

## 22/12/2026 · Màn khởi động gọn
- Home.vue dùng SessionSplash.vue thay progress ngang khi restoring, logo/tên/ba chấm đặt giữa màn hình, không lặp header đăng nhập. Không thay auth/network hoặc thêm thời gian chờ. Safe-area/visible viewport/reduced-motion hỗ trợ.
- TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint/UAT thiết bị hoặc đăng nhập thật.

## 22/12/2026 · QR chuyển khoản cá nhân
- Account/ProfileForm thêm PaymentQr editor; HomeLayout có paymentQr mặc định ẩn, bật trong Tùy chỉnh. Trang chủ chỉ tải ảnh khi chạm mở, dialog ảnh đầy đủ/tải PNG; không có QR công khai hay chia sẻ sang gia đình. Bố cục/tùy chọn chỉ lưu key, ảnh qua blob trong memory và revoke.
- Migration000053 đã áp dụng local: users.payment_qr_path nullable + payment_qr_version0 hidden. API self-only /me/payment-qr metadata/POST/DELETE + /image, no-store, lock/version, PNG re-encode5MiB64–3072px, cleanup rollback/commit. Không đọc nội dung QR hoặc chuyển tiền. Không log ảnh/path/payload.
- PHP syntax, TypeScript/build PWA đạt150precache; warning chunk>500kB. Không test/lint/upload thật/UAT điện thoại hoặc gửi Push. Hướng dẫn: Thông tin tài khoản tải ảnh → Trang chủ/Tùy chỉnh bật QR nhận tiền.

## 22/12/2026 · Trả góp gom thanh điều khiển
- InstallmentsView dùng slot toolbar-start mới của RecordView để số khoản/chọn nhiều/đổi thẻ-list cùng hàng. Mobile icon44px, số lượng X/Y khoản; chọn tất cả chuyển xuống thanh batch. Module khác không truyền slot giữ toolbar cũ.
- TypeScript/build PWA đạt150precache, cảnh báo chunk>500kB còn. Không test/lint/ghi dữ liệu thật; chưa UAT điện thoại. Không đổi API hoặc logic tài chính.

## 22/12/2026 · Named tunnel / đang chờ DNS tên miền
- Người dùng xác nhận đổi nameserver iNET sang Cloudflare và tạo kết nối cố định. Tunnel nhaminhne-office Healthy; published route tên miền đã tạo CNAME, trỏ loopback18865. Giữ Quick Tunnel18765 hiện hành song song.
- Runtime private ở .local/named-share.cjs và .local/named-share-state.json; chạy lại bằng .local/start-fixed-share.ps1 sau khi tắt máy, không tự khởi động Windows. Token-file chỉ trong .local ignore, không log/in/commit. Env APP_URL/Sanctum/secure cookie chỉ riêng gateway mới.
- /up local đúng Host200; DNS công khai còn nameserver cũ và browser ERR_NAME_NOT_RESOLVED lúc kiểm. Bước kế: đợi DNS, kiểm HTTPS /, /up, /me401 và CSRF204 rồi để người dùng đăng nhập/cài PWA từ tên miền. Không tuyên bố đăng nhập hay điện thoại đã đạt, không gửi Push thay người dùng.

## 22/12/2026 · Form Thu chi hiện JSON
- BookEditor sửa shadow tên space: object activeSpace chỉ dùng mediaBase, template hiện props.space (nhãn có sẵn). Không phải JSON lưu vào giao dịch, không cần sửa dữ liệu.
- TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint hoặc ghi giao dịch thật, chưa UAT điện thoại.

## 22/12/2026 · Kết nối HTTPS đã khôi phục
- MySQL/Laravel8000/Vite5173/gateway18765 và Quick Tunnel mới đang chạy. URL hiện tại trong .local/live-share-state.json (không chép vào Git); dùng .local/recover-services.cjs nếu cần mở lại dịch vụ đang dừng, không tự tạo nhiều tunnel.
- Link cũ NXDOMAIN, PWA trên origin cũ không chuyển URL tự động; người dùng cần mở link mới/đăng nhập lại và cài lại shortcut nếu cần. DB/password không reset. HTTP root/up200, me401 không cookie, csrf-cookie204 qua HTTPS đã đạt; chưa xác minh đăng nhập/thiết bị thật.
- Chỉ sửa helper private vận hành và tài liệu; không thay .env/source app/DB, không test/lint/Push/production. Máy local/mạng cần tiếp tục chạy; không cam kết uptime của link tạm.

## 22/12/2026 · Bỏ Thêm/Xuất JSON trên trả góp
- Đóng hồ sơ màu đỏ cùng hàng thao tác thẻ/list, bỏ mục xổ Thêm và nút Xuất JSON. Mở lại/xóa lịch sử giữ quy trình/quyền cũ, không tự đóng/xóa dữ liệu.
- InstallmentsView dùng RecordLifecycle inline/hide-export/state-color=error; Sổ nợ mặc định giữ nguyên. TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint/UAT thiết bị.

## 22/12/2026 · Lịch kỳ mobile bị ép chữ
- InstallmentsView tách schedule-item khỏi class period-row cũ, checkbox có wrapper/ô riêng, nội dung grid-column2 và tiền cùng hàng tiêu đề; ngày sao kê/hạn tách span nowrap, không đè tiền. Bỏ CSS inputcheckbox gây can thiệp Vuetify. Không đổi nghiệp vụ/ngày/tiền/DB.
- TypeScript/build PWA đạt150precache; còn cảnh báo chunk>500kB, không test/lint/UAT điện thoại. Kiểm thủ công tiếp ở mobile: bố cục dòng, tích/bỏ/chọn nhiều và ngày sao kê/hạn.

## 22/12/2026 · Chu kỳ sao kê trả góp đã chốt
- Kỳ11/2026→sao kê21/12/2026→hạn15/01/2027; từ16/1 mới quá hạn nếu chưa có payment. InstallmentCycle derive, không sửa ngày lịch/paid_on DB. UI tháng theo dõi là tháng sao kê (12lấy kỳ11); GETlist/detail gửi cycle=statement21_due15. API cũ không cycle giữ hành vi gốc.
- Hiện tháng kỳ/sao kê/hạn rõ; card/batch/xác nhận và tìm kiếm dùng metadata mới. Summary kỳ khác actual theo paid_on tháng chọn, undated giữ riêng. Không đổi quyền/tiền/ghi/batch/version/UUID hoặc tạo migration. Mục đang chờ hạn bên dưới là lịch sử và không còn áp dụng.
- PHP syntax/TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB. Không test/lint/đổi dữ liệu thật/UAT thiết bị hoặc hồi quy tài chính/commit/production. docs/INSTALLMENTS.md.

## 22/12/2026 · Trả góp gọn hơn / đang chờ chốt hạn
- InstallmentsView: bộ lọc/tổng quan VExpandTransition mặc định đóng, Thêm khoản ở đầu. Dialog kỳ compact3cột, summary2cột/tiến độ, lịch sử đóng mặc định thu gọn, bỏ pagination trùng. Chỉ ẩn câu hệ thống nhập sheet bằng visibleNote, giữ dữ liệu/paid_onNULL và quyền/version/batch/linkThuChi.
- Chưa đổi logic quá hạn: user nói tháng12đóng kỳ11 nhưng chưa rõ hạn chót. Câu hỏi async đang chờ (cùng ngày tháng sau/cuối tháng sau/chỉ hiện Chưa đóng). Không tự sửa due_on hoặc ngày thanh toán lịch sử.
- TypeScript/build PWA đạt150precache; còn cảnh báo chunk>500kB. Không test/lint/UAT thiết bị/commit/production. Thay đổi hiện chỉ frontend và tài liệu.

## 22/12/2026 · Sửa bố cục Đếm ngược mobile
- CountdownView gom Tìm/Làm mới cùng hàng, chuyển Thêm mốc ra bộ lọc để mobile không mất nút do hero ẩn. Bỏ hướng dẫn, thẻ có số ngày trong ô màu trái và tên/ngày phải, nguồn ở chân, icon sửa/xóa phải.
- Thay CSS chồng cũ bằng class riêng để tránh UtilityToolbar/RecordView ghi đè; API/nghiệp vụ/phân trang giữ nguyên. TypeScript/build PWA đạt150precache, còn cảnh báo chunk>500kB; không test/lint/UAT thiết bị.

## 22/12/2026 · Góc chia sẻ media / Đếm ngược
- Góc chia sẻ → Viết/Sửa bài → Thư viện chọn ảnh/video, hoặc Chụp ảnh; đăng chỉ tệp cũng được.6tệp/bài, video100MiB MP4/WebM/MOV; private theo quyền bài, gallery/download. Migration000052 local đã áp dụng; source PostMedia, PostMediaEditor, FamilyPostController/FamilyPosts.
- Đếm ngược tự hiện mốc có quyền từ lịch hộ/family, sinh nhật gia phả/hồ sơ bé chia sẻ hộ, ngày giỗ đã nhập và ngày lễ trong366ngày. Không tạo bản sao/Push; mốc auto sửa tại nguồn. Giao diện thẻ/danh sách gọn, filter nguồn/nhóm/thời điểm,12dòng/trang. Source AutomaticCountdowns/CountdownController/CountdownView, không schema countdown mới.
- PHP syntax/route-list/TypeScript/build cuối đạt150precache; sinh nhật/ngày giỗ liên kết event dùng nguồn lịch tương ứng để tránh nhân đôi. Không test/lint/upload thật hoặc đăng bài thay người dùng; chưa UAT thiết bị/codec/quyền chéo scope/rollback/quota/âm nhuận. Còn cảnh báo chunk>500kB. Không production/commit. docs/FAMILY_POSTS.md và docs/COUNTDOWNS.md có giới hạn/cách kiểm tiếp.

## 21/12/2026 · Video đính kèm Thu chi
- Tạo/sửa giao dịch → Ảnh/video đính kèm → Thư viện, chọn ảnh hoặc video rồi Lưu. Tổng6tệp; video MP4/WebM/MOV100MiB/tệp, tải từng đoạn và có Dừng tải. Camera vẫn chụp ảnh. Xem/tải lại qua gallery riêng tư, không sao chép khi nhân bản/định kỳ.
- Migration000051 local đã chạy, PHP syntax/route-list/TypeScript/build PWA đạt; còn cảnh báo chunk>500kB. Chưa upload dữ liệu thật hoặc UAT thiết bị/hồi quy; không test/lint. Kiểm thủ công tiếp: tạo/sửa/gỡ/video seek-download, ngắt mạng rồi tiếp tục, viewer/cross-Book, codec iOS/Android và quota hosting.
- Không đổi kiến trúc/production/commit. Chi tiết docs/FINANCE_PHOTOS.md; video giữ metadata gốc, không có transcoder.

## 21/12/2026 · Cầu thủ đúng đội Arsenal–MU
- FootballFeed trước đây coi wrapper team đầu là home, trong khi nguồn đặt cả hai đội trong một wrapper. Sửa đọc team-content theo team-head và đối chiếu tên với feed, không phân đội theo index wrapper hoặc tên cầu thủ.
- Cache detail.v3 tránh bản v2 sai. Đóng/mở chi tiết để lấy mới. Diagnostic nguồn thật trả11/11, Fernandes ở away, Raya ở home, không có Fernandes ở home. PHP syntax đạt; không test/lint hoặc UAT thiết bị. Backend-only, không build FE/schema mới.

## 20/12/2026 · Bố cục cầu thủ
- FootballBoard: desktop hai cột cạnh nhau, mobile nút chuyển đội ở trên danh sách, đổi đội về đầu vùng cuộn. Logo/tên đội rõ, số áo tách riêng; dialog tối đa760px ở tab Cầu thủ.
- TypeScript/build PWA đạt, còn cảnh báo chunk trên500kB. Không API/schema mới, không test/lint hoặc UAT thiết bị.

## 20/12/2026 · Bóng đá có trận đang diễn ra
- Results nhận live/phút/HT và FT/AET/PEN, live lên đầu và có nhãn. Trước đây status phút bị loại ở cả Kết quả/Lịch. Provider công khai đã nhận Arsenal–MU live sau sửa. Fixtures giữ tương lai để scheduler không nhận trận đã bắt đầu.
- Results cache30giây, UI refresh mỗi60giây khi đang xem, không đóng detail đang mở hoặc reset limit Xem thêm. Không realtime/bảo đảm tỷ số tức thì. docs/FOOTBALL.md.
- Không API/DB mới, không test/lint/Push hoặc UAT điện thoại. PHP syntax/diagnostic nguồn đã đạt; sửa lỗi TS old-value undefined của watcher immediate, TypeScript/build PWA cuối thành công. Còn cảnh báo chunk>500kB.

## 20/12/2026 · Nhận diện thương hiệu v2
- Master frontend/public/brand-v2.svg, BrandMark.vue dùng tại đăng nhập/sidebar/mobile. Logo gia đình dưới mái nhà, nền ngọc/kem/vàng/tim san hô; logo cố định độc lập màu UI tài khoản.
- npm run prepare:icons (đã có Resvg) sinh PNG/faviconICO/badge/maskable, build chạy tự động. index/manifest/sw chuyển URL v2, precache SVG/ICO; giữ asset cũ. Không thêm dependency hoặc gửi Push.
- Đã xem PNG512 render local, TypeScript/build PWA cuối đạt149precache(~5.05MiB), cảnh báo chunk>500kB còn. Không test/lint/gửi thử; chưa nghiệm thu icon OS thật, iPhone shortcut cũ có thể cần thêm lại app. docs/BRAND_ICONS.md.

## 20/12/2026 · Truy cập nhanh lấy đủ Tiện ích
- Trang chủ → bánh răng Truy cập nhanh: có mọi mục utilityCatalog đúng scope, ô tìm không dấu, chọn4–6 và sắp thứ tự. Giữ lựa chọn cũ; tools cũ đổi nhãn Tiện ích, convert mới mở dialog đổi âm dương.
- CalendarShell mở trực tiếp DailyTools/StoryReader/LifeTips/FineLookup; Nghe phát event tới player chung. FineLookup v-model optional không đổi luồng từ hub. Điều hướng/Back đổi tab đóng các modal này.
- TypeScript/build PWA cuối thành công; còn cảnh báo chunk trên 500 kB. Không API/DB mới hoặc test/lint/UAT thiết bị.

## 20/12/2026 · Chụp ảnh và đính kèm Thu chi
- Nhật ký bé: Chụp ảnh → file vào queue cũ → Lưu nhật ký để tải. Thu chi tạo/sửa có Chụp ảnh/Thư viện, xem trước/gỡ, tối đa6 ảnh, lưu cùng giao dịch; list có thumbnail và lightbox/zoom/tải. Nhân bản/định kỳ không sao chép ảnh.
- Migration000050 đã áp dụng riêng local, tạo finance_transaction_photos trống. Quyền Book/creator/version/UUID, private JPEG/no-store, không trả path. Filesystem cleanup theo rollback/commit, xem docs/FINANCE_PHOTOS.md.
- Camera native mobile hoặc webcam desktop có secure context, không mở khi chưa chạm, không audio; giữ tắt track lúc đóng/rời. Backend headers camera=(self) đã có nên không thay.
- PHP syntax/route:list/TypeScript/build đã đạt; không test/lint hoặc dùng ảnh/camera thật, chưa nghiệm thu thiết bị/quyền chéo tenant. Không commit/deploy.

## 20/12/2026 · Gom Bản tin, bỏ Góc3D ở Trang chủ
- Bản tin hôm nay thay bản tin sáng + khối Cần nhớ/30ngày/mùng1-rằm/sinh nhật. Thu gọn mặc định, số lượng hiện ở header; giữ thao tác và nhãn nguồn. BirthdayCard thêm embedded/count, luồng ở Thông báo không đổi.
- HomeLayout migrate keys agenda/lunar/birthdays thành brief, giữ ẩn/thứ tự các khối còn lại; xóa relax khỏi cấu hình. Không còn import/cảnh3D ở Home, vẫn có Nghe & thư giãn.
- Thu chi/Thời tiết/lịch/lối tắt/kỷ niệm riêng. TypeScript/build PWA cuối thành công, cảnh báo chunk trên 500 kB còn. Không API/schema mới, không chạy test/lint hoặc thử thiết bị.

## 20/12/2026 · Home Thu chi / thu gọn / 3D
- Tùy chỉnh Trang chủ có Thu chi hôm nay (chỉ personal/hộ), Góc bình yên 3D; giữ thứ tự/ẩn cũ. Các khối Cần nhớ,30ngày,Thời tiết và hai khối mới mặc định thu gọn. Cần nhớ/30ngày có số lượng, mở ra vẫn thao tác/xem thêm đủ.
- GET finance/{scope}/{space}/home-summary chỉ Book hiện hành đã bật, sáu tổng VND chuỗi ngàyVN hôm nay/hôm qua/đầu tháng; không tự ghi recurring, loại chuyển ví. HomeFinance chỉ fetch khi mở, không cache nội dung. AGENTS/docs/HOME_FINANCE.md ghi ngoại lệ home hiện tiền có chủ đích.
- 3D dùng lại RelaxScene, tải khi mở, giữ dừng/dispose và reduced-motion. Không mở tài chính đại gia đình. Không schema/migration/dependency mới. PHP syntax/TypeScript đạt; không test/lint hoặc UAT thiết bị.
- Route:list và build PWA cuối thành công, cảnh báo chunk trên 500 kB còn.

## 20/12/2026 · Đồng bộ màu chủ đạo còn sót
- appearance.ts đưa tokens lên document cho overlay và thêm brand-light/account-soft. Các banner/sidebar/Xem ngày/đọc tiếp/player/progress/nhật ký/thiết bị đổi từ mã xanh cố định sang palette hiện tại. Icon hub nhóm chính và biểu đồ chi chuỗi đầu theo màu tài khoản.
- Còn màu xanh có chủ đích cho trạng thái thu/đã hoàn thành, tranh/bìa sách/scene, màu phân loại dữ liệu và PDF. Không schema/API mới, không test/lint hoặc UAT thiết bị.
- TypeScript và build PWA cuối thành công, cảnh báo chunk trên 500 kB còn.

## 20/12/2026 · Cài đặt tài khoản xổ xuống
- Menu avatar có Thông báo trên thiết bị/Cài ứng dụng/Kiểm tra ứng dụng, cùng Giao diện tối/Màu giao diện/Hiệu ứng/Đổi mật khẩu. Menu cuộn được trên màn thấp/bàn phím.
- DevicePreferences tái dùng luồng bật/tắt hiện có, không xin quyền khi mở; cài app có hướng dẫn riêng. Màn Thông báo chỉ còn icon cài đặt, không lặp toàn bộ khối thiết lập. Nội dung Push theo lựa chọn hiển thị chi tiết, còn OS quản lý preview khóa.
- Không thay backend/schema, không gửi thử hoặc chạy test/lint, chưa UAT thiết bị. File chính UserMenu, DevicePreferences, CalendarShell, NoticePanel, DeviceSettings.
- TypeScript và build PWA đạt; cảnh báo chunk trên 500 kB vẫn còn.

## 20/12/2026 · Màu chủ đạo tài khoản
- Ảnh đại diện → Màu giao diện. 6 lựa chọn, xem trước/lưu/hủy/mặc định; lưu server cho auth qua /me/appearance, thiết bị khác tải /me để nhận. Giao diện tối vẫn theo thiết bị như trước.
- Migration000049 đã chạy riêng local, không seed/reset. appearance.ts/AppearanceSettings.vue, Home/UserMenu và các CSS điểm nhấn dùng theme; thu/chi/lỗi/cảnh báo giữ nghĩa. Không đổi logo/manifest theo người dùng.
- PHP syntax, route:list, TypeScript/build PWA cuối đạt; cảnh báo chunk trên 500 kB còn. Không test/lint hoặc UAT thiết bị; docs/APPEARANCE.md.

## 20/12/2026 · Nút icon mobile
- CompactAction.vue và HomeLayout.vue dùng VIcon trực tiếp thay phụ thuộc icon mặc định của VBtn bị default slot rỗng ghi đè. Đây là nguyên nhân nút trắng sau tối ưu. Giữ tên desktop và nhãn trợ năng.
- Không chạy test/lint hoặc xác nhận giao diện thiết bị; người dùng kiểm lại các nút tìm/làm mới/PDF/yêu thích/tùy chỉnh Trang chủ.
- TypeScript và build PWA thành công; còn cảnh báo chunk trên 500 kB.

## 20/12/2026 · Mobile/PWA gọn hơn
- CompactAction.vue/compactIcons.ts dùng chung icon tìm, làm mới, PDF và yêu thích trên mobile; tên desktop còn giữ, có aria-label/title và 44px vùng chạm. Áp dụng qua HistoryControls và các view tiện ích/Thu chi. Giữ chữ cho thêm mới, lưu, xác nhận.
- Trang chủ mặc định ưu tiên agenda; tùy chỉnh người dùng đã lưu vẫn giữ. Bản tin bỏ danh sách sự kiện trùng, thu gọn mặc định mobile. Lời nhắc/sắp tới hiện 3 mục đầu, có xem thêm và thu gọn; không loại bản ghi hay chức năng. Hiệu ứng nhẹ và reduced-motion trong shell.css.
- Chưa nghiệm thu thiết bị thực tế, không chạy test/lint. Cần người dùng review Trang chủ với bố cục tùy chỉnh hiện có và toolbar từng tiện ích.
- TypeScript/build PWA cuối thành công; còn cảnh báo chunk trên 500 kB.

## 20/12/2026 · Sửa tràn mobile Thu chi / nhật ký bé
- BookView.vue cố định ghi chú vào cột nội dung và cho xuống dòng kể cả chuỗi không có khoảng trắng. ChildrenView.vue dùng chung khung preview 150px cho ảnh/video trong form sửa, chặn kích thước video gốc kéo rộng dialog.
- TypeScript/build PWA đạt, còn cảnh báo chunk trên 500 kB. Không chạy test/lint hoặc dùng tệp/dữ liệu thật để thử; cần người dùng kiểm lại trên mobile.

## 20/12/2026 · Giọng nói một chạm
- Thu chi/Ghi nhanh có icon micro, chạm bắt đầu nghe ngay, tự dừng khi trình duyệt báo hết câu/kết quả cuối; vẫn có Dừng chủ động và đóng hủy. Xem lại rồi Điền vào giao dịch, không tự lưu.
- VoiceEntry.vue giữ lỗi quyền/mạng, fallback micro bàn phím và chờ kết quả cuối; khả năng tự phát hiện im lặng tùy dịch vụ nhận dạng. Chưa nghiệm thu điện thoại, không chạy test/lint.
- TypeScript và build PWA đạt, cảnh báo chunk trên 500 kB vẫn còn.

## 20/12/2026 · Mobile thêm Thu chi
- Thanh menu dưới đổi Thêm nhanh thành Thêm thu chi. Bấm chuyển sang finance và mở form một lần sau khi tải sổ; thiếu ví/sổ chưa bật có hướng dẫn. Trong đại gia đình hoặc viewer nút không khả dụng, cần chọn cá nhân/hộ có quyền ghi.
- File: SideNavigation.vue, CalendarShell.vue, BookView.vue. Giữ nút Thêm sự kiện trên Trang chủ, giữ URL/history của màn Thu chi. Không chạy test/lint hoặc nghiệm thu thiết bị.
- TypeScript/build PWA thành công; còn cảnh báo chunk trên 500 kB.

## 20/12/2026 · Hiếu hỉ là danh mục Thu chi
- Người dùng hủy module sổ hiếu hỉ riêng. Chỉ dùng danh mục chi Hiếu hỉ và bộ lọc danh mục + ghi chú trong khoảng ngày. Không tự tạo/sao chép giao dịch hoặc đổi dữ liệu cũ.
- Migration 000048 đã chạy riêng local, bổ sung danh mục còn thiếu; danh mục đã ẩn giữ nguyên, chủ sổ có thể khôi phục qua quản lý danh mục. Không đổi schema. Down giữ dữ liệu danh mục.
- BookView.vue, ledger.ts, Report.php áp dụng bộ lọc cho danh sách 20 dòng/trang, tổng quan và export. Ví/ngân sách vẫn toàn sổ. Giữ quyền Book và export chỉ owner. Không chạy test/lint hoặc nghiệm thu điện thoại.
- PHP syntax, TypeScript và build PWA thành công; Vite còn cảnh báo chunk trên 500 kB. Người dùng tự review/kiểm thử trước commit.

## 20/12/2026 · Nguồn giá mới và 9 công cụ tính
- Sửa bảng/biểu đồ giá bằng API same-origin market/{product}, auth/no-store. DuLieu.dev đang 503. Vang.today có lịch sử SJC 30 ngày, Giacaphe hiện 3 tỉnh/21 mốc, Webgia có đủ 6 loại xăng/2 vùng. Đắk Lắk thiếu giá dạng văn bản, lịch sử xăng nguồn không khả dụng. Không tạo dữ liệu giả, phạm vi thật thể hiện trên chart.
- Cache công khai server và memory client, có trạng thái dữ liệu cũ. Quan sát xăng được giữ trong cache, có thể mất khi clear cache. docs/MARKET_DATA.md ghi rõ giới hạn.
- Calculators.vue mới chia nhóm bảo hiểm/tiền bạc/đời sống, có 9 công cụ. BHTN áp dụng mốc lương vùng 2026. BHXH một lần cần nhập bình quân đã điều chỉnh, dưới 12 tháng cần tổng phần đã đóng đúng quỹ. Chưa tính hồ sơ đủ điều kiện hoặc hỗn hợp tự nguyện. docs/CALCULATORS.md và benefits.ts chứa công thức/nguồn.
- Chưa chạy test/lint hoặc kiểm UI thiết bị, không sửa DB. Cần người dùng review theo yêu cầu hiện hành.
- PHP syntax, TypeScript và build PWA cuối đã đạt, Vite còn cảnh báo chunk trên 500 kB.

## 20/12/2026 · Thư giãn 3D, nguồn truyện/món ăn
- Tab Thư giãn có cảnh Three.js tải động, ba màu cảnh, vuốt đổi góc, mở rộng/tắt, lưu tùy chọn. Hình học thủ tục, không texture/model ngoài. Có dừng ngoài vùng nhìn, reduced-motion và dispose. Chưa đo/kiểm thiết bị thật.
- Sửa nguyên nhân mất công thức khi Wiki lỗi. Thêm nguồn Vietnamese Food API 69 mục tiếng Việt, ghi công/license và hiện từng nguồn khi xong. Có nút làm mới catalogue. Mẹo vặt cũng xem được đủ các bước.
- Thêm 21 đầu sách Khu đọc mở qua TXT nguồn, không phụ thuộc MediaWiki. Có bộ lọc Khu đọc mở. Chưa đọc/đối chiếu mọi cuốn; ba bản TXT mẫu truy cập thành công.
- File mới chính gồm listen/RelaxScene.vue, RelaxSceneCanvas.vue, reader/openBooks.ts, docs/CONTENT_SOURCES.md và public/licenses. Three.js/@types 0.187.0 đã khóa phiên bản. Giữ không chạy test/lint hoặc phát âm thanh thay người dùng.
- TypeScript/build PWA cuối đạt, Vite còn cảnh báo chunk trên 500 kB, precache khoảng 4.87 MB. Cần người dùng xác nhận cảnh trên điện thoại thật.

## 20/12/2026 · Nguồn truyện, thực đơn và bài cá nhân
- Đã ẩn Bếp trong điều hướng và URL cũ, giữ dữ liệu. Tiện ích mới Hôm nay ăn gì có thực đơn ba món, đổi món/cách nấu, tìm kiếm/nhóm/phân trang và nguồn Wikibooks tiếng Việt, 12 công thức sẵn khi lỗi mạng.
- Thêm 23 đầu tiểu thuyết vào reader/indexedBooks.ts. Mục lục tải khi mở và nhớ chương. Đã xác minh root ID, API Wikisource giới hạn 429 nên chưa kiểm từng chương mới. Trình đọc có thông báo chờ khi bị giới hạn.
- Người dùng đồng ý mỗi bài chọn nơi chia sẻ. Góc chia sẻ hoạt động ở cả ba không gian qua lựa chọn đại gia đình còn membership. Có bài của tôi, bài từng tác giả, phản hồi, phiên bản/UUID và xóa mềm. Không tích hợp dữ liệu Bé nhà mình hoặc Push. Quyền ở docs/FAMILY_POSTS.md.
- Migration 000047 đã chạy riêng local, chỉ tạo family_posts và family_post_replies. Không tạo bài/fixture, không ghi đè dữ liệu. Chưa chạy test/lint hoặc nghiệm thu quyền chéo nhóm thực tế.
- Three.js mới đánh giá ở docs/THREEJS_REVIEW.md, chưa thêm dependency. Phù hợp nhất với cảnh thư giãn tùy chọn.
- Cú pháp PHP, TypeScript và build PWA cuối thành công, còn cảnh báo chunk trên 500 kB.

## 20/12/2026 · Biểu đồ giá tải từng phần
- daily/priceHistory.ts dùng bộ nhớ giá công khai 10 phút, chia sẻ request đang chạy, tối đa 3 request đồng thời. Tháng/năm lấy tối đa 300 dòng/cửa sổ thay quét hàng chục nghìn dòng. Không đổi nguồn, không cache API trong service worker.
- PriceChart.vue hiện dữ liệu ngay từng đợt và lọc sản phẩm/vùng tại client. Có thông báo thiếu mốc và thử lại. Chưa đo trên điện thoại, vẫn phụ thuộc phản hồi nguồn ngoài.

## 20/12/2026 · Bóng đá ghi bàn và cầu thủ
- Danh sách bỏ dòng nguồn và giờ cập nhật theo ảnh người dùng. Dialog bỏ so sánh BXH, có tab Ghi bàn/Cầu thủ, tên cầu thủ, phút, kiến tạo và đội hình nguồn cung cấp. Route mới GET football/{league}/matches/{match}, không migration.
- Chấm điểm chưa có nguồn truy cập được. Bóng đá 24h chỉ có đội hình, FotMob trả 403. Không hiển thị điểm giả. Chưa kiểm tra điện thoại thật, giữ không chạy test/lint.

## 20/12/2026 · Trình đọc mobile
- Sửa theme.css cho riêng reader-dialog toàn màn hình, không còn nhận max-width/max-height trừ lề 24px của dialog thường. StoryReader.vue giữ thanh tìm kiếm, VSelect thể loại và phân trang ngoài vùng sách cuộn. Thanh đọc dùng icon, hàng chương co trên mobile.
- Cần người dùng xác nhận trên điện thoại thật khi mở bàn phím, đổi trang và đọc truyện nhiều chương. Không chạy test/lint.

## 20/12/2026 · Bảy nâng cấp web/PWA
- Người dùng tự kiểm tra và commit. Ưu tiên thử nói tiếng Việt rồi bấm Dừng (chờ tối đa 5 giây sau khi dừng), mở ảnh đầu tiên trên mobile, đổi chương rồi mở lại và xem hướng dẫn cài trong Mẹo vặt. Typecheck và build đã chạy, chưa chạy test/lint.
- Tủ truyện có bộ lọc Nước ngoài và nhãn kể lại. Kết quả bóng đá tùy dữ liệu Bóng đá 24h. Biểu đồ chỉ lấy mốc thật, nguồn DuLieu.dev hiện có ít năm. SJC bán DOJI trên biểu đồ khác nguồn bảng giá Vang.today. Không cần migration.

## 20/12/2026 · Mở rộng tủ truyện

frontend/src/reader/africanStories.ts chứa siêu dữ liệu 33 truyện tiếng Việt CC BY 3.0 từ [Global African Storybook](https://github.com/global-asp/global-asp/tree/37aa41c3bf929b09adaebbefb763d8c6770ff2bf/vi). library.ts dùng ID âm cho nguồn này, giữ ID dương của Wikisource. Chỉ sử dụng tranh có tên họa sĩ và giấy phép BY trong [GSN Imagebank](https://github.com/global-asp/gsn-imagebank/tree/0df409752c86adc92685816e19e6085c4e4496f1). Nếu thêm truyện phải đối chiếu lại giấy phép từng bộ hình. Tệp truyện và tranh tải trực tiếp khi đọc, cần kết nối GitHub. StoryReader.vue chia tủ truyện thành trang 12 mục, giữ cài đặt và dấu đọc. Khi commit nhớ cả thư mục reader chưa được Git theo dõi.

## 20/12/2026 · Nguồn trực tuyến cho Mẹo vặt

LifeTips.vue trộn mẹo có sẵn với ba kênh RSS qua TipFeedController và công thức từ Wikibooks qua tipSources.ts, WikiRecipe.vue. Xem docs/API.md. Không mất các ID cũ khi lưu thêm bài trực tuyến. Bài báo lưu tiêu đề, mô tả, ngày và liên kết trên thiết bị, công thức trực tuyến cần mạng để mở. Lọc RSS theo chuyên mục và từ khóa nên có thể lẫn bài tham khảo. Khi review lưu ý các file mới và backend/routes/api.php đang có thay đổi khác.

## 20/12/2026 · Tiện ích Mẹo vặt

UtilityHub.vue và utilityCatalog.ts mở daily/LifeTips.vue ở cả ba không gian. Nội dung biên soạn trong daily/tips.ts, cập nhật theo bản build. Giữ ID ổn định khi bổ sung mẹo vì dấu trang lưu theo ID trong nhaminh.tips.v1.<userId> trên từng thiết bị. Người dùng tự kiểm tra lọc, lưu và phân trang trên web/PWA. Lưu ý cả utilityCatalog.ts và hai file daily mới đang ngoài Git.

## 20/12/2026 · Tiện ích Đọc truyện

UtilityHub.vue và utilityCatalog.ts mở frontend/src/reader/StoryReader.vue theo nhu cầu ở cả ba không gian. library.ts lưu ID trang Wikisource tiếng Việt, tải từng truyện/chương qua API công khai khi mở. Để bổ sung truyện cần kiểm tra quyền sử dụng và nội dung đoạn văn ở bản nguồn. Giữ liên kết phiên bản và CC BY-SA 4.0. Không chèn HTML nguồn vào trang hiển thị.

Cài đặt và phần trăm đọc theo trang lưu tại nhaminh.reader.v1.<userId> trên thiết bị. Người dùng tự kiểm tra cuộn, đổi chương, quay lại và chế độ đêm trên PWA. Khi review nhớ các file mới trong reader và utilityCatalog.ts.

## 20/12/2026 · Trang chủ và nhập thu chi

- Trang chủ → Tùy chỉnh. HomeLayout sắp thứ tự và ẩn khối theo user + loại không gian + ID, lưu trên thiết bị. Desktop giữ hai nhóm cột, mobile theo thứ tự chung. Thiết lập lối tắt cũ vẫn riêng.
- CalendarShell tổng hợp lịch hôm nay và nhắc đến hạn theo bộ lọc đang xem, gộp theo event và ngày. Trước 12h Việt Nam tự mở, sau đó thu gọn. WeatherCard cung cấp tóm tắt khi hiện. Không tạo lịch mới hay gửi Push bản tin.
- Thu chi → Ghi nhanh → Nhập bằng giọng nói. VoiceEntry và spokenEntry hỗ trợ một số tiền VND, hôm nay/hôm qua, xem trước rồi điền. Không ghi tự động. Trình duyệt có thể xử lý tiếng nói qua mạng, có ô nhập từ bàn phím. Chỉ cho microphone=(self) trong SecurityHeaders, .htaccess và router tunnel local ngoài Git. Khi đổi hosting cần giữ header này trên trang HTML.
- Người dùng tự thử micro tiếng Việt trên thiết bị, kéo thả và quyền lịch. Chưa test/lint hoặc commit.

## 20/12/2026 · Trang trí Noel và Tết

Avatar → Hiệu ứng lễ hội có xem trước. CalendarShell đặt HolidayEffects trong hàng tiêu đề, HolidayArt.vue vẽ SVG dùng chung cho trang và hộp chọn. Giữ tùy chọn theo tài khoản và lịch tự động. Khi commit nhớ thêm cả hai file Holiday*.vue mới. Cần người dùng xem trên điện thoại, nhất là trang có tên dài.

## 20/12/2026 · Cập nhật PWA qua tunnel

Khi tạo lại .local/share-runtime/router.php nhớ cho phép đuôi mp3 với MIME audio/mpeg. File này nằm ngoài Git. Nếu thiếu, một tệp precache 404 có thể chặn cài cả SW. Kiểm tra cả phản hồi tài nguyên qua tunnel thay vì chỉ đối chiếu tên entry. Bản cũ chỉ kiểm tra lúc khởi động, nên lưu dữ liệu đang nhập và tải lại một lần để nhận bản sửa. Giữ cơ chế chờ xác nhận trước khi tải lại.

## 20/12/2026 · Hiệu ứng lễ hội

- Từ menu ảnh đại diện chọn Hiệu ứng lễ hội. Mặc định bật theo mùa, cho phép tắt hoặc chọn Noel/Tết quanh năm. Ghi nhớ lựa chọn cuối cùng khi tắt và bật lại. Chỉ lưu trên thiết bị theo ID tài khoản, dùng chung các không gian.
- HolidayEffects.vue dùng ngày Việt Nam của CalendarShell, tự cập nhật khi qua ngày hoặc quay lại ứng dụng. Noel từ 01 đến 25/12 dương lịch. Tết từ 23 tháng Chạp đến mùng 10 tháng Giêng âm lịch, loại tháng nhuận. Lớp trang trí không nhận thao tác, ẩn khi in, giảm chuyển động theo thiết bị. Không thêm API hay dữ liệu người dùng lên máy chủ.

## 20/12/2026 · Nhân bản, gợi ý danh mục, podcast và âm thanh

- Thu chi dùng nút sao chép cho người có quyền ghi. Bản mới lấy ngày hôm nay, tắt lặp, không giữ ID, liên kết hay phiên bản giao dịch gốc. Nếu ví/danh mục ngừng dùng phải chọn lại. Ghi mới khoản chi tự chọn theo từ khóa tiếng Việt và danh mục hiện hành. Ưu tiên người dùng chọn tay. Khi sửa hoặc nhân bản chỉ đề nghị nếu đổi ghi chú.
- Podcast mặc định VnExpress Hôm nay. Xem docs/API.md cho 5 kênh RSS mới. Kho VOA và truyện vẫn truy cập được. Đưa cả backend và frontend khi cập nhật. Chưa xác minh khả năng phát các chuyển hướng M4A trên iPhone.
- Bộ trộn 13 tiếng, 4 bản phối. Đưa đủ 8 MP3 cùng CREDITS.md trong frontend/src/listen/sounds khi commit. Vite PWA nạp trước bản thu tĩnh, không cache API và podcast. Cần người dùng kiểm tra chọn tay, chuyển ví, ví ẩn, lọc theo hộ và nghe trên điện thoại.

## 19/12/2026 · Đăng kiểm và lãi suất tiết kiệm

- Tiện ích → Đăng kiểm hoặc Xe cộ → Tra đăng kiểm nhúng https://gcndangkiem.vr.org.vn/ khi mở. Người dùng nhập bên cổng Cục Đăng kiểm và hoàn thành CAPTCHA. Nếu thiết bị chặn khung hoặc kết quả, dùng liên kết mở riêng. Không đọc kết quả, không chuyển sẵn biển số, không cập nhật hạn tự động.
- Tiện ích → Lãi suất ngân hàng gọi https://dulieu.dev/api/interest khi mở, đổi kênh hoặc làm mới. Tổng hợp lấy bản ghi gần nhất theo ngân hàng và kỳ hạn, lọc kênh dùng source=vnexpress.net và chỉ giữ kênh khớp. Không suy diễn kênh bị thiếu. Tính thử dùng tools/calculate.ts tại máy. Cần kiểm lại khung xác thực, dữ liệu nguồn và giao diện thực tế trên iOS/Android.
- Đề xuất chờ chốt sau rà soát: dùng lại hạn đăng kiểm giữa Xe cộ và Giấy tờ trong cùng hộ, gợi ý ví/danh mục cho từng hợp đồng trả góp và kiểm tra giao dịch có thể trùng trước khi bổ sung chi phí. Chưa thay đổi các luồng ghi.

## 19/12/2026 · Nghe & thư giãn

- Tiện ích → Nghe & thư giãn ở mọi không gian. Home.vue giữ ListenPlayer độc lập với CalendarShell để nghe khi điều hướng. Đăng xuất gỡ trình phát. Yêu thích, 12 kênh gần đây, âm lượng và vị trí podcast lưu theo tài khoản trên trình duyệt. Dùng nút thu nhỏ để tiếp tục nghe và nút X của trình phát để dừng.
- Radio từ Radio Browser, lọc HTTPS và HLS theo trình duyệt. Podcast từ kho VOA và LibriVox qua PodcastController, cần PHP DOM, HTTPS ra ngoài, không cần khóa hay migration. Tệp âm thanh phát trực tiếp, không sao chép. Xem docs/API.md. Nguồn RSS có thể chứa tập cũ. Âm thanh trộn tạo WAV 18 giây lặp trên máy.
- Chưa UAT điện thoại. Cần kiểm tra đổi kênh, hẹn tắt, chuyển màn, khôi phục podcast, cuộc gọi, khóa máy và điều khiển Media Session. Trình duyệt có thể hạn chế âm lượng hoặc trì hoãn hẹn giờ lúc ngủ. Không bảo đảm mọi luồng hoạt động, không có dữ liệu tên bài trực tiếp.

## 19/12/2026 · Tải tệp nhật ký và sắp xếp yêu thích

- ChildrenView dùng journalUploads.ts và JournalUploadList.vue. Lưu nội dung trước, gửi lần lượt theo version. Khi gián đoạn, giữ hộp thoại mở rồi thử lại. Nén ảnh trước khi gửi là tùy chọn, máy chủ vẫn xử lý ảnh như cũ. ChildController, ChildPhoto và ChildVideoParts dùng ổ local riêng, không cần migration. Xem docs/API.md. Dọn phần tải dở qua routes/console.php hoặc lần tải mới.
- UtilityHub dùng vue-draggable-plus 0.6.1 (package.json và lock). Vào Sửa yêu thích, kéo biểu tượng hoặc dùng mũi tên. Lưu tại thiết bị theo tài khoản, giữ các mục ngoài phạm vi hiện tại.
- Người dùng tự kiểm tra kéo trên iPhone/Android, mất mạng giữa video, thử lại sau mất phản hồi, đổi quyền giữa chừng và tự review, commit.

## 19/12/2026 — Đội bóng và sinh nhật
- Bản PWA local đã build cho router 18765. Đã chạy riêng migration 2026_12_19_000046_create_personal_alert_settings.php trên MySQL local, trạng thái Ran (batch 45). Không cần chạy lại. Chưa kiểm thử lưu trên PWA hoặc gửi Push.
- Bóng đá → Đội yêu thích hoặc chạm đội trên BXH. Sinh nhật ở Thông báo và Trang chủ khi có ngày sắp đến. Cần UAT đổi không gian/thu hồi chia sẻ, ngày nhuận, đội cùng tham gia hai giải, đổi giờ trận và Push thật do người dùng thực hiện.

## 19/12/2026 — Tiện ích
- Danh mục và quyền hiển thị nằm ở frontend/src/calendar/utilityCatalog.ts. UtilityHub hiển thị 4 cột ở chiều rộng nhỏ, 6–8 cột khi đủ chỗ. DailyTools giữ dialog cho các mục tra cứu. Kiểm tra ứng dụng nằm cuối trang.
- Thêm/Sửa yêu thích → chạm tiện ích để ghim hoặc bỏ ghim → Xong. Chỉ lưu mã tiện ích vào localStorage theo tài khoản trên trình duyệt hiện tại. Gia phả có mã ghim riêng. Cần review trên điện thoại khi tìm không dấu, ghim và đổi không gian.

## 19/12/2026 — Bổ sung lịch bóng đá
- Tiện ích → Bóng đá → Lịch thi đấu. Các trận có giờ cụ thể được sắp theo thời gian, lấy năm trong tiêu đề nhóm ngày khi nguồn ghi khác năm hiện tại. Logo tải trực tiếp từ CDN Bóng đá 24h khi cần, no-referrer, có biểu tượng khi thiếu ảnh. Cần review trên PWA phần lịch qua năm mới, logo và tên đội dài.

## 19/12/2026 — Tiện ích bóng đá
- Đã chốt ThiThửLáiXe, thay thế phương án hai nút bên dưới. Mở Tiện ích → Bóng đá, chọn giải rồi Kết quả hoặc Bảng xếp hạng. Mobile rút gọn cột thắng/hòa/thua. Nút làm mới vẫn dùng cache máy chủ trong 180 giây.
- Dữ liệu phụ thuộc HTML công khai Bóng đá 24h, không có tỷ số trực tiếp. Khi nguồn đổi cấu trúc kiểm tra XPath football-match và table-bxh trong FootballController. Cần người dùng kiểm tra ba giải, chuyển tab nhanh và cuộn trên PWA. Chưa kiểm thử đầu cuối.

## 19/12/2026 — Xác nhận thao tác và phạt nguội
- Dùng useConfirmation() trong setup và chờ await ask trước thao tác. Home đặt một VDialog dùng chung. Khi review lưu ý dialog lồng khi sửa giao dịch, Quay lại/Esc và đóng trên PWA.
- Tiện ích và Xe cộ có hai nút thử, chưa có API. Nguồn 1 dùng widget ThiThuLaiXe, nguồn 2 mở website CheckPhatNguoi.vn được liệt kê ở check-phat-nguoi.github.io/support-apis/. Chưa tích hợp bộ công cụ GitHub. Chờ người dùng so sánh trải nghiệm trước khi chọn nguồn.

## Tra cứu & đời sống · 19/12/2026
- Tiện ích có 6 mục tra cứu, 3 cột trên điện thoại. Đổi ngày âm dương dùng chung dialog với Lịch. Phạt nguội ẩn cả trong Xe cộ theo lựa chọn người dùng đến khi có thể tra trực tiếp. Lịch Gia Lai hiển thị tại chỗ từ LichCupDien.org, ưu tiên Pleiku, lọc không dấu và 6 dòng/trang. Cần PHP DOM, kết nối HTTPS đi ra và kiểm lại bộ đọc nếu nguồn đổi cấu trúc.
- Vàng từ vang.today/api/prices, cà phê Gia Lai và xăng hai vùng từ dulieu.dev/api/coffee và /fuel. Lúc rà, nguồn có hạn mức anonymous nhưng tài liệu DuLieu.dev yêu cầu key, có thể ngừng truy cập. Khi lỗi mở nguồn ngoài. Bảng giá giữ trong RAM 10 phút, không cache API bằng SW.
- Open-Meteo theo giờ trên Trang chủ và Tiện ích. Báo mưa trong 6 khung giờ khi xác suất ≥60%, không Push nền. Bảo dưỡng chỉ hộ, còn ≤500 km báo trong app theo odo, nhắc ngày dùng lịch hộ nếu tích. Push phụ thuộc thiết bị và scheduler hiện có.
- Đã bỏ Điện nước và chức năng đặt nhanh bảo dưỡng. Giữ bảng 000045 đã áp dụng local, không rollback. Mốc bảo dưỡng vẫn quản lý ở Xe cộ. Cần UAT thiết bị, nguồn lịch và đổi ngày hai chiều. Chưa chạy bộ test hoặc lint.

## Nhật ký từ Push và tử vi 2.1 · 19/12/2026
- Cần cập nhật SW và nhận Push mới có childNoticeId. Cả cùng hộ và khác hộ đọc ngay trong dialog theo quyền đại gia đình còn hiệu lực, giữ nguyên không gian. Cần UAT mở nóng/lạnh, đăng nhập lại, mất quyền, ảnh/video và số chưa đọc.
- Tra cứu năm 2026 có nội dung riêng theo con giáp. Cần kiểm hiển thị năm khác, tháng nhuận và giới hạn 2099 trên thiết bị. PHP syntax, typecheck và build đã qua, không chạy test/lint hoặc gửi thật.

## Xem family event ngay trong lịch hộ · 19/12/2026
- Build cuối web/PWA85precache đạt sau căn source-tag/mobile; không test/lint/UAT/Push thật. Bộ lọc view không tắt Push hoặc giấu family ở trung tâm Thông báo.
- Mặc định household đọc kèm events family mà chính auth còn membership. CalendarScope.readableEvents dành cho đọc, events strict không đổi; không quyền kế thừa chủ hộ hay dữ liệu personal/hộ khác/finance. DTOnguồn/aggregated, nhãn group ở Home/lịch, combo Hộ+family/Chỉ hộ lưu preference thiết bị.
- Source event readonly trong hộ, Mở lịch gốc qua switchSpace hiện có để sửa theo quyền nguồn; hoàn thành/hoãn/reset gọi family endpoint, state auth riêng. Original event IDs + unique inbox/delivery giữ, không copy/Push lại khi đổi view.
- Inbox hộ default kèm family có quyền bất kể filterview, có source_name, tránh giấu sự kiện lúc chạm Push. Cá nhân/family scope giữ cũ. Không backend worker/config/migration/data thay đổi; xem docs/COMBINED_CALENDAR.md.
- PHP syntax3file/vue-tsc/build85precache đạt (main583.70KB, PDF865.90KB, còn cảnh báo). Không test/lint/thiết bị/Push/DB thật/commit/deploy. Cần UAT quyền/revoke/nhiều family, filter/Back/chuyển nguồn/mark/dedup; giữ thay đổi nhiệm vụ trước.


## Chi tiết Push · 19/12/2026
- TypeScript/PHP syntax/build PWA85precache đạt, còn cảnh báo main/PDF>500KB. Không test/lint, không gửi thử/worker/UAT phone. Người dùng cần chấp nhận cập nhật PWA để SW hiển thị trường chi tiết mới.
- User xác nhận luôn hiện tiêu đề sự kiện/nhật ký, tên bé, ngày. Push::transmit resolve recipient từ fingerprint endpoint, active account, đọc qua visible inbox/child-notice hiện tại; recheck read/done/hoãn/time. Payload chỉ title/body cho các trường được chọn, không ghi chú/số đo/tệp/log. SW dùng nội dung bounded, giữ fallback/icon/tag/click. Cần cập nhật SW; OS có thể ẩn preview.
- AGENTS/PUSH/CHILD_NOTIFICATIONS/LUNAR_PUSH ghi yêu cầu mới thay generic cũ. Không tự gửi thử/chạy worker/thay env hoặc migration. Không kiểm điện thoại thật, giữ yêu cầu không test/lint. Home.vue đồng thời giữ header/compact suốt restore để indicator không nhảy vị trí.


## Loading khôi phục phiên · 19/12/2026
- Home.vue giữ login-head và compact suốt restoring, tránh indicator nhảy khi profile về trước details. Clip user thể hiện nhảy bố cục khoảng1,5–2giây; không phải hai lời gọi restore độc lập. Không bỏ /me/details, không cache API hoặc tự replay ghi.
- Không test/lint/thiết bị hoặc DB/Push thật. Cần user kiểm refresh web/PWA, phiên hết hạn, mạng lỗi và đổi không gian; giữ trạng thái lỗi/thử lại cũ.


## Thu chi gọn trên điện thoại · 18/12/2026
- BookView.vue gom tác vụ owner vào Quản lý khi mobile, ưu tiên tổng quan/giao dịch; ví/ngân sách/định kỳ/chart là khối thu-mở, chart lazy khi mở. Desktop vẫn hai cột mở đầy đủ. Cảnh báo quá ngân sách ở summary không bị giấu.
- Bộ lọc từ/đến sát danh sách, dùng DateField hiện có, kiểm trống/ngược, áp dụng về trang1; lọc dùng cùng API/report/xuất hiện có. Server20mục/trang, hai pager trên/dưới, giữ ngày và cuộn về đầu; ledger.ts clamp trang cuối bằng GET bổ sung khi trang cũ hết mục. Không thay tiền, Book, backend hoặc DB.
- Icon sửa/xóa bên phải44px kèm nhãn; giữ thông tin người ghi, ngày/ví/note. Menu tải CSV/XLSX, gợi ý danh mục nằm trong quản lý. Chi tiết docs/FINANCE_MOBILE.md.
- TypeScript/build PWA85precache đạt, còn cảnh báo main581.88KB/PDF865.90KB. Không chạy test/lint hay kiểm thiết bị/ghi dữ liệu thật theo yêu cầu. Cần user UAT mobile/desktop, picker, filters/pages, viewer/owner/member và các khối mở; không commit/deploy, giữ thay đổi khác.


## Mùng 1/rằm Push nền · 18/12/2026
- Build cuối thành công85precache, main581.86KB; TypeScript/PHP syntax đạt. UI báo chưa kích hoạt khi server-ready false. Không test/lint/worker/gửi thử hoặc kiểm điện thoại thật.
- Mở app mới một lần đồng bộ cấu hình self từ local lên server nếu chưa có (giữ opt-out); sau đó server chính, qua Xem ngày chọn bật/tắt/trước0–30/giờ (default3ngày08:00). Từng máy cần bật Push, scheduler/VAPID cũ còn hoạt động. Không đổi env/chạy worker/gửi thử.
- Migration000044 đã chạy local; không tạo prefs/event thật. LunarReminders dùng resource âm lịch cũ sinh60ngày, cả tháng nhuận, personal owner/creator user, unique(user,occurrence); cleanup30d. Batch tạo lịch khi app đóng, Inbox/delivery cũ gửi theo ngày/giờ Việt Nam. Thay/tắt xóa managedevents/state/jobs, không dữ liệu tự nhập. Không truy vấn lịch ngoài2000–2099.
- Inbox bổ sung own lunar trong mọi scope, không personal khác; read/notification click ở hộ/family vẫn thấy. Calendar autoevent không sửa riêng; Push kind lunar body chung. API version/lock, UI sync/focus/error/server-ready, grid setting ba hàng rõ. docs/LUNAR_PUSH.md mô tả và UAT.
- TypeScript/PHP syntax/routes/build đầu85precache đạt (main581.79KB/PDF865.90KB, còn cảnh báo). Không test/lint, không nghiệm thu phone/hosting/Push thật. Cần UAT âm nhuận/0–30/giờ/disable/đồng bộ/stale/offline/auth/dedup và app đóng. Không commit/deploy, giữ thay đổi khác.


## Thu chi/tin nhật ký và nhắc rằm · 18/12/2026
- Thu chi thêm Người ghi từ created_by sẵn có vào UI và CSV/XLSX. Chỉ tên tác giả gốc, không last editor/liên hệ, vẫn qua Book; không đổi tính tiền hoặc dữ liệu thật.
- Migration000043 đã chạy local: child_record_notices + child_notice_deliveries. Diary-create có family-share phát notice cho thành viên hiện tại trừ actor; không sửa/media/share hồi tố. Worker Batch cũ gọi ChildNotices, quyền share/membership/account được kiểm lại; gửi generic, tối đa5job/batch/3attempts, chỉ chưa đọc24h, unique notice/device. Không HTTP gửi, không chạy worker/gửi thử/thay env.
- Thông báo nhật ký hiện trong mọi không gian theo quyền family hiện hành, chuông cộng unread; Mở đại gia đình rồi Xem nhật ký, nhóm lịch vẫn theo scope. Feed12/trang/30d, no-store; xóa/revoke chặn đọc/gửi. SW chỉ payload kind/tag; group children Back/reload đã sửa whitelist.
- Nhắc mùng1/rằm hiện local trong app, chưa Push. Default3ngày; rà code không đổi lịch. DayView trước đây cached today không đổi qua ngày, đã dùng useVietnamToday phút/focus/visibility; Shell refresh khi quay lại.
- TypeScript, PHP syntax/routes/build85precache đạt, main580.03KB/PDF865.90KB còn cảnh báo. Không test/lint/UAT/thiết bị hoặc dữ liệu thật. Cần người dùng kiểm source name/shared finance, private/family/editor/revoke/soft-delete/read-before-send/retry/closed PWA, qua ngày và tháng nhuận. docs/CHILD_NOTIFICATIONS.md mô tả đầy đủ; không commit/deploy, giữ source trước đó.


## Nhắc giấy tờ và xuất nhật ký PDF · 18/12/2026
- Build cuối frontend/PWA thành công85precache; TypeScript/cú pháp PHP đạt, migration000042 local đã áp dụng. Chưa chạy test/lint/UAT/PDF render hoặc thao tác dữ liệu thật.
- Migration000042 đã chạy local: document_deadlines + pivot events mới, không đổi enum registry. Tiện ích/menu documents ở personal/hộ, không family. Multi-mốc30/7/0 mặc định, chọn0–30 tối đa8, giờ08:00 mặc định; reminder event đi qua Inbox/Batch/Push cũ. API kiểm scope/membership/creator/version dưới lock, no-store; Calendar không cho sửa/xóa event quản lý. Đổi lịch reset mốc, sửa tên/note giữ trạng thái; xóa có confirm. Chưa tạo bản ghi/gửi thật.
- Chi tiết Bé có Xuất nhật ký PDF theo năm hoặc khoảng ngày (tất cả nhóm), tối đa600nhật ký/200ảnh. pdfmake0.3.16 + fonts TTF Be Vietnam Pro tự host/OFL; ảnh/API auth riêng, blob chỉ RAM, kiểm quyền/version trước trả tệp; video chỉ ghi số lượng. Tải PDF, mở/in và chia sẻ nếu hỗ trợ. Không lưu PDF server hay đưa nội dung ra dịch vụ ngoài.
- Tài liệu docs/DOCUMENTS.md, docs/JOURNAL_PDF.md, API/DB/CHILDREN. Source mới DocumentView/DocumentDeadlineController, JournalExportDialog/journalPdf, migration000042; tích hợp shell/sidebar/hub/history và Child/CalendarController/routes.
- Syntax PHP/vue-tsc/route:list và build đầu thành công85precache; engine865.90KB lazy, main575.87KB, còn cảnh báo kích thước. Không chạy suite/test/lint, không render PDF hoặc xem dữ liệu thật. Cần UAT giấy tờ chéo tenant/viewer, nhiều mốc/renew/reset và PDF tiếng Việt/phân trang/ảnh/giới hạn/hủy/quyền thu hồi/download-share-print trên iPhone. Không commit/production.


### Thanh tìm kiếm Tiết kiệm · 18/12/2026
- Build frontend/PWA thành công79precache; còn cảnh báo chunk chính >500KB.
- SavingsView.vue: tìm kiếm icon44px ngay cạnh ô tìm, Tạo quỹ/Làm mới đều44px, hai nút chia đều hàng mobile; desktop một hàng. Giữ submit Enter, nhãn truy cập và quyền viewer; CSS giới hạn module, không thay toolbar màn khác. TypeScript đạt; không test/lint hoặc thử thiết bị.


### Icon và hiệu ứng nhật ký bé · 18/12/2026
- Build frontend/PWA thành công79precache; còn cảnh báo chunk chính >500KB.
- ChildrenView dùng chevron MDI nền tròn, xoay khi mở/đóng; thay details bằng button aria-expanded + VExpandTransition để có hiệu ứng cả hai chiều. Media vẫn mount khi mở và tháo sau hiệu ứng đóng; hỗ trợ giảm chuyển động, giữ nút sửa/xóa và viewer hiện có.
- TypeScript đã qua, không test/lint hoặc UAT thiết bị; không đổi backend/dữ liệu.


### Popup cập nhật PWA · 18/12/2026
- TypeScript và build frontend/PWA đã qua (79 mục precache); còn cảnh báo chunk chính >500KB.
- Sửa PwaStatus.vue: dùng VCard trong VDialog thay section không có nền, import component tường minh, thêm padding/chữ và nhóm nút, aria-labelledby/scrollable. Giữ xác nhận trước reload, không đổi SW/cache. Không chạy test/lint hoặc thử thiết bị thật.


## Xóa mềm/khôi phục và sửa liên kết bé · 18/12/2026
- Menu tài khoản admin → Xóa mềm; tab Đã xóa mềm → Khôi phục. Cần tên đầy đủ/mật khẩu admin/revision; giữ phân cấp cũ, không self/chủ family, restore chỉ family đã xóa. users.deleted_at/deleted_in_family_id/account_session_version qua migration000041 đã áp dụng local; không SoftDeletes global để giữ lịch sử. Giữ dữ liệu/quyền/liên kết; username/email vẫn được giữ, xóa session/Pushsubscription, phục hồi phải đăng nhập/bật Push lại. Middleware kiểm trạng thái/epoch mỗi API, Batch kiểm user còn hoạt động.
- Liên kết tài khoản hồ sơ bé nhận cả target Chỉ xem cùng hộ/family (lỗi cũ loại viewer), vẫn kiểm actor owner/member và một tài khoản/một hồ sơ. Thêm tìm tên/tên đăng nhập không dấu, không tự gán tài khoản hoặc sửa hồ sơ người dùng.
- Typecheck, syntax PHP, route:list và build PWA79precache đạt. Không chạy test/lint, không xóa/khôi phục/liên kết tài khoản thật. Cần người dùng UAT quyền chéo family/delegated admin, login/restore/session cũ và web/PWA. Còn cảnh báo chunk chính575.40KB. Không commit/deploy, giữ thay đổi trước đó.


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

Cập nhật 17/12/2026. Đối chiếu source tại HEAD `88ffdc1` và working tree hiện tại. Tài liệu này là điểm vào cho session mới; lịch sử bằng chứng chi tiết nằm trong IMPLEMENTATION_STATUS.md. **Đã triển khai đến M8a local; M8 tổng thể chưa nghiệm thu.** Không hiểu “đến M8” là đã chạy production hay hoàn tất kiểm thử thiết bị/hosting.

## 1. Bắt đầu session mới

Push local đã được kích hoạt sau khi người dùng cung cấp QuickTunnelHTTPS (URL tạm không ghi Git): VAPID/env riêng, PushStatus configured/enabled/automationEnabled/schedulerActive=true; root/APIhealth200. Windows cần OPENSSL_CONF trước khởi động PHP; putenv muộn không đủ. PS1 bị policychặn, không bypass: đã khởi động API8000vàworker bằng Start-ProcessHidden native với OpenSSL (PID39072/39832 lúc chạy). Máy/tunnel phải bật, reboot cần start lại. Chưa xác nhận điện thoại nhận, người dùng cần cập nhậtPWA→chuông→Bật thông báo→Gửi thử. Không tự gửi thử/production; xem mục mới đầu IMPLEMENTATION_STATUS.

Push nền mới có code UI/API/worker setup: status cấu hình+heartbeat, gửi thử chỉ thiết bịauth, xử lý permission/SW và clickinbox; xem docs/PUSH.md. Runtime vẫn false và không có VAPID, APP_URL HTTP; chưa cấu hình/gửi thật/chạy worker vì đang chờ người dùng cung cấp URL HTTPS điện thoại và cách mở PWA. Có push:setup local giữ/insecretfalse và script start-reminders.ps1 chạy ẩn sau setup. Không tự bật production/Cronhosting. PHPsyntax/typecheck/build đạt; không test/lint, chưa UAT thiết bị. Không suy diễn source hoàn thành là điện thoại đã nhận Push.

Tối ưu tiện ích mobile/PWA <=959px: mode Thẻ/List chỉ icon44px có accessible name/state; cards/list và thanh lọc gọn hơn. UtilityHelp thu hướng dẫn vào details mobile, desktop mở sẵn. utilityMobile.css + class utility-compact/utility-controls-panel tại12module bỏ hero trùng shell/khung dư, giữ pantry counts/cảnh báo/record/actions, tab bếp cuộn ngang. Không API/schema hoặc dữ liệu mới; không test/lint, chưa UAT thiết bị. Xem đầu IMPLEMENTATION_STATUS.

Nhật ký bé có thêm Kỷ niệm/Đi chơi-du lịch/Sinh nhật/Sinh hoạt hằng ngày/Khác; FE/API/enum đồng bộ qua migration000035 đã áp dụng local có guard. Giữ nhóm cũ và ảnh/video; nhóm mới chỉ done/ngày không tương lai, chỉ học-tiêm có planned. Down chặn khi còn nhóm mới. Không chạy test/lint; chưa UAT lưu nhóm mới, xem đầu IMPLEMENTATION_STATUS.

Sửa/Xóa Xe/Tài sản/Định kỳ đã đưa trực tiếp lên từng card/list row, độc lập nút mở chi tiết. Edit nạp đúng record trước mở form, lưu xe trả về grid; delete dùng modal tên/confirm và version của row. Chi tiết xe không còn nút sửa/xóa hồ sơ trùng. Không backend/schema, không chạy test/lint, chưa UAT tương tác/quyền. Xem đầu IMPLEMENTATION_STATUS.

Riêng Xe cộ đã đổi chi tiết sang ToolRecordDetail dialog1040px; danh sách luôn full-width, không chia2khối. Đóng giữ lựa chọn và refresh nền không tự mở lại dialog. Các chức năng chi tiết và form con giữ API/quyền hiện hành. Không chạy test/lint, chưa UAT dialog chồng/Back/mobile; xem đầu IMPLEMENTATION_STATUS.

Thiết kế tiện ích mới: card/list đã chia heading/body/actions, palette surface trung tính, primary tiết chế; list3vùng đáp ứng container, không còn dàn mọi trường bằng flex. ToolsView hồ sơ/thêm nhật ký dùng dialog có header/footer cố định, body cuộn; sửa chi phí xe bỏ prompt và dùng dialog640px amount/note, cùng API/version cũ. Không backend/schema hoặc dữ liệu mới. Không chạy test/lint, chưa UAT browser/device; xem đầu IMPLEMENTATION_STATUS.

Thanh tìm kiếm/hành động tiện ích đã dùng shared/UtilityToolbar.vue tại12 View: field/nút44px, filters co giãn và actions bên phải trên desktop, mobile tìm kiếm full hàng/bộ lọc2cột/actions hàng riêng. Gom nút Kho món và Tủ lạnh cùng vùng lọc; giữ callback/quyền/API. Không chạy test/lint, chưa UAT responsive; xem đầu IMPLEMENTATION_STATUS.

Tiện ích mới có lựa chọn Thẻ/Danh sách qua shared/RecordView.vue tại12 bộ danh sách (ToolsView có key riêng xe/tài sản/định kỳ). Nhớ cards/list trên thiết bị theo tài khoản/module; không lưu bản ghi hoặc phát API mới khi chuyển mode. List giữ thao tác/quyền hiện hành và metadata, responsive xuống dòng. Hub/cây gia phả/timeline/lịch tuần/bộ tính giữ dạng chuyên biệt. Không chạy test/lint, chưa UAT thiết bị; xem đầu IMPLEMENTATION_STATUS.

Mới nhất: login có checkbox remember30ngày (Laravel cookie), autocomplete/name hỗ trợ password manager web/PWA, không lưu password trong localStorage. Nhật ký bé đã bỏ cap4ảnh, thêm video MP4/WebM/MOV và upload tuần tự từng tệp có UUID/version, giữ tệp chưa tải khi lỗi. Migration000034 đã áp dụng local, ảnh cũ giữ nguyên; video private hỗ trợ Range. Giới hạn thực tối đa20MB/ảnh100MB/video còn tùy PHP server; MOV/codec tùy thiết bị. Chưa UAT cookie/autofill/upload/video/IDOR; xem mục mới đầu IMPLEMENTATION_STATUS.

Nhật ký bé mới: có ảnh đính kèm private (4ảnh/nhật ký,2MB/ảnh,6MB/lần, JPEG/PNG/WebP), timeline/lọc năm-tháng và sắp từ nhỏ tới lớn. Migration000033 đã áp dụng local có guard, không seed/reset. ChildController kiểm ảnh qua profile/scope/record, version và editor; file tái mã hóa/dọn theo transaction. PHP syntax/typecheck/build cuối đạt, bundle web/PWA đã cập nhật (Vite7,55s); không chạy test/lint, chưa upload thực/IDOR/revoke hay thiết bị; xem mục mới đầu IMPLEMENTATION_STATUS và docs/CHILDREN.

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

## Tài chính: quản lý ví và danh mục · 17/12/2026
- Xác nhận phạm vi: “sổ” trong yêu cầu là ví thu/chi bên trong sổ tài chính hiện có. Đã gỡ giao diện/API chọn và tạo nhiều sổ. Migration `000037` khôi phục ràng buộc một sổ cho mỗi cá nhân/hộ.
- Chủ sổ thêm ví như trước, có thể sửa tên/loại, xóa mềm và khôi phục. Xóa mềm giữ giao dịch, dừng lịch định kỳ liên quan; số dư ban đầu không đổi. Danh mục hỗ trợ đổi tên, ẩn và khôi phục, giữ tên trong giao dịch cũ.
- Migration `000036`, `000037` và `000038` đã áp dụng local. Không reset/seed dữ liệu. Không chạy test/lint/build; người dùng tự review/test. Không triển khai production.

## Bundle local cho Cloudflare tunnel · 18/12/2026
- Tunnel phục vụ `frontend/dist` qua Apache, không đọc trực tiếp source Vite. Đã build lại local; tunnel hiện trả đúng JS hash mới. Đây không phải production deploy.
- Build thành công; không chạy test/lint. Khi xem trên PWA đã cài, chấp nhận prompt cập nhật hoặc tải lại/đóng mở app để Service Worker nhận phiên bản mới.

## Tiện ích: tùy chọn ghi chi phí vào Thu chi · 18/12/2026
- Nhật ký xe và thanh toán khoản định kỳ có checkbox liên kết Thu chi. Người dùng chọn ví/danh mục chi hiện có; ngày/số tiền dùng chung với form. Ghi nhật ký và giao dịch thu chi cùng transaction, kiểm tra quyền/không gian ở server và không cho family_group.
- Nhật ký của bé không có số tiền nên chưa liên kết. Build frontend thành công (Vite 7, PWA 67 mục); không chạy test/lint hoặc kiểm tra backend theo yêu cầu tự review. Tunnel dùng `frontend/dist`; PWA đã cài có thể cần nhận prompt cập nhật. Không deploy production.

## Liên kết các khoản chi tiện ích · 18/12/2026
- Checkbox tùy chọn áp dụng cho nhật ký xe, thanh toán định kỳ, nhập hóa đơn đã duyệt và ghi đóng nhiều kỳ trả góp. Hóa đơn/trả góp gom tổng thành một giao dịch; mặc định không ghi Thu chi. Lưu atomic, chọn ví/danh mục trong cùng scope. Tiết kiệm vẫn độc lập, chia tiền đại gia đình không nối vào sổ, sổ nợ và hồ sơ Bé không bị thêm khoản tiền suy đoán.
- Tùy chọn xe xuất hiện bên trong **Ghi nhật ký xe**; không hiển thị ở trang registry cho đến khi mở form ghi khoản. Xác nhận Cloudflare bundle hiện tại có chunk chứa UI và endpoint. Nếu mở đúng form mà không thấy, tải lại trang/PWA để làm mới module cache.
- Build frontend thành công, chưa chạy test/lint/PHP syntax theo yêu cầu tự review. Không deploy.

## Xác nhận bundle qua tunnel · 18/12/2026
- HTML tunnel khớp bundle local sau build `index-RQf0Klwq.js`; chunk công cụ, nhập hóa đơn và trả góp trên tunnel có đúng các tùy chọn mới. Link xe chỉ hiện sau khi mở chi tiết xe > Ghi nhật ký xe.
- Build PWA 67 mục; không chạy test/lint hoặc thử thao tác ghi thật. Người dùng có thể tự review; trên PWA đã cài cần refresh/cập nhật Service Worker.

## Làm rõ hiển thị ghi Thu chi trong nhật ký xe · 18/12/2026
- Đưa checkbox lên ngay dưới trường Chi phí thay vì sau km/nhiên liệu/ghi chú. Người dùng mở hồ sơ xe rồi Ghi nhật ký xe; checkbox xuất hiện sau Chi phí. Build thành công và bundle tunnel đã đối chiếu đúng hash/chunk mới. PWA cài sẵn có thể cần reload/update.
- Không chạy test/lint/backend syntax hoặc ghi dữ liệu thật; không deploy.

## Checkbox ghi Thu chi không hiện · 18/12/2026
- Nguyên nhân 1: form có khối nền nhưng Vuetify `VCheckbox` không được import; đã import trong ToolsView, ReceiptImport và InstallmentsView. Đã xác nhận checkbox hiển thị trên form xe ở frontend Nhà Mình Nè đúng.
- Nguyên nhân 2 cho URL local 5173: cổng đang chạy dự án `D:\project\dashDHSXKD\frontend`. Bản đang sửa chạy ở `http://127.0.0.1:5174/#screen=registry&module=vehicles`; tiến trình cũ không bị dừng. Bundle Cloudflare đã xác nhận đúng với `frontend/dist` mới.
- Build thành công (PWA 69 mục); không chạy test/lint/PHP syntax và không ghi dữ liệu thật. PWA đã cài có thể cần cập nhật.

### Thu chi từ bản ghi tiện ích đã lưu
Migration `000039` đã áp dụng local, bổ sung liên kết nullable giữa nhật ký xe/khoản định kỳ, hóa đơn mua thực phẩm, kỳ trả góp và giao dịch thuộc đúng finance book. Không tự dò giao dịch cũ theo số tiền/ngày; người dùng chủ động bổ sung trên form sửa nhật ký xe/khoản phí, lịch sử hóa đơn hoặc lịch sử kỳ trả góp. Giao dịch đã liên kết không cho ghi trùng. Không reset/seed DB. Build PWA thành công; chưa chạy test/lint/PHP syntax theo yêu cầu người dùng tự kiểm thử.
Build frontend/PWA đã chạy thành công sau thay đổi (69 mục precache; chunk chính 566,47 KB). Chưa chạy lint/test/PHP syntax; local database đã áp dụng migration 000039. Local tunnel phục vụ frontend/dist nên giao diện bundle mới có thể xem sau reload/PWA update.

### Xem ảnh nhật ký Bé
Dialog ảnh mở với ảnh vừa khung, không cắt ảnh dọc/ngang. Zoom bằng nút/cuộn/bấm đúp; sau khi phóng to có thể kéo để xem ảnh, pan được giới hạn trong vùng ảnh. Build frontend/PWA thành công (69 mục precache). Chưa chạy test/lint hoặc xác nhận trên thiết bị thật.

### Danh sách lớn
Registry xe/đồ đạc/khoản định kỳ chỉ tải 30 mục mỗi trang; lịch sử trong hồ sơ xe/khoản phí tải 20 mục mỗi trang và lọc phía server. Nhật ký Bé 24/trang, giá thực phẩm 30/trang và lịch sử trả góp 24/trang đã có phân trang server. Tiêu hao xe và tổng chi phí dịch vụ tiếp tục tính trên toàn bộ lịch sử, không chỉ trang đang xem. Family tree vẫn tải toàn bộ danh sách vì phải dựng các quan hệ giữa thành viên.

### Giao dịch Thu chi và trả góp một kỳ
Giao dịch trong sổ hiển thị dạng hàng gọn, vẫn giữ sửa/xóa và phân trang. Dialog xác nhận trả góp một kỳ có checkbox ghi khoản chi vào Thu chi, chọn ví/danh mục khi bật; mặc định không ghi. Lịch sử kỳ và transaction được lưu cùng DB transaction và liên kết chống ghi trùng; migration 000039 đã áp dụng local. Chưa chạy test/lint/PHP syntax; build PWA thành công.

### Giao diện quản lý trả góp
Thẻ hợp đồng gọn hơn với khoảng đệm/chiều cao giảm; nhãn và viền phân biệt “Đang trả” (hổ phách), “Chưa đến kỳ” (xanh lam) và “Đã trả đủ” (xanh ngọc); khoản quá hạn có viền đỏ. Vẫn giữ nhãn chữ. Chỉ sửa giao diện danh sách; chưa chạy test/lint/build theo yêu cầu người dùng tự review.

### Viewer ảnh/video nhật ký Bé
Thay modal zoom/pan tự viết bằng Bigger Picture 1.4.8 (MIT, bundle nội bộ). Bấm thumbnail để mở ảnh/video trong một lightbox; ảnh lớn hơn viewport tự mở ở độ phân giải gốc để kéo ngay, chạm ảnh để thu về vừa khung, xem các tệp cùng nhật ký, dùng video controls và tải xuống. Media vẫn lấy từ endpoint private hiện có. Chưa chạy test/lint/build hoặc xác nhận trên thiết bị thật theo yêu cầu tự review.

### Tối giản danh sách trả góp
Thẻ/list ưu tiên số còn lại, tiến độ và kỳ tháng hiện tại; gom đã đóng/tổng tiền một dòng. Nhà cung cấp/gốc/ghi chú chuyển vào Lịch các kỳ. Hành động cuối thẻ gọn, quản lý hồ sơ trong Thêm; màu nhãn override đúng CSS RecordView. Build frontend/PWA thành công 69 precache; còn cảnh báo chunk chính >500KB, không chạy test/lint hoặc thử thiết bị.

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

### Nhập lịch sử tiêm chủng local · 18/12/2026
Đã nhập 24 dòng đọc rõ từ ảnh người dùng cung cấp qua ChildController, trong transaction có kiểm trùng. Nhật ký khác và metadata ảnh không thay đổi trong lần nhập. Script riêng nằm trong .local (ignored); chưa nhập dòng sửa đè/không rõ và ngày hẹn tương lai. Không chạy test/lint hoặc deploy. Không dùng dữ liệu này làm fixture.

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
