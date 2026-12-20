# Góc chia sẻ · 20/12/2026

Theo yêu cầu mới, mỗi tài khoản có vùng bài viết cá nhân và phản hồi trong đại gia đình. Người dùng đồng ý chọn nơi chia sẻ cho từng bài. Đây là mở rộng phạm vi so với kế hoạch trước đây chưa có bảng tin.

Chọn một đại gia đình ở Góc chia sẻ rồi Viết bài. Dialog nhắc lại tên nơi chia sẻ. Mỗi bài chỉ thuộc một nhóm. Bài của tôi lọc theo auth; bấm tên người đăng để lọc bài của họ.

## Quyền

- Mọi tài khoản còn membership, kể cả vai trò Chỉ xem, được đăng và phản hồi trong module này theo yêu cầu mọi tài khoản. Không thay đổi quyền viewer của module khác.
- Mỗi request kiểm membership hiện tại của actor. Chỉ đọc bài/phản hồi nếu tác giả vẫn còn membership và tài khoản chưa xóa mềm.
- Chỉ tác giả sửa/xóa nội dung của mình. Bài sửa/xóa kiểm version, tạo bài và phản hồi có request_id UUID chống gửi trùng. Không tự replay thao tác ghi.
- Ghi khóa family, membership và actor trước bản ghi. Audit chỉ action/ID, không nội dung. Xóa đánh dấu deleted_at, chưa có UI khôi phục.
- Phân trang cursor 10 bài/20 phản hồi. API private no-store, không lưu nội dung trong trình duyệt hoặc SW. Vue render text, không nhúng HTML.

## Tách khỏi Bé nhà mình

Bài viết gắn tác giả và đại gia đình, không gắn child_profile. Nhật ký bé giữ quyền share/editor/link riêng, không được tự sao chép hoặc mở quyền qua bài đăng. Chưa có tệp, Push, tag, thích hay tin nhắn. Dùng tên/initials, chưa dùng avatar tài khoản để giữ nguyên consent.

## API

- GET/POST families/{family}/posts, GET nhận before, author, q tối đa 80 ký tự. POST có body tối đa 3000 và request_id UUID.
- PUT/DELETE posts/{post}, version bắt buộc. PUT có body.
- GET/POST posts/{post}/replies, GET có before, POST có body tối đa 1000 và request_id UUID.
- DELETE posts/{post}/replies/{reply}, chỉ tác giả.
- GET trả items và next nullable. DTO có id, author_id, author, body, created_at, can_edit và version với bài.
- 404 khi nội dung/nhóm không truy cập được, 403 khi sửa nội dung người khác, 409 khi version/request xung đột, 503 khi chưa có schema.

Migration 000047 tạo family_posts và family_post_replies. Đã áp dụng riêng trên local, không seed hoặc sửa dữ liệu cũ. Rollback chặn khi có nội dung.

## Nghiệm thu còn thiếu

Không chạy test/lint hoặc đăng bài thay người dùng. Khi được yêu cầu kiểm thử, cần tài khoản giả cho chéo nhóm, revoke, xóa mềm tác giả, viewer, sửa bài người khác, ID phản hồi khác bài, version cũ, request_id lặp và XSS dạng văn bản.
