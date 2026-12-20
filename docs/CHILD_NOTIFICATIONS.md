# Thông báo nhật ký bé mới

19/12/2026: người dùng chọn hiện chi tiết Push. Payload mới có tên bé, tiêu đề và ngày nhật ký; kiểm lại quyền recipient trước tạo nội dung, không ghi chú/số đo/ảnh. Thay phần màn khóa chung ở mô tả18/12 bên dưới; cần SW mới. Không log payload hoặc gửi thử thay người dùng. Xem docs/PUSH.md.

## Hành vi
- Thêm nhật ký cho hồ sơ đang chia sẻ đại gia đình tạo thông báo cho thành viên hiện tại, trừ chính người tạo. Tài khoản xóa mềm không nhận; hồ sơ không chia sẻ không phát thông báo.
- Chỉ record mới (kể cả ghi bù/lịch dự kiến); sửa/xóa/thêm media không báo lại, chia sẻ sau không phát hồi tố. HTTP chỉ ghi notice cùng transaction, không gọi Push. Form tạo có hint.
- Trung tâm Thông báo hiển thị các nhật ký được chia sẻ với recipient ở mọi không gian; lời nhắc lịch vẫn theo không gian. Badge cộng hai loại,12mục/trang/30ngày; tải mỗi60giây khi app đang nhìn và khi quay lại.
- Từ 19/12, cả Xem nhật ký và Push mới mở hộp thoại chỉ đọc ngay trên màn hiện tại, không đổi không gian. GET `/api/v1/child-notifications/{id}` kiểm lại quyền qua ChildNotices::visible theo ID thông báo của người nhận, trả một nhật ký và URL media riêng qua quyền đại gia đình. Không phụ thuộc tiêu đề, trang hoặc quyền chủ hộ. Đọc thành công mới PUT đánh dấu. Nếu mất quyền hoặc hết 30 ngày, GET trả 404.

## Push và quyền
- Batch CLI hiện có xử lý tối đa100cặp chờ/5job mỗi batch, cần Push/scheduler và subscription opt-in trước lúc tạo notice. Không thêm cron endpoint/bật cấu hình/đổi VAPID hay gửi thử.
- Chỉ notice chưa đọc trong24giờ; unique notice/device, claim trước I/O, tối đa3lần thử, backoff5/10phút cho mạng/429/5xx;404/410 xóa subscription. Gửi gián đoạn giữ failed, không replay mù. Có thể chậm theo worker hoặc không nhận do mạng/quyền thiết bị.
- Trước feed/đọc/xếp/gửi, kiểm lại record/profile/share/membership chủ hồ sơ và người nhận còn hoạt động. Rời nhóm hoặc xóa record chặn lần đọc/gửi kế tiếp. Không thu hồi gói đã gửi. SW chuyển childNoticeId qua MessageChannel, không đưa ID vào URL hay localStorage. Push cũ thiếu ID mở Thông báo như trước.
- Migration000043: notice chỉ ID recipient/record/family và read_at/timestamps; FK cascade record/family/user→notice→delivery, subscription→delivery, unique(record,user), unique(notice,device). Dọn100notice quá30ngày/batch. Không cache API/SW.

## API và kiểm tra
GET `/api/v1/child-notifications?page=1`: items(id,read_at,created_at,family_group_id,family_name,child_id,child_name,title,recorded_on),unread,last_page, chỉ recipient auth hiện còn quyền. PUT `/api/v1/child-notifications/{id}`: auth/CSRF/throttle60,204/404, chỉ notice mình còn quyền. No-store.

Migration đã áp dụng local. Syntax PHP, route:list, vue-tsc/build PWA đạt. Không test/lint/worker/gửi thử hoặc tạo dữ liệu thật, chưa UAT thiết bị. Cần kiểm private/share, editor khác owner, loại actor, viewer/cross-family/revoke/soft-delete, đọc trước gửi, media sau create, ghi bù, dedup/retry và đóng PWA.
