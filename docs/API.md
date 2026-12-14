# REST /api/v1
Gửi Accept application/json. GET /health công khai kiểm tra SQL trả 200 {"status":"ok"}, lỗi kết nối trả 5xx. Gọi GET /sanctum/csrf-cookie (ngoài v1) trước đăng nhập hoặc nhận mã. Gửi cookie phiên và X-XSRF-TOKEN từ XSRF-TOKEN, cùng origin. Không gửi mã trên URL.

| Phương thức và đường dẫn | JSON vào | Kết quả |
|---|---|---|
| POST /login | email, password | 200 như /me, tối đa 8 lần/phút |
| GET /me | — | user (id, name, email), spaces[], active. Mỗi không gian gồm type, id, name, role |
| PUT /me/space | type, id | 200 như /me. personal dùng id tài khoản hiện tại |
| PUT /me/password | current_password, password, password_confirmation | 204, thay mật khẩu và xóa phiên DB cũ |
| POST /logout | — | 204, hủy phiên |
| POST /spaces/{type} | name (1–80 ký tự) | 201 {id}, người tạo là owner |
| GET /spaces/{type}/{id} | — | members gồm user_id, name, role. invitations còn hạn chỉ có cho owner |
| PATCH /spaces/{type}/{id}/members/{user} | role | 204, owner thay quyền |
| DELETE /spaces/{type}/{id}/members/{user} | — | 204, owner gỡ người khác |
| POST /spaces/{type}/{id}/invitations | email, role | 201 {id,token}, chỉ owner |
| DELETE /spaces/{type}/{id}/invitations/{invite} | — | 204, owner thu hồi |
| POST /invitations/accept | email, token. Khách mới thêm name, password, password_confirmation | 204, dùng mã một lần, tài khoản đã có phải đăng nhập trước |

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
PUT /api/v1/me/profile dùng cùng phiên Sanctum và CSRF. Gửi name (1–80 ký tự), email và current_password nếu thay đổi địa chỉ. Chỉ áp dụng với chính tài khoản đang đăng nhập. Trả 200 như GET /me, 401 khi thiếu phiên, 422 khi sai mật khẩu, email trùng hoặc có trường ngoài danh sách, 429 khi vượt hạn mức 6 lần/phút. Đổi email xóa trạng thái xác minh, kết thúc các phiên database cũ. Chưa có dịch vụ xác minh hộp thư qua email.

## M3 · Session Sanctum, CSRF khi ghi, tiền tố /api/v1
- POST /calendar/{scope}/{space}/notifications nhận page từ 1 và after từ 0, đều tùy chọn. Đồng bộ tối đa 50 sự kiện, trả next làm after tiếp theo đến khi null. items gồm id, event_id, occurrence, due_on, title, read_at. Có unread, last_page, 15 dòng/trang. Chỉ người nhận trong phạm vi còn quyền, kể cả viewer. Cửa sổ hiển thị 30 ngày.
- PUT /calendar/{scope}/{space}/notifications/{item} không cần body, đánh dấu đã đọc, 204. Ngoài phạm vi hoặc khác người trả 404.
- GET /push-subscriptions trả publicKey hoặc null khi tắt, devices là các fingerprint của mình. POST cùng URL nhận endpoint, keys.p256dh và keys.auth theo PushSubscription JSON. Trả 204, 409 khi thiết bị đã thuộc tài khoản khác, 503 nếu tắt, 429 khi giới hạn. DELETE cùng URL nhận fingerprint, chỉ gỡ của mình, trả 204. POST /logout nhận thêm fingerprint tùy chọn để thu hồi thiết bị, dự phòng dùng giá trị trong session. Chung cho các route có 401, 419 hoặc 422 khi phiên, CSRF hoặc đầu vào không hợp lệ.
