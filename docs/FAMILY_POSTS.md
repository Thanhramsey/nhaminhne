# Góc chia sẻ · 20/12/2026

## Ảnh và video · 22/12/2026

Theo yêu cầu mới, tạo/sửa bài có Thư viện/Chụp ảnh, preview và gỡ tệp. Cho đăng chỉ ảnh/video hoặc kèm chữ. Tối đa6tệp/bài; ảnh dùng receiptImage/ChildPhoto JPEG1600px bỏ metadata, video MP4/WebM/MOV100MiB giữ byte/metadata gốc, codec phát phụ thuộc OS. Camera hiện chụp ảnh, không quay video. Viewer ảnh/video dùng lại JournalMedia/BiggerPicture với nhãn bài chia sẻ, không truy vấn nhật ký bé. Thẻ hình responsive, ảnh/video không tràn dialog.

POST families/{family}/posts/media-uploads/{UUID} nhận offset,total,media, trả offset/complete; kiểm membership actor, khóa family/user, private post-video-parts/authID/hash(family:UUID:total).part. Tối đa6stage/user, dọn stage quá24h khi tạo tải mới, đoạn theo PHP và throttle120/phút. Giữ UUID/offset khi thử lại, có Dừng tải; không tự replay bài. GET feed thêm media_limits và photos[{id,mime,url}], chỉ query metadata của10bài hiện tại. Chunk không tạo bài.

POST bài hoặc POST posts/{post} (_method=PUT) nhận multipart body, request_id/create hoặc version/edit, photos[], video_uploads[index][id,total], remove_media_ids[]. Chỉ tác giả gắn/gỡ, tối đa6 sau gỡ, MIME kiểm server, stage phải đúng auth/family/UUID/total. Metadata và bài cùng transaction, không retry DB tự động khi có file; rollback dọn file mới, commit dọn stage và file gỡ. Soft-delete bài giữ tệp private, người đọc không truy cập được, chưa có restore/purge UI. Không gắn tệp vào phản hồi hoặc Push.

GET posts/{post}/media/{media} (?download=1) kiểm membership actor/tác giả, tác giả chưa xóa mềm, bài chưa xóa và đúng media parent. Binary private/no-store/nosniff, tên tải trung tính, hỗ trợ Range qua BinaryFileResponse. Không URL public/CDN/symlink. Migration000052 tạo family_post_media FKpost cascade, path unique, MIME/upload_uuid, indexpost/id và uniquepost/upload. Down chặn khi còn tệp. Quy ước chưa có tệp trong bản đầu bên dưới được thay bằng bổ sung này.

Đã migrate riêng local, không seed/đăng bài/upload dữ liệu thật. Cần UAT quyền chéo family/revoke/xóa mềm, lỗi mạng, rollback/file quota, phát/seek/download trên iOS/Android. Không chạy test/lint theo yêu cầu.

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
