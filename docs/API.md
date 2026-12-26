# REST /api/v1

## Thư viện truyện chữ EPUB

- `GET /reader/books` trả metadata `{books:[{slug,title,author,language,chapter_count,format}]}`; `GET /reader/books/{slug}/chapters/{chapter}` trả `{title,lines,blocks?}` theo thứ tự spine hoặc trang PDF. Chapter bắt đầu từ 1, tối đa 999.
- Các endpoint yêu cầu phiên Sanctum hiện hành, bị giới hạn lượt, phản hồi `private, no-store`; PWA không cache API. Không có URL công khai hoặc endpoint tải tệp EPUB.
- Các phần nhập mới có thể thêm `blocks` theo thứ tự, gồm `{type:"text",text}` hoặc `{type:"image",image}`; `lines` vẫn giữ cho client cũ. `GET /reader/books/{slug}/images/{image}` yêu cầu đăng nhập, trả ảnh theo mã tệp được kiểm soát và `private, no-store`. Catalog có `format=epub|pdf`; PDF đã xử lý thành từng ảnh trang, không phát PDF gốc.
- Nhập cục bộ từ `backend/books/novel` bằng `php artisan novels:import`; file rỗng được báo và bỏ qua. Dùng `--source=...` cho thư mục EPUB khác, `--force` chỉ khi chủ động thay bản đã nhập. Dữ liệu đã phân tích lưu ở `storage/app/private/novels`, ngoài public. Xem [CONTENT_SOURCES.md](CONTENT_SOURCES.md).

## Đổi tên không gian
PATCH spaces/{household|family_group}/{id}/name, body {name,expected_name} bắt buộc string1–80; hộ cần owner, family cần owner/admin capability hiện hành. PATCH family-administration/{family}/households/{household}/name cùng body cho admin family và hộ liên kết đã phê duyệt còn chủ hộ hợp lệ.204 thành công,409 tên cũ không khớp,403/404 không quyền/ngoài phạm vi,422 lỗi tên. Auth/CSRF/no-store/throttle10phút, transaction+lock/audit metadata, không đổi membership/dữ liệu hoặc mở quyền module khác. docs/FAMILY_ACCOUNTS.md.

## Truyện kể thu sẵn cho bé
Response bổ sung today:{date,items}, date là ngày Việt Nam phía server, items tối đa3tập từ toàn catalogue kênh, xếp hạng ổn định theo ngày+ID, không theo tìm kiếm/phân trang hay dữ liệu cá nhân. Không tự phát, không ghi lịch sử hoặc tạo Push.
GET kids-stories/{channel}, channel=unin|fairytales|vnpodcast, auth Sanctum hiện hành, throttle40/phút. Query q nullable≤120ký tự, page1–500. Response {channel:{id,title,website},items:[{id,title,url,published,duration}],total,catalog_total,page,pages,per_page:12,updated_at}. Tìm không phân biệt dấu; sắp theo ngày phát hành mới nhất. 503 khi nguồn lỗi, không trả chi tiết upstream. Response private/no-store, không cache API ở PWA. Metadata RSS công khai cache30phút phía server; ba URL cố định, XML≤3MB/NONET/chặn DOCTYPE, timeout12s/không redirect, lọc explicit và whitelist enclosure đúng feed. Không proxy/download audio hoặc đọc dữ liệu hồ sơ bé; không thay DB/quyền/Push. Xem docs/LISTEN_COLLECTIONS.md.

## Trả góp chu kỳ sao kê · 22/12/2026
GET installments/{personal|household}/{space} và GET .../{id} hỗ trợ cycle=calendar|statement21_due15. Chế độ mới: kỳM→sao kê21/(M+1)→hạn15/(M+2), tháng được chọn là tháng sao kê; response danh sách thêm period_month (tháng trước), Period thêm period_month/statement_on/payment_due_on/overdue. next_due_on/overdue phản ánh hạn thanh toán thực theo quy ước, server ngàyVN. due/covered/remaining của summary lấy kỳM, actual theo paid_on trong tháng sao kê, undated giữ riêng. Không đổi DB due_on/paid_on/số tiền/endpointghi; client bỏ cycle giữ hành vi cũ. docs/INSTALLMENTS.md.

## QR nhận tiền tài khoản · 22/12/2026
- GET me/payment-qr trả {has_image,version}; POST multipart image + version thay ảnh, DELETE JSON version gỡ ảnh. Ảnh JPG/PNG/WebP≤5MiB, mỗi cạnh64–3072px, tái mã hóa PNG giữ kích thước/quiet-zone, bỏ metadata. Version bắt buộc, sai409; khóa user, rollback dọn tệp mới, commit mới dọn tệp cũ.
- GET me/payment-qr/image trả PNG private/no-store/nosniff. Các route chỉ auth hiện hành chưa xóa mềm, không nhận target user/scope, không có link công khai hoặc quyền admin/family. Metadata cũng no-store; không đọc/diễn giải QR hay tự chuyển khoản. Throttle metadata/ghi20phút, ảnh60phút.

## Bổ sung22/12/2026
- Góc chia sẻ: GET families/{family}/posts thêm media_limits và photos[{id,mime,url}]. POST .../media-uploads/{UUID} nhận offset,total,media cho video MP4/WebM/MOV100MiB; GET .../{post}/media/{media} (?download=1) private/no-store theo quyền bài. Tạo/sửa multipart photos[], video_uploads[index][id,total], remove_media_ids[], body nullable nhưng phải có chữ hoặc tệp sau lưu, tổng6. Sửa dùng POST _method=PUT +version. Xem docs/FAMILY_POSTS.md.
- GET households/{household}/countdowns thêm source=all/manual/automatic/birthday/anniversary/holiday/event. Mặc định gồm các mốc tự động được quyền xem, kế tiếp366ngày; giữ q/status/page, phân trang12 sau hợp nhất, trả automatic_count và automatic/source trên từng mục. Tự động chỉ đọc, không tạo Push/record mới; IDauto là chuỗi và route ghi chỉ nhận số. Xem docs/COUNTDOWNS.md.

## Giá thị trường · 20/12/2026
- GET market/{product}, product là gold/coffee/fuel, history=1 lấy lịch sử. Auth, throttle 40/phút, private no-store. Nguồn/DTO/phạm vi lịch sử và bản giá cũ ở docs/MARKET_DATA.md.

## Góc chia sẻ · 20/12/2026
- GET/POST families/{family}/posts, PUT/DELETE families/{family}/posts/{post}, GET/POST families/{family}/posts/{post}/replies và DELETE families/{family}/posts/{post}/replies/{reply}. Auth, throttle 40/phút, private no-store. DTO và quyền ở docs/FAMILY_POSTS.md.

## Bóng đá · Diễn biến 20/12/2026
- GET football/{league}/matches/{match} chỉ auth, giới hạn 30/phút. league thuộc epl/ucl/vleague, match là ID số trong report của feed giải hiện tại. ID không có trả 404, lỗi nguồn 503.
- DTO gồm goals (player, assist nullable, minute chuỗi giữ phút bù giờ, side home/away, kind goal/penalty/own_goal), players (name, number nullable, side, rating nullable), ratingsAvailable và source. Hiện nguồn không có điểm cầu thủ, ratingsAvailable=false và rating=null.
- URL nguồn resolve phía server, không nhận URL client, không redirect, timeout 9 giây, body tối đa 3 MB. Cache nguồn 180 giây, HTTP private no-store.

## Bóng đá · Chi tiết trận 20/12/2026
- GET football/{league}/results và fixtures thêm half (tỷ số hiệp một), corners (phạt góc) theo thứ tự chủ – khách và report (trang trận đấu trên bongda24h.vn). Các trường có thể null. Dialog đối chiếu standings hiện tại bằng homeId/awayId khi có cả hai đội.

## Mẹo vặt · 20/12/2026

`GET /tips/{channel}` yêu cầu phiên hợp lệ, 30 lượt/phút. `life` đọc RSS Đời sống của [VnExpress](https://vnexpress.net/rss). `tech` và `travel` đọc Thủ thuật và Chơi gì, ăn đâu, đi thế nào của [Báo Thanh Niên](https://thanhnien.vn/rss.html). Không nhận URL tùy ý. Mỗi kênh trả tối đa 12 bài trong 90 ngày, gồm id, title, topic, published (ISO UTC), summary, url. Cache nguồn công khai 30 phút phía máy chủ khi có yêu cầu, trả private/no-store. Kênh không có bài phù hợp trả mảng rỗng, lỗi nguồn trả 503.

Trình duyệt truy vấn riêng MediaWiki API tại vi.wikibooks.org, danh mục Món ăn đã hoàn thành (namespace 106). Khi chọn món mới nạp nội dung theo pageid, chỉ hiển thị văn bản và ghi nguồn theo revision, CC BY-SA 4.0. Không gửi từ khóa hoặc danh sách lưu ra nguồn.

## Podcast · 20/12/2026

GET `/podcasts/{show}` mở rộng danh sách cố định với today, explain, box (VnExpress), green và innovators (Anchor). Bổ sung published dạng YYYY-MM-DD theo giờ Việt Nam hoặc null nếu thiếu ngày. Mới nhất trước, giữ thứ tự chương cho stories. Cache RSS công khai 30 phút, tối đa 40 tập, trả liên kết MP3 hoặc M4A, không lưu audio podcast. Giữ nguồn VOA cũ trong kho.

Nhân bản giao dịch vẫn dùng POST tạo giao dịch trong sổ đang hoạt động với UUID mới. Phân loại chi tiêu tại trình duyệt, không thêm API.

## Nghe & thư giãn · 19/12/2026

GET `/podcasts/{show}` trong phiên đã đăng nhập, tối đa 30 lượt/phút. Giá trị `vi`, `talk`, `en` đọc RSS của VOA và `stories` đọc LibriVox 5428. Trả mảng tối đa 40 mục gồm id, title, url MP3 HTTPS theo danh sách nguồn cố định. Không nhận URL từ người dùng. 404 với nguồn ngoài danh sách, 503 nếu không đọc được nguồn. Máy chủ giữ danh mục công khai một giờ. Phản hồi private, no-store. Không lưu audio hoặc lịch sử nghe ở Laravel.

Radio Browser được gọi từ trình duyệt khi mở danh sách. Chọn kênh hoặc tập mới kết nối trực tiếp đến nguồn phát bên ngoài. Nguồn có thể thấy IP của thiết bị. Không chuyển dữ liệu hồ sơ hoặc cookie phiên ứng dụng. Âm thanh thư giãn tạo trên thiết bị.

## Nhật ký bé · tải video theo đoạn · 19/12/2026

GET `/children` trả `media_limits` gồm `image_bytes`, `video_bytes` và `part_bytes`. POST `/children/{id}/records/{record}/media` giữ cách gửi một tệp. Với video lớn, gửi multipart `media` từng đoạn liên tiếp kèm `offset` tính bằng byte từ 0, `total` là dung lượng video, cùng `request_id` UUID, `version` và ngữ cảnh như cũ. Mỗi đoạn kiểm lại quyền. Dùng `offset` máy chủ trả về cho đoạn tiếp theo, kể cả khi gửi lại. Chỉ khi đủ và đúng MIME mới trả `photo`, `version` và tăng phiên bản một lần. Giữ UUID khi thử lại cùng tệp. 409 cần làm mới hồ sơ. Tối đa 6 tệp tạm mỗi người, dọn sau 24 giờ không ghi qua lịch hằng ngày hoặc khi bắt đầu video lớn tiếp theo.

## Đội bóng và sinh nhật
- GET/PUT `me/alerts` chỉ auth, 40 lượt/phút, private no-store. GET trả ready, pushReady (cấp tài khoản), version, clubs, football_minutes, birthday_days. Thêm `?birthdays=1` để xem sinh nhật 30 ngày tới từ các cây gia phả có quyền. PUT gửi version (0 khi mới) và các trường cần đổi. clubs tối đa 50 cặp id và name, football_minutes 15/30, birthday_days 0/1/3/7, null để tắt. Lỗi 409 tải lại, không replay. Chưa có migration 000046 thì ready=false, PUT trả 503.
- FootballFeed dùng chung cho màn bóng đá và scheduler. BXH thêm clubId, lịch và kết quả thêm homeId/awayId từ liên kết CLB của nguồn. Đội thiếu mã không thể ghim.

## Tiện ích đời sống · 19/12/2026
- Bổ sung `GET football/{league}/fixtures` cho cả ba giải. Mỗi trận có home, away, homeLogo, awayLogo, round, date (dd/mm/yyyy), time (HH:mm giờ Việt Nam), kickoff (Unix giây). Lọc trận chưa đến giờ sau khi đọc cache, xếp gần nhất trước. Kết quả cũng có homeLogo, awayLogo. BXH có logo. Logo có thể null, chỉ dùng HTTPS từ static.bongda24h.vn/Medias/icon/.
- GET `football/{league}/{view}` cần phiên đăng nhập, 30 lượt/phút. Giải gồm `epl`, `ucl`, `vleague`. Trả `source`, `checked` (giờ Việt Nam) và `items`. Với `results` mỗi trận có date, round, status, home, away, homeGoals, awayGoals. Chỉ hiển thị trận đã kết thúc (FT/AET/PEN), giữ thứ tự nguồn và ngày theo nguồn. Với `standings` mỗi đội có rank, name, played, won, drawn, lost, difference, points. BXH C1 là giai đoạn vòng bảng. Máy chủ đọc trang công khai bongda24h.vn theo URL cố định, dùng chung dữ liệu 180 giây theo giải và tab. API no-store, không cache PWA. Lỗi nguồn trả 503.
- GET `outages/gia-lai` yêu cầu phiên đăng nhập, tối đa 20 lượt/phút. Trả checked (giờ Việt Nam), items gồm day, start, end, provider, area, status. Máy chủ đọc lịch công khai từ https://lichcupdien.org/lich-cup-dien-gia-lai và dùng chung kết quả 15 phút. Không chuyển từ khóa người dùng đến nguồn. Lỗi nguồn hoặc thiếu lịch trả 503, không kết luận không mất điện.
- Đã gỡ API điện nước và endpoint đặt nhanh bảo dưỡng. Quản lý mốc qua hồ sơ xe.

19/12/2026: calendar household GET events hỗ trợ include_family0|1 (default1), chỉ family từ membership auth hiện hành. DTOsource_scope/source_space_id/source_name/aggregated; aggregated editable=false, ghi/mark qua scope gốc. Inbox hộ cũng default kèm nhắc family có quyền, source_name; đọc/lịch không mở dữ liệu personal khác hay hộ khác. Không sao chép event/đổi Push. Xem COMBINED_CALENDAR.md.

18/12/2026: GET/PUT me/lunar-reminders (enabled,days_before0–30,reminder_timeH:i,version; GET thêm exists/push_ready), auth-self/CSRF/no-store/throttle30. Migration000044, auto-events cá nhân được quản lý riêng. Inbox scoped bổ sung chỉ mùng1/rằm của chính auth (personal_lunar flag); không mở dữ liệu cá nhân khác. Chi tiết LUNAR_PUSH.md.

18/12/2026: Thu chi thêm created_by_name theo created_by gốc, CSV/XLSX thêm Người ghi, vẫn qua Book, không trả liên hệ. GET child-notifications + PUT child-notifications/{id}: feed nhật ký mới của recipient còn membership/share,12/trang/30ngày/no-store; xem CHILD_NOTIFICATIONS.md. Không gửi Push trong HTTP lưu nhật ký.

18/12/2026: API nhắc giấy tờ `GET/POST documents/{scope}/{space}`, `PUT/DELETE documents/{scope}/{space}/{id}` (personal/household), version và lead_days[]0–30 tối đa8mốc; xem [DOCUMENTS.md](DOCUMENTS.md). Calendar event thuộc giấy tờ không cho sửa/xóa trực tiếp. `GET children/{id}/export` from/to/images và context hiện hành, tối đa600nhật ký/200ảnh, auth/no-store/throttle6; trả nội dung/URL ảnh private cho PDF client, xem [JOURNAL_PDF.md](JOURNAL_PDF.md).

26/12/2026: Giấy tờ hỗ trợ `expires_on=null` (không có lịch nhắc), tệp private PDF/JPG/PNG tối đa5×10MiB, và chia sẻ tùy chọn một nhóm family đang liên kết với hộ. `GET documents/family_group/{id}` chỉ trả hồ sơ được chia sẻ; family members chỉ đọc/tải. `GET documents/{scope}/{space}/{id}/files/{file}` kiểm tra lại tenant/share và trả `private, no-store`; `download=1` tải tệp. POST/PUT multipart nhận `files[]`, `remove_file_ids[]`, `lead_days_json`; household record nhận `shared_family_group_id`. Xem [DOCUMENTS.md](DOCUMENTS.md).

26/12/2026: Link ngoài cho từng tệp giấy tờ là ngoại lệ có chủ đích của quyền đọc private: người quản lý tạo/liệt kê/thu hồi qua `documents/{scope}/{space}/{id}/files/{file}/shares`, link HTTPS 24 giờ. `POST document-shares/view` không đăng nhập, nhận token trong body, trả tệp no-store sau khi kiểm hạn và quyền người tạo. Bất kỳ ai có link đều xem/tải được; chi tiết, giới hạn và yêu cầu trusted proxy ở [DOCUMENTS.md](DOCUMENTS.md).

18/12/2026: POST `/family-administration/{family}/accounts/{user}/state` nhận deleted:boolean, confirm_name, current_password và revision, trả204/no-store; auth/CSRF/throttle6, phân cấp ManagedAccount. Restore tại family đã xóa. Directory thêm deleted/can_change_state; không trả epoch/path/password. Login và API chặn tài khoản đã xóa mềm, epoch phiên chống phiên cũ sống lại sau restore. Xem FAMILY_ACCOUNTS.md. Children link_accounts thêm username và nhận target viewer cùng không gian; không nhận tài khoản đã xóa cho liên kết mới, quyền tác giả/đích không được nâng.

## Push nền · 17/12/2026
GET `/push-subscriptions` có thêm status `{configured,enabled,automationEnabled,schedulerActive,sendHour}` chỉ metadata. Heartbeat active nếu batch kết thúc thành công trong15phút; không đồng nghĩa thiết bị đã nhận. publicKey chỉ xuất khi Push cấu hình/bật; private key không ra API.
POST `/push-subscriptions/test` nhận `{fingerprint}` SHA256hex64, Sanctum/CSRF/first-password và throttle3/phút. Chỉ gửi đăng ký thuộc auth;404 nếu không đúng chủ,410 nếu dịch vụ báo đăng ký hết hạn (thu hồi riêng thiết bị này),503 nếu chưa bật/lỗi provider;202 `{accepted:true}` chỉ xác nhận provider nhận yêu cầu. Không gửi nhiều người hoặc nhận user/endpoint tùy ý. Gửi qua nút chủ động trên thiết bị; payload test không chứa sự kiện/dữ liệu cá nhân.
Gửi Accept application/json. GET /health công khai kiểm tra SQL trả 200 {"status":"ok"}, lỗi kết nối trả 5xx. Gọi GET /sanctum/csrf-cookie (ngoài v1) trước đăng nhập hoặc nhận mã. Gửi cookie phiên và X-XSRF-TOKEN từ XSRF-TOKEN, cùng origin. Không gửi mã trên URL.

| Phương thức và đường dẫn | JSON vào | Kết quả |
|---|---|---|
| POST /login | username, password | 200 như /me, tối đa 8 lần/phút |
| GET /me | — | user (id, name, username, email nullable, contact fields của chính mình), spaces[], active. Mỗi không gian gồm type, id, name, role |
| PUT /me/space | type, id | 200 như /me. personal dùng id tài khoản hiện tại |
| PUT /me/password | current_password, password, password_confirmation | 204, thay mật khẩu và xóa phiên DB cũ |
| POST /logout | — | 204, hủy phiên |
| POST /spaces/{type} | name (1–80 ký tự) | 201 {id}, người tạo là owner |
| GET /spaces/{type}/{id} | — | members gồm user_id, name, role. invitations còn hạn chỉ có cho owner |
| PATCH /spaces/{type}/{id}/members/{user} | role | 204, owner thay quyền |
| DELETE /spaces/{type}/{id}/members/{user} | — | 204, owner gỡ người khác |
| POST /spaces/{type}/{id}/invitations | email, role | 201 {id,token}, chỉ owner |
| DELETE /spaces/{type}/{id}/invitations/{invite} | — | 204, owner thu hồi |
| POST /invitations/accept | email, token. Khách mới thêm name, username, password, password_confirmation | 204, dùng mã một lần, tài khoản đã có phải đăng nhập trước |

type trên URL là household hoặc family_group. role được gán là viewer hoặc member. Mật khẩu mới 12–72 ký tự. Mã 64 ký tự hex, hết hạn sau 48 giờ UTC. Trừ health, login và accept đều yêu cầu phiên. Lỗi JSON có message, 422 thêm errors theo trường. 401 chưa đăng nhập, 403 thiếu quyền, 404 ngoài phạm vi hoặc mã không dùng được, 409 trùng tài khoản/thành viên, 419 CSRF, 429 quá giới hạn.

## M2 • Lịch
Tiền tố /api/v1/calendar/{scope}/{space}/events. scope là personal, household hoặc family_group. space là ID tài khoản hiện tại, hộ hoặc nhóm tương ứng. Sanctum và CSRF như M1. Ngoài phạm vi trả 404. Viewer không sửa lịch. Member sửa sự kiện mình tạo, owner quản lý cả không gian.

- GET ?from=2025-07-01&to=2025-07-31&page=1 trả events và last_page. Tối đa 62 ngày gồm hai đầu. Phân trang 50 chuỗi trước khi tính lần lặp, có thể có trang rỗng. Mỗi chuỗi trả trường đã lưu, editable và occurrences gồm date, remind (DATE hoặc null), done của người gọi. Bao gồm ngày diễn ra hoặc ngày nhắc trong cửa sổ.
- POST gửi ví dụ bên dưới, trả 201 với id. PUT /{event} thay toàn bộ trường sau và trả 204. DELETE /{event} xóa chuỗi và trạng thái, trả 204.

```json
{"title":"Ngày giỗ","starts_on":"2025-07-24","recurrence":"lunar","missing_policy":"last","leap_policy":"both","lead_days":3}
```

- starts_on từ 2000-01-01 đến 2099-12-31. recurrence nhận once, daily, weekly, monthly, yearly, lunar. missing_policy nhận skip hoặc last. leap_policy nhận regular, leap hoặc both. lead_days nhận null hoặc số nguyên 0–30.
- PUT /{event}/reminder với {"date":"2025-07-24","action":"done"} trả 204. Mọi người có quyền đọc chỉ đổi trạng thái của mình. action nhận done, reset hoặc snooze tới ngày mai giờ Việt Nam. Ngày không thuộc chuỗi hoặc hoãn ngoài giới hạn trả 422.

## M2b • Tùy chọn cá nhân
GET /api/v1/me và POST /api/v1/login trả thêm user.calendar_basis. PUT /api/v1/me/calendar-basis yêu cầu Sanctum và CSRF, chỉ chấp nhận {"calendar_basis":"solar-term"} hoặc {"calendar_basis":"lunar-month"}. Trả 204 khi cập nhật, 401 nếu chưa đăng nhập, 422 nếu có trường khác hay giá trị sai. Không nhận user_id, ngày sinh hoặc năm sinh. Không có API luận giải.

## Hồ sơ cá nhân
PUT /api/v1/me/profile dùng cùng phiên Sanctum và CSRF. Gửi name (1–80 ký tự), username/email nullable và các trường liên hệ tùy chọn; current_password nếu thay đổi username/email. Chỉ áp dụng với chính tài khoản đang đăng nhập. Trả 200 như GET /me, 401 khi thiếu phiên, 422 khi sai mật khẩu, username/email trùng hoặc có trường ngoài danh sách, 429 khi vượt hạn mức 6 lần/phút. Đổi email xóa trạng thái xác minh, kết thúc các phiên database cũ. Chưa có dịch vụ xác minh hộp thư qua email.

## M3 · Session Sanctum, CSRF khi ghi, tiền tố /api/v1
- POST /calendar/{scope}/{space}/notifications nhận page từ 1 và after từ 0, đều tùy chọn. Đồng bộ tối đa 50 sự kiện, trả next làm after tiếp theo đến khi null. items gồm id, event_id, occurrence, due_on, title, read_at. Có unread, last_page, 15 dòng/trang. Chỉ người nhận trong phạm vi còn quyền, kể cả viewer. Cửa sổ hiển thị 30 ngày.
- PUT /calendar/{scope}/{space}/notifications/{item} không cần body, đánh dấu đã đọc, 204. Ngoài phạm vi hoặc khác người trả 404.
- GET /push-subscriptions trả publicKey hoặc null khi tắt, devices là các fingerprint của mình. POST cùng URL nhận endpoint, keys.p256dh và keys.auth theo PushSubscription JSON. Trả 204, 409 khi thiết bị đã thuộc tài khoản khác, 503 nếu tắt, 429 khi giới hạn. DELETE cùng URL nhận fingerprint, chỉ gỡ của mình, trả 204. POST /logout nhận thêm fingerprint tùy chọn để thu hồi thiết bị, dự phòng dùng giá trị trong session. Chung cho các route có 401, 419 hoặc 422 khi phiên, CSRF hoặc đầu vào không hợp lệ.

## M4 · /api/v1/finance/{scope}/{space}
Sanctum session, CSRF khi ghi. scope chỉ nhận personal hoặc household. space là ID chính người đăng nhập hoặc ID hộ có membership hiện hành. Trả Cache-Control private, no-store. Chủ sổ có toàn quyền. Thành viên được ghi và quản lý khoản hoặc lịch lặp do mình tạo. Viewer đọc báo cáo. Chỉ chủ sổ quản lý cấu hình, ví, danh mục, ngân sách và tải tệp.

| Method và đường dẫn tương đối | Request | Response |
|---|---|---|
| GET / | from, to dạng YYYY-MM-DD bao gồm hai đầu, page từ 1 | Khi tắt chỉ trả enabled false. Khi bật trả enabled, wallets, archived_wallets (chỉ chủ sổ, gồm số dư hiện tại), categories, archived_categories, income, expense, breakdown, month, budget, spent, rules, items, count và last_page. 20 khoản mỗi trang. Tổng và số dư là chuỗi VND nguyên |
| PUT settings | enabled boolean | 204. Lần bật đầu tạo danh mục gợi ý. Tắt dừng lịch lặp |
| POST wallets | name tối đa 60, kind cash hoặc account, opening nguyên có dấu | 204 |
| PUT wallets/{id} | name, kind cash/account, version | Chủ sổ sửa tên/loại ví đang dùng; số dư ban đầu không đổi; 204 |
| DELETE wallets/{id} | version | Chủ sổ lưu trữ mềm ví, giữ lịch sử và dừng lịch lặp liên quan; 204 |
| POST wallets/{id}/restore | version | Chủ sổ khôi phục ví đã lưu trữ; 204 |
| POST categories | name tối đa 60, kind expense hoặc income | 204 |
| PUT categories/{id} | name, version | Chủ sổ đổi tên danh mục cùng loại; 204 |
| DELETE categories/{id} | version | Chủ sổ ẩn danh mục khỏi lựa chọn mới, giữ nguyên tham chiếu/tên lịch sử giao dịch; 204 |
| POST categories/{id}/restore | version | Chủ sổ khôi phục danh mục đã ẩn; 204 |
| PUT budgets | month YYYY-MM-01, amount nguyên dương | 204, đặt hoặc thay hạn mức cả sổ |
| POST transactions | request_id UUID mới, kind income, expense hoặc transfer, wallet_id, amount, occurred_on, note tùy chọn tối đa 240, category_id cho thu chi hoặc to_wallet_id cho chuyển. monthly boolean tùy chọn cho thu chi | 204 |
| PUT transactions/{id} | Dữ liệu như khi tạo, thêm version hiện tại, bỏ request_id và monthly | 204, chỉ sửa lần này |
| DELETE transactions/{id} | version hiện tại | 204, xóa cả hai dòng nếu chuyển |
| POST sync | Không cần body, người có quyền ghi gọi khi mở sổ có kỳ đến hạn | more boolean, gọi tiếp khi true |
| DELETE recurring/{id} | Không cần body | 204, dừng kỳ sau |
| GET export/csv hoặc export/xlsx | from và to như GET, giới hạn 10 yêu cầu/phút | Tệp toàn kỳ, không giới hạn ở trang đang xem |

Mỗi cá nhân/hộ có tối đa một sổ tài chính; ví là các nguồn tiền bên trong sổ. Số tiền tối đa 999999999999 đồng. Ngày giao dịch từ 01/01/2000 đến hôm nay UTC+7. 401 hoặc 419 khi phiên không hợp lệ, 403 khi thiếu quyền, 404 khi ngoài phạm vi, ví/danh mục đã lưu trữ hoặc sổ tắt, 409 khi trùng tên cùng loại, UUID hoặc version cũ, 422 khi dữ liệu sai, 429 khi quá giới hạn, 503 khi lỗi truy vấn. Khi mất phản hồi hãy kiểm tra lại sổ trước khi gửi khoản mới.

## M5 · /api/v1/families/{family}
Session Sanctum và CSRF khi ghi. Kiểm tra membership hiện hành của đại gia đình và kiểm tra riêng thành viên nhóm chi. Viewer chỉ đọc trong phạm vi được phép. Phản hồi private, no-store. POST tạo kèo và nhóm trả 201 với id. Các thao tác ghi khác trả 204.

| Phương thức và đường dẫn tương đối | Dữ liệu và kết quả |
|---|---|
| GET activities | people gồm người có quyền ghi và tên hộ họ chọn đại diện nếu có, plans gồm các kèo, groups chỉ gồm nhóm chi của mình |
| PUT delegate | household_id là hộ mình làm chủ hoặc null để ngừng chia sẻ |
| POST plans | title tối đa 100 ký tự |
| GET plans/{plan} | plan, options và số phiếu, vote hiện tại, participants, tasks |
| POST plans/{plan}/options | day dạng YYYY-MM-DD từ 2000–2099, hour dạng HH:mm, place tối đa 120 ký tự |
| PUT plans/{plan}/vote hoặc choose | option_id. vote đổi phiếu của chính mình, choose dành cho chủ đại gia đình hoặc người tạo, kết thúc bình chọn |
| PUT plans/{plan}/attendance | status là yes, maybe hoặc no |
| POST plans/{plan}/tasks | title tối đa 120 ký tự |
| PUT plans/{plan}/tasks/{item} | done là boolean |
| POST expense-groups | title, plan_id tùy chọn, members gồm 2–100 phần có user_id và household_id tùy chọn đã được công bố. Phải gồm người tạo |
| GET expense-groups/{group} | creator, members và balance, expenses kèm shares, total, settlements và suggestions |
| POST expense-groups/{group}/expenses | request_id UUID mới, title, payer_id, amount VND nguyên dương, method là equal, percent, fixed hoặc weight, shares gồm user_id và units nguyên dương. equal dùng 1, percent cộng thành 10000, fixed cộng thành amount |
| DELETE expense-groups/{group}/expenses/{item} | Người ghi hoặc người tạo nhóm hủy khoản, giữ lịch sử |
| POST expense-groups/{group}/settlements | request_id UUID mới, recipient_id, amount đúng đề xuất hiện tại. Tài khoản gửi phải là bên trả |
| PUT expense-groups/{group}/settlements/{item} | status received hoặc rejected do người nhận, cancelled do người trả, chỉ áp dụng lúc pending |

Mỗi cá nhân/hộ có tối đa một sổ tài chính; ví là các nguồn tiền bên trong sổ. 401 hoặc 419 khi phiên lỗi, 403 khi thiếu quyền, 404 khi sai phạm vi hoặc ID ví/danh mục đã lưu trữ, 409 khi trùng yêu cầu hoặc version cũ, 422 nếu sai tỷ lệ, số tiền, thành phần hoặc đầu vào, 503 khi truy vấn lỗi. Không truyền ID ví M4.

POST /api/v1/finance/{scope}/{space}/category-presets bổ sung danh mục gợi ý vào sổ đang bật, chủ sổ thực hiện, trả 204. Không tạo khoản thu chi.

## M6 · /api/v1/tools/{scope}/{space}/{module}
module people chỉ nhận family_group, assets và vehicles chỉ household, bills nhận personal hoặc household. Quyền viết theo chính sách lịch, chủ không gian hoặc thành viên với bản ghi mình tạo. Viewer đọc. Xác thực session và CSRF khi ghi, no-store. Danh sách phân trang 30 dòng.
- GET / trả items, last_page, relationships. GET /{id} trả record, logs, consumption L/100km hoặc null, reminder và metadata attachments.
- POST / tạo name, details theo module, reminder tùy chọn. Trả 201 với id. PUT /{id} thêm version, trả 204. details cho người gồm birth, death, anniversary, note. Tài sản gồm purchased, warranty, maintenance, shop, serial, note. Xe gồm odo, next_km, insurance, inspection, maintenance, note. Hóa đơn gồm due, period, amount, note.
- reminder có date dương lịch đối chiếu, label tối đa 30, recurrence once, monthly, yearly hoặc lunar. Bỏ hoặc null để gỡ lịch liên kết. Mặc định nhắc trước 3 ngày, tháng âm thường, ngày thiếu dùng cuối tháng.
- POST /relationships và DELETE /relationships/{id} dành cho people. POST nhận from_person_id, to_person_id, kind parent hoặc spouse, không tự nối hoặc tạo chu trình.
- POST /{id}/logs dành cho vehicles hoặc bills. day, kind fuel, repair, maintenance hoặc payment, amount, UUID request_id. Xe yêu cầu odo, xăng yêu cầu millilitres, full tùy chọn. Nhật ký xe không được giảm odo hoặc ghi lùi trước ngày nhật ký hiện tại.
- POST /{id}/attachments nhận multipart file PDF, JPEG, PNG tối đa 2 MB, 5 tệp mỗi tài sản. GET /{id}/attachments/{file} tải qua quyền hiện tại.
Lỗi chung 401, 419, 403, 404, 409, 422 và 503 tương tự M4. M6 không có endpoint xóa hồ sơ hay lịch sử trong đợt này.

## Bổ sung M6
POST/PUT hồ sơ nhận reminders tùy chọn, mảng tối đa 8 phần tử label, date, recurrence. Không truyền thì giữ các nhắc bổ sung, truyền [] để gỡ. GET chi tiết trả reminders. DELETE hồ sơ nhận version. PUT /{id}/logs/{log} nhận version, amount, note để sửa chi phí; DELETE cùng URL nhận version. Chỉ xóa payment có chuyển kỳ khi đó là nhật ký mới nhất và due chưa bị sửa. Khi có due và period, ghi payment tự tăng đúng một kỳ, không căn theo ngày gửi. Thanh toán nhiều kỳ là nhiều thao tác chủ động.

## M7a · /api/v1/households/{household}/kitchen
Sanctum session, CSRF khi ghi, private no-store. Member và owner đọc/ghi mới, sửa/xóa món và bữa do mình tạo, owner sửa mọi bản ghi trong hộ. Viewer chỉ đọc. Thành viên có quyền ghi được cập nhật chung danh sách đi chợ. Kiểm tra membership hiện tại mỗi thao tác.

| Phương thức và đường dẫn | Dữ liệu |
|---|---|
| GET / | week YYYY-MM-DD, trả week thứ Hai, recipes, meals và shopping tuần đó |
| POST presets | Thêm 6 món gợi ý chưa có. Không ghi đè món đã sửa |
| POST recipes | name, minutes, servings, method tùy chọn, ingredients gồm name, quantity nguyên 1–100000, unit thuộc g/ml/quả/củ/bó/phần/miếng/thìa |
| PUT recipes/{id} | Như tạo, thêm version |
| DELETE recipes/{id} | version. 409 nếu món đang được dùng trong thực đơn |
| PUT meals | day, slot breakfast/lunch/dinner, recipe_id. Thêm version khi thay bữa đã có |
| DELETE meals/{id} | version |
| POST shopping/generate | week, tính lại nguyên liệu tuần, giữ mục tự thêm |
| POST shopping | week, name, quantity, unit, tạo mục manual |
| PUT shopping/{id} | checked boolean, version |
| DELETE shopping/{id} | version |

Thành công 200 khi đọc, 204 khi ghi. Lỗi 401/419 phiên hoặc CSRF, 403 thiếu quyền, 404 sai phạm vi/ID, 409 version cũ hoặc món đang dùng, 422 đầu vào/quota, 503 truy vấn. Tạo lại danh sách thay ID mục tự sinh, client phải đọc lại trước thao tác tiếp.

Khi payment chuyển kỳ hóa đơn, sự kiện hạn thanh toán được đặt một lần tại kỳ kế tiếp. Không dùng lặp tháng từ ngày 28/2 để suy ra những kỳ sau. Các lời nhắc khác giữ quy tắc người dùng chọn.

## M7b · /api/v1/households/{household}/kitchen/pantry
Mọi thành viên có quyền ghi của hộ được cập nhật tồn dùng chung. Viewer chỉ đọc. Kiểm tra membership tại mỗi yêu cầu, Sanctum/CSRF và private no-store.

| Phương thức | Dữ liệu và kết quả |
|---|---|
| GET / | items của hộ (tối đa 500), today Việt Nam. status là empty, expired, soon (trong 3 ngày kể cả hôm nay), fresh, undated |
| POST / | name tối đa 80, quantity nguyên 0–1000000, unit như căn bếp, expires_on dạng YYYY-MM-DD hoặc null, location fridge/freezer/shelf, note tối đa 240 tùy chọn, remind boolean |
| PUT /{id} | Dữ liệu như tạo, thêm version hiện tại |
| DELETE /{id} | version, xóa lô và nhắc |
| POST /{id}/consume | quantity nguyên dương không vượt tồn, version, trừ đúng một lần khi phiên bản khớp |

POST shopping/generate của M7a thêm use_pantry boolean tùy chọn, mặc định false. Tính phần thiếu theo ngày bữa, ưu tiên lô gần hạn, không trừ tồn trong DB. Tệp nhập hoặc đọc tự động từ hóa đơn chưa có. Lỗi 401/419, 403, 404, 409, 422, 503 tương tự căn bếp.

## M7c · /api/v1/households/{household}/kitchen/prices
GET nhận name (tìm chứa), unit và page tùy chọn. Trả items, last_page, count, 30 dòng/trang. Mỗi dòng có previous hoặc null, theo cùng tên và đơn vị qua toàn bộ lịch sử cùng hộ. Giá là tổng dòng, client tính đơn giá bằng số nguyên và so sánh theo đơn vị giống nhau.
POST nhận request_id UUID, image_hash SHA-256 hoặc null, shop tùy chọn, purchased_on từ 2000 đến hôm nay Việt Nam và rows 1–60 dòng. Mỗi dòng có name, quantity 1–1000000, unit như tủ lạnh, total VND nguyên dương tối đa 12 chữ số, add_to_pantry boolean, expires_on ngày hoặc null và location fridge/freezer/shelf. Trả 201 với saved và lots. Nhập không tạo lời nhắc tự động và không ghi vào ví.
DELETE /{id} đánh dấu hủy dòng giá, chỉ owner hoặc người tạo có quyền ghi. Tồn đã nhập giữ nguyên. GET bỏ dòng hủy khỏi cả danh sách và phép so sánh.
Quyền xem/ghi theo membership hộ, viewer chỉ đọc. Chặn nhập cùng hash hoặc request_id trong hộ bằng 409. Các dòng sai làm rollback cả lô, 422. POST giới hạn 12 lần/phút. API không nhận ảnh hoặc OCR text. Mã lỗi auth, quyền, phạm vi và DB giống căn bếp.

## M7d · /api/v1/households/{household}/items
GET nhận q (tên, phòng, tủ, ngăn), room, status all/home/lent/overdue và page tùy chọn. Trả items, rooms, count, last_page, today Việt Nam. Mỗi đồ có loan hiện tại hoặc null và loans lịch sử. 24 đồ/trang.
POST nhận name (100), room (60), cabinet/compartment tùy chọn (60), note tùy chọn (240). Tối đa 1000 đồ mỗi hộ. PUT /{id} nhận cùng dữ liệu và version. DELETE /{id} nhận version, chặn nếu đang mượn.
POST /{id}/lend nhận version, borrower (100), lent_on đến hôm nay, due_on ngày từ ngày mượn trở đi hoặc null, note tùy chọn. POST /{id}/return nhận version và returned_on từ ngày mượn đến hôm nay.
Member tạo đồ và quản lý đồ do mình tạo. Owner quản lý mọi đồ trong hộ. Viewer chỉ đọc. Sai phạm vi 404, thiếu quyền 403, phiên bản cũ hoặc trạng thái không phù hợp 409, dữ liệu sai/quota 422. Auth/CSRF, no-store, audit chỉ mã hành động, người, hộ và ID.

## M7e · Contacts
Sanctum + CSRF, /api/v1/households/{household}/contacts. GET trả items, count, last_page; q tối đa 100 ký tự tìm tên/đơn vị/điện thoại/địa chỉ/ghi chú, category, visibility và page; 24 mục/trang. POST tạo, PUT /{id} sửa, DELETE /{id} xóa trả 204. Ghi yêu cầu owner/member; member chỉ ghi liên hệ mình tạo. Người dùng phải còn trong hộ, chỉ thấy shared hoặc của mình; owner không có ngoại lệ đọc private. Chỉ tác giả thay visibility.
POST/PUT yêu cầu name≤100, category repair|garage|shop|service|other, visibility private|household; organization≤100, phone≤30, email≤100, website≤250 chỉ http/https, address≤240, note≤500 tùy chọn. PUT/DELETE bắt buộc version hiện hành. 404 ngoài hộ hoặc liên hệ không nhìn thấy; 403 không đủ quyền; 409 version cũ; 422 dữ liệu sai hoặc đủ 1000 mục/hộ; 503 lỗi DB đã lược nội dung. Cache-Control private,no-store. Không upload, import/export hoặc API gọi/gửi thư.

## M7f · Trips
Sanctum + CSRF, /api/v1/households/{household}/trips. GET nhận q≤100 tìm tên/điểm đến và page; trả items, count, last_page, 12 mục/trang, ngày khởi hành giảm dần. POST tạo, PUT /{id} sửa, DELETE /{id} xóa, PATCH /{id}/items/{itemUUID} đánh dấu. Các lần ghi trả 204. Tất cả phải còn membership đúng hộ. Owner/member đánh dấu từng việc; chỉ owner/tác giả sửa hoặc xóa; viewer chỉ đọc.
POST/PUT yêu cầu name≤100, starts_on YYYY-MM-DD trong 2000–2099, destination≤160 và note≤500 tùy chọn, items gồm 1–80 phần tử {id: UUID riêng biệt, text: chuỗi không trống≤160, checked: boolean}. PUT/DELETE/PATCH yêu cầu version hiện hành; PATCH thêm checked boolean. Items JSON do client gửi đầy đủ khi tạo/sửa, backend kiểm tra từng mục; không tin ID việc từ checklist khác. Tối đa 200 checklist/hộ. 404 ngoài hộ hoặc không có checklist/việc; 403 thiếu quyền; 409 version cũ; 422 dữ liệu sai hoặc đủ giới hạn; 503 DB lỗi đã lược thông tin. Cache-Control private,no-store, không có endpoint gửi nhắc hoặc sao chép dữ liệu sang thu chi.

## M7g · Countdowns
/api/v1/households/{household}/countdowns, Sanctum + CSRF. GET q≤100 (tên), status upcoming mặc định|past|all, page; trả items/count/last_page/today, mỗi item thêm days nguyên có dấu, 24/trang. Upcoming gồm target_on≥hôm nay; past giảm dần, các bộ lọc khác tăng dần theo target_on. Hôm nay và days tính theo Asia/Ho_Chi_Minh, không tin ngày client.
POST tạo, PUT /{id} sửa, DELETE /{id} xóa; trả 204. POST/PUT yêu cầu name≤100, target_on YYYY-MM-DD 2000–2099, category celebration|travel|goal|other, note≤500 tùy chọn. PUT/DELETE yêu cầu version. Membership hiện hành bắt buộc, owner/member tạo, owner/tác giả sửa/xóa, viewer chỉ đọc. 404 ngoài hộ hoặc không có mục, 403 thiếu quyền, 409 version cũ, 422 dữ liệu sai hoặc đủ 500 mục/hộ, 503 lỗi DB đã lược nội dung. API private,no-store, không endpoint gửi nhắc hoặc lặp năm.

## M7h · Savings
/api/v1/savings/{scope}/{space}, scope personal|household, Sanctum + CSRF. Book kiểm tra chủ cá nhân/membership hộ và enabled. GET khi sổ tắt trả {enabled:false}, không có số liệu; ghi khi tắt trả 409. GET khi bật trả enabled/items/count/last_page, q≤100 tìm tên, page; 24/trang. Goal gồm target và balance chuỗi nguyên, entry_count, version và trường metadata. POST tạo, PUT /{id} sửa, DELETE /{id} chỉ quỹ trống, trả 204. name≤100, target nguyên 1–999999999999, target_on bắt buộc có khóa nhưng nullable hoặc YYYY-MM-DD 2000–2099, note≤240 tùy chọn. PUT/DELETE cần version.
GET /{id}/entries trả lịch sử phân trang 24, amount chuỗi, ngày giảm dần/ID giảm dần. POST /{id}/entries cần version goal, kind deposit|withdraw, amount nguyên 1–999999999999, occurred_on 2000-01-01 đến hôm nay Việt Nam, request_id UUID, note≤240 tùy chọn. Goal version tăng sau ghi. UUID duy nhất trong sổ; lặp hoặc version cũ 409; số dư không âm và không vượt giới hạn. Owner/member tạo/góp, owner/tác giả quỹ rút/sửa/xóa; viewer chỉ đọc. 404 ngoài phạm vi/quỹ khác sổ, 403 thiếu quyền, 422 dữ liệu/giới hạn, 503 lỗi DB đã lược nội dung. Không endpoint sửa/xóa khoản ghi, không thay ví M4, không chuyển tiền. API private,no-store.

## M7i · Debts
/api/v1/debts, Sanctum + CSRF, Book personal suy ra auth()->id(), không có scope/user ID client. GET sổ tắt trả {enabled:false}; ghi tắt 409. GET sổ bật q≤100 tìm counterparty, page, trả enabled/items/count/last_page, 24/trang; principal/paid/remaining chuỗi nguyên, overdue dựa hôm nay Việt Nam, payment_count gồm cả đã hủy. POST tạo, PUT /{id} sửa, DELETE /{id} chỉ khi chưa có lịch sử; ghi trả 204. Fields counterparty≤100, direction lend|borrow, principal nguyên 1–999999999999, started_on 2000-01-01 đến hôm nay, due_on khóa bắt buộc nullable hoặc ngày≥started_on đến 2099-12-31, note≤240 tùy chọn. PUT/DELETE cần version; sau có lịch sử khóa gốc/chiều/ngày bắt đầu.
GET /{id}/payments phân trang 24, trả version nợ mới nhất, amount chuỗi và voided_at. POST /{id}/payments cần amount nguyên dương không vượt còn lại, paid_on trong ngày bắt đầu đến hôm nay Việt Nam, request_id UUID, version nợ và note tùy chọn. DELETE /{id}/payments/{payment} hủy bằng version nợ, giữ voided_at, tăng version và tính lại còn lại. Không có sửa giá trị khoản trả. UUID duy nhất trong sổ kể cả đã hủy. 404 bản ghi ngoài sổ/không tồn tại hoặc khoản đã hủy, 409 version/UUID/sổ tắt/lịch sử ngăn xóa, 422 dữ liệu/giới hạn, 503 DB đã lược nội dung. API private,no-store.

## M7j · Children
/api/v1/children mặc định hồ sơ tác giả từ auth, Sanctum/CSRF; hộ được đọc theo chia sẻ tùy chọn như phần bổ sung bên dưới. GET trả items hồ sơ, POST tạo name≤100, birth_on ngày 2000–hôm nay Việt Nam, note≤240; PUT /{id} sửa với version; DELETE /{id} yêu cầu version + confirmation khớp tên và xóa cascade. GET /{id}/records trả child/items/count/last_page, 24/trang, page. POST records, PUT /records/{record}, DELETE /records/{record} dùng version profile. Fields kind milestone|growth|school|vaccine, status planned|done, recorded_on≥birth_on đến 2099, title≤100, note≤500, height_cm/weight_kg nullable. Growth cần ít nhất một số đo dương; cm≤300 tối đa 1 số lẻ, kg≤500 tối đa 3 số lẻ (giới hạn nhập liệu, không phải tiêu chuẩn y tế). Loại khác bỏ số đo. Milestone/growth chỉ done, mọi done không tương lai. Không nhận owner từ client; shared_household_id tùy chọn được xác minh membership và chỉ tác giả quyết định. Không tự chia sẻ. Ngày sinh khóa khi còn nhật ký. 404 không quyền, 409 version cũ, 422 dữ liệu/giới hạn, 503 DB đã lược nội dung; API no-store. Không log dữ liệu sức khỏe.

## Vòng đời Quỹ / Nợ
Dưới root savings/{scope}/{space} hoặc debts: GET /{id}/export trả attachment JSON nhaminh-financial-v1 với record + entries toàn bộ, rate limit 10/phút. PUT /{id}/state cần version/closed boolean, chỉ owner sổ, tăng version; debt đóng chỉ khi trả đủ. DELETE /{id}/purge cần version/confirmation tên chính xác/password hiện tại, chỉ khi closed, rate limit 5/phút; hard-delete entries và cha, giữ audit metadata. Export/purge/state đều qua Book đang bật, chỉ chủ sổ. Closed chặn ghi qua endpoint cũ; DELETE cũ giữ quy tắc không có lịch sử. 403 sai vai trò, 404 ngoài sổ, 409 phiên cũ/chưa đóng/sổ tắt, 422 mật khẩu/tên sai hoặc nợ chưa trả đủ; không lộ mật khẩu hoặc SQL trong lỗi. Cache-Control private,no-store. JSON có dữ liệu riêng, không phải bản backup hệ thống hoặc tự nhập lại được.

## M8a · Bảo vệ phản hồi
API/Sanctum no-store cả lỗi, nosniff, DENY iframe, Referrer/Permissions Policy và CSP tối thiểu. QueryException trả 503 không SQL/bindings; log chỉ mã SQLSTATE. CORS không cho origin ngoài ứng dụng cùng origin. Disk private không phục vụ URL trực tiếp, endpoint file vẫn kiểm quyền như trước. Công cụ ops:check/backup/restore không có HTTP endpoint, operation_runs không lộ qua API người dùng. Trang kiểm tra thiết bị chỉ đọc health và cache local.

## Trả góp
Root `/api/v1/installments/{scope}/{space}`, scope personal|household. Sanctum/CSRF và Book đang bật bắt buộc. GET root (?month=YYYY-MM) trả enabled/items/today/month/summary{due,covered,remaining,actual}; tiền chuỗi. GET /{id} (?page) trả contract/periods/history/history_page/history_last_page. Mọi ID thuộc đúng sổ; kỳ thuộc đúng hợp đồng.
POST root tạo và PUT /{id} sửa: name, provider nullable, principal, total, terms (1–120), first_due_on, monthly_amount (bắt buộc có key, nullable), note; PUT thêm version. DELETE /{id} version, chỉ chưa có lịch sử. PATCH /{id}/periods/{period}: version, paid boolean. Nếu true thêm paid_on không tương lai, request_id UUID, note tùy chọn; false giữ lịch sử qua voided_at. Server lấy tiền từ kỳ.
GET /{id}/export (10/phút) JSON type installment, record/periods/entries; PUT /{id}/state {version,closed}; DELETE /{id}/purge (5/phút) {version,confirmation,password}. Ba endpoint này chỉ chủ sổ; đóng yêu cầu ghi đủ toàn hợp đồng, purge yêu cầu đã đóng. 403 sai vai trò, 404 sai tenant/hợp đồng/kỳ, 409 version/trùng/đã đóng hoặc sổ tắt, 422 dữ liệu/lịch sai. Xem docs/INSTALLMENTS.md; export M4 không bao gồm trả góp.

## Bổ sung dữ liệu trả góp thiếu ngày
GET trả góp có summary.undated (chuỗi VND, tổng chưa rõ ngày trong toàn sổ). period/history paid_on có thể NULL cho lịch sử nhập riêng, payment_id khác null vẫn là đã đóng. PATCH tích mới vẫn required paid_on và không chấp nhận NULL. Export giữ NULL nguyên trạng. Không có API import mới.

## Hồ sơ tài khoản/gia phả
PUT /me/profile giữ name/email và nhận birth_on nullable (1900..hôm nay Việt Nam), gender nullable male|female|other|unspecified, nickname nullable max60, national_id tùy chọn chuỗi 12 số hoặc clear_national_id true. Đổi email/CCCD cần current_password. Không truyền national_id giữ giá trị, clear xóa. /me và login/profile trả user.birth_on/gender/nickname/national_id_masked/avatar_url cho chính chủ; không trả national_id hoặc avatar_path.
GET/POST/DELETE /me/avatar: đọc/tải/xóa ảnh chủ, POST multipart avatar JPEG/PNG/WebP <=2MB/2048px, mutation 10/phút. GET /profile-avatars/{user}?family={id}: kiểm người xem/người được xem đều thành viên + share_avatar + liên kết, sai quyền 404. GET ảnh no-store/nosniff, tái mã hóa JPEG512, không URL tĩnh.
GET /me/profile-sharing trả items theo các family đang tham gia. PUT cùng root nhận items[{family_group_id,show_birth,show_gender,show_nickname,show_avatar}], 10/phút, chỉ consent của auth user. Sai family 404, enum/format sai 422.
PUT /tools/family_group/{space}/people/{id}/account {version,user_id nullable}: chỉ owner, tài khoản thuộc family, unique account trong cây (409 trùng/version); không tự bật share. GET tools people index/show thêm account_profile DTO whitelist theo consent; account_candidates chỉ owner, không có CCCD. Xem ACCOUNT_PROFILES.md.

## Trả góp · ghi nhiều kỳ
POST /api/v1/installments/{scope}/{space}/payments/batch:
{request_id: UUID, paid_on: YYYY-MM-DD, note?: string≤240, items:[{contract_id:int, period_id:int, version:int}]}.
items 1–120, period_id không trùng; ngày 2000-01-01 đến hôm nay Việt Nam. Không nhận trường tiền/book/creator trong items. Server xác định tiền và chủ sổ; owner quản lý toàn sổ, member chỉ khoản mình tạo, viewer 403. Cặp kỳ/hợp đồng sai hoặc chéo sổ 404; version cũ/đã tích/đã đóng/UUID đã dùng/sổ tắt 409; dữ liệu sai hoặc vượt 1000 lịch sử/hợp đồng 422. Thành công 204 private,no-store. Toàn nhóm atomic, tăng version một lần cho mỗi hợp đồng, không đổi ví M4. UUIDv5 cho các khoản thứ hai trở đi; xem INSTALLMENTS.md. Không có endpoint bỏ tích hàng loạt.

## Bé nhà mình · chia sẻ bổ sung (thay quy tắc chỉ owner đọc)
GET /children (?household=ID) trả items và households có thể chia sẻ. Không query: chỉ tác giả. Có household: membership bắt buộc, chỉ share đúng hộ. DTO thêm can_manage boolean, shared_household_id/name nullable. POST/PUT hồ sơ nhận shared_household_id nullable; vắng key khi PUT giữ nguyên, NULL thu hồi, ID phải là hộ auth owner/member. GET /{id}/records đọc nếu tác giả hoặc thành viên hộ share; query household ràng buộc đúng hộ nếu có. Mutation hồ sơ chỉ tác giả; nhật ký cho editor được cấp quyền như mục bổ sung bên dưới, chỉ đọc ghi trả 403; ngoài quyền đọc 404. Không cấp quyền đại gia đình. Chia sẻ một hộ/toàn bộ nhật ký, no-store/version/transaction. Xem CHILDREN.md.

## Bé nhà mình · quyền cùng cập nhật
POST/PUT hồ sơ thêm editor_ids (sometimes array/list max100, distinct integer IDs). Chỉ tác giả quản lý, user nhận quyền phải khác tác giả và có membership owner/member trong đúng shared_household_id; sai phạm vi 404, viewer/self/không hộ 422. [] thu hồi, vắng key giữ nguyên grants khi giữ hộ. Đổi/bỏ hộ cascade grants. DTO can_edit_records cho quyền nhật ký, editor_ids chỉ trả tác giả; households.members là danh sách ứng viên trong đúng hộ. Người có grant + role hiện tại owner/member CRUD /records qua profile đã kiểm quyền và version; không được PUT/DELETE profile. Viewer luôn chỉ đọc. Audit ghi cả chủ/actor, không nội dung. Xem CHILDREN.md.

## Metadata xe · migration 000029
POST/PUT /tools/household/{space}/vehicles nhận vehicle_type nullable car|motorcycle|electric_motorcycle và license_plate nullable chuỗi ASCII chữ/số/dấu cách/chấm/gạch tối đa20. Chuẩn hóa uppercase bỏ dấu phân cách, còn3–20 ký tự. PUT vắng key giữ nguyên; NULL xóa. Record/list thêm hai trường, tiền/chi tiết/nhắc giữ API cũ. Unique biển trong hộ, trùng409; metadata không hợp lệ hoặc đặt lên module khác422. Xe điện POST logs kind=fuel trả422, sửa chữa/bảo dưỡng như cũ; không tự ghi giao dịch hoặc sạc điện. Quyền qua Registry/CalendarScope và khóa hộ/version, không lookup biển số toàn hệ thống. Xem VEHICLES.md.

## Admin tài khoản đại gia đình
Năm route /api/v1/family-administration/{family}: GET directory; POST accounts; POST assignments; PUT admins/{user}; PUT households/{household}. Session/CSRF, scope theo family, admin capability tách owner hộ, role member/viewer, throttle/no-store. GET /me thêm user.must_change_password và spaces[].account_admin; chỉ tài khoản mới được provision buộc đổi mật khẩu (423), /me/password và /logout vẫn truy cập được. Nhận lời mời cũng chặn khi cờ bật. Payload/quyền/status ở [FAMILY_ACCOUNTS](FAMILY_ACCOUNTS.md).

## Admin sửa hồ sơ / reset tài khoản
GET directory family thêm can_manage, và với target quản lý được: birth_on/gender/nickname/avatar_url/must_change_password/revision. POST family-administration/{family}/accounts/{user}/profile (multipart), POST .../password, GET .../avatar; auth/CSRF, permission ManagedAccount và write throttle6/phút. Nội dung/điều kiện ở [FAMILY_ACCOUNTS](FAMILY_ACCOUNTS.md). Không schema/API đăng ký công khai mới, không trả CCCD/password hash/private path.

## Tên đăng nhập và liên hệ · 17/12/2026
Hợp đồng hiện hành tại [USER_IDENTITY.md](USER_IDENTITY.md): login chỉ username; email nullable, thêm hai điện thoại, mạng xã hội và thông tin thêm. /me không trả national_id_masked, profile từ chối national_id/clear_national_id; cột encrypted legacy giữ nguyên. Các mô tả CCCD ở phần lịch sử trước đây không áp dụng cho API hiện hành.

## Liên kết chi phí tiện ích với Thu chi
GET /api/v1/finance/{personal|household}/{space}/link-options trả các ví và danh mục chi còn hoạt động; yêu cầu sổ đã bật và quyền ghi, phản hồi private/no-store. Khi ghi nhật ký xe hoặc thanh toán khoản định kỳ, POST /api/v1/tools/{scope}/{space}/{vehicles|bills}/{id}/logs có thể gửi `record_expense=true`, `finance_wallet_id`, `finance_category_id`, `finance_request_id`. Server dùng cùng ngày/số tiền của nhật ký để tạo giao dịch expense; cả nhật ký và giao dịch nằm trong một transaction, kiểm tra lại quyền, ví/danh mục trong đúng sổ và chống UUID trùng. Không tự ghi cho nhật ký không có chi phí; nhật ký bé hiện không có trường tiền.

### Ghi chi tiện ích thực tế · mở rộng
POST /api/v1/households/{household}/kitchen/prices chấp nhận thêm `record_expense=true`, `finance_wallet_id`, `finance_category_id`, `finance_request_id`. Server cộng tổng các dòng đã xác nhận, tạo một expense cho tổng hóa đơn trong cùng transaction với lịch sử mua/tủ lạnh; không nhận/gửi ảnh hoặc OCR text. POST /api/v1/installments/{scope}/{space}/payments/batch chấp nhận cùng các trường liên kết; nếu được chọn, server cộng tiền các kỳ hợp lệ và ghi một expense cho nhóm kỳ trong cùng transaction. Bỏ tùy chọn thì các luồng giữ hành vi cũ, không tự thay đổi ví.

### Bổ sung Thu chi cho bản ghi đã lưu
- `PUT /tools/{scope}/{space}/{module}/{id}/logs/{log}` nhận thêm `record_expense`, `finance_wallet_id`, `finance_category_id`, `finance_request_id` để bổ sung một giao dịch chi cùng sửa nhật ký chưa liên kết.
- `POST /installments/{scope}/{space}/{contract}/payments/{payment}/finance` bổ sung kỳ đã tích, còn hiệu lực và có `paid_on`; body: `wallet_id`, `category_id`, `request_id`.
- `POST /households/{household}/kitchen/prices/{batch}/finance` bổ sung tổng hóa đơn còn hiệu lực; body: `wallet_id`, `category_id`, `request_id`.
- Các endpoint khóa bản ghi nguồn, kiểm quyền và scope finance book, chống ghi lặp qua liên kết và request UUID. GET chỉ trả boolean `finance_linked`, không trả ID giao dịch. Lịch sử trả góp không rõ ngày đóng không được gán ngày tự động.

### Phân trang tiện ích
- `GET /tools/{scope}/{space}/{module}?page=N` trả tối đa 30 hồ sơ và `count`, `last_page`.
- `GET /tools/{scope}/{space}/{module}/{id}?logs_page=N&logs_kind=all|fuel|repair|maintenance|payment` trả 20 nhật ký, `logs_page`, `logs_last_page`, `logs_count`; tổng chi phí sửa chữa/bảo dưỡng và tiêu hao vẫn tính trên toàn bộ log phía server.

`PATCH /installments/{scope}/{space}/{contract}/periods/{period}` khi `paid=true` nhận tùy chọn `record_expense`, `finance_wallet_id`, `finance_category_id`, `finance_request_id`. Bật tùy chọn sẽ ghi một expense bằng số tiền kỳ và `paid_on`, trong cùng transaction với payment; mặc định không tạo giao dịch. Chỉ nhận trên sổ personal/household đang bật và kiểm tra quyền Book.

## Trang chủ và nhắc riêng · API000040
- POST/PUT calendar/{scope}/{space}/events: thêm reminder_time HH:mm (mặc định08:00), reminder_repeat_days 0/1/3/7(mặc định0); thiếu trường PUT giữ cũ. Đổi cấu hình nhắc reset chuỗi sau xác nhận. GET events và inbox trả reminder_time; scope/quyền/CSRF như trước.
- GET children/memories?household=ID hoặc family_group=ID: chỉ đọc những hồ sơ được phép trong scope; personal không gửi owner. Trả today và tối đa6items gồm id,child_id,child_name,title,note,recorded_on,years_ago,cover(mime,url private) hoặc null. Không nhận ngày/năm tùy ý và không cache. Xem docs/HOME_FEATURES.md.
# Thu chi · lọc danh mục và ghi chú · 20/12/2026

GET `/api/v1/finance/{personal|household}/{space}` và GET `.../export/{csv|xlsx}` nhận thêm `category_id` nullable integer và `q` nullable string tối đa 100 ký tự. Kết hợp AND với khoảng `from`/`to`. Danh mục phải thuộc Book đã cấp quyền (kể cả đã ẩn); ngoài sổ trả 404. `q` tìm chuỗi trong ghi chú, escape ký tự wildcard. Lọc trước phân trang 20 dòng, tổng thu/chi và breakdown; export dùng cùng bộ lọc. Số dư ví và ngân sách tháng vẫn tính theo quy tắc toàn sổ. Giữ quyền export chỉ chủ sổ và private/no-store.

Danh mục chi Hiếu hỉ nằm trong Categories::ITEMS hiện có. Migration 000048 chỉ thêm vào sổ còn thiếu, giữ danh mục Hiếu hỉ/Hiếu hỷ đã tồn tại hoặc đã ẩn, không phân loại lại giao dịch cũ. Không có module/API sổ hiếu hỉ độc lập.
# Giao diện tài khoản · 20/12/2026

PUT `/api/v1/me/appearance` nhận duy nhất `{color_theme: jade|blue|purple|rose|orange|brown}`, trả 204 private/no-store. Auth/CSRF, throttle20/phút; khóa user và chỉ cập nhật tài khoản đăng nhập, không nhận ID user hoặc scope. GET `/me` thêm `user.color_theme` mặc định jade. Không ghi thay người khác. Xem docs/APPEARANCE.md.
# Trang chủ · Tổng Thu chi · 20/12/2026

GET `/api/v1/finance/{personal|household}/{space}/home-summary`: auth/Book hiện hành/throttle60/private-no-store, không query ngày/owner từ client. Sổ tắt enabled:false. Khi bật trả today/month_from, sáu tổng chuỗi VND income_today, expense_today, income_yesterday, expense_yesterday, income_month, expense_month. UTC+7, tháng từ ngày1 đến hôm nay; không chuyển ví, không tự sync recurring. Không cho đại gia đình hoặc đọc sổ khác. Xem docs/HOME_FINANCE.md.
# Ảnh giao dịch · 20/12/2026

POST transactions và POST transactions/{id} (_method=PUT) trong finance/{personal|household}/{space} nhận multipart photos[], remove_photo_ids[] và video_uploads[index][id,total] cùng payload cũ, tổng tối đa6ảnh/video. Video tải trước qua POST .../media-uploads/{UUID}: multipart offset,total,media; trả offset/complete, ràng buộc auth/Book/UUID/total, MP4/WebM/MOV <=100MiB. GET report thêm media_limits.video_bytes/part_bytes để client chia đoạn. JSON/204 cũ giữ nguyên. Danh sách thêm photos:[{id,mime,url}]. GET .../transactions/{id}/photos/{photo} (?download=1) kiểm Book/transaction/photo/enabled và membership hiện tại, Content-Type theo MIME đã kiểm, private/no-store/nosniff; không trả path. Không sao chép tệp qua nhân bản/recurring hoặc export CSV/XLSX. Ghi throttle60, chunk/fileGET120. Xem docs/FINANCE_PHOTOS.md.
# Bóng đá đang diễn ra · 20/12/2026

GET football/{league}/results mở rộng nhận trận live bên cạnh FT/AET/PEN: thêm live boolean, status phút/hiệp theo nguồn, tỷ số tạm homeGoals/awayGoals. Live đứng trước kết quả đã kết thúc. Fixtures vẫn chỉ trận chưa bắt đầu, giữ kickoff cho nhắc trước trận. Cache results/live-detail30giây, còn lại180giây; UI results tự tải mỗi60giây khi đang xem và không mở detail. Cùng endpoint/quyền/no-store cũ, không nguồn mới hoặc gửi Push. docs/FOOTBALL.md thay mô tả chỉ FT trong phần lịch sử.
