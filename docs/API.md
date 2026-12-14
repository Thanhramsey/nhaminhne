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
