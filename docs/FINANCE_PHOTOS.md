# Camera, ảnh và video giao dịch

## Bổ sung video · 21/12/2026

Thu chi hỗ trợ ảnh và video khi tạo/sửa giao dịch, tổng tối đa6tệp. Chọn video từ Thư viện (MP4/WebM/MOV,100MiB/tệp), xem trước, gỡ trước/sau lưu. Có tiến trình tải và Dừng tải. Nút camera hiện chụp ảnh, không quay video. Nhấn Lưu mới tải video và ghi giao dịch; lỗi tải giữ form và offset để thử lại, không tự ghi tiền hoặc tự replay request ghi. Các đoạn đã nhận có thể được gửi lại khi mất response; không tự tạo UUID khác.

Chunk POST finance/{personal|household}/{space}/media-uploads/{UUID} kiểm Book đã bật/quyền ghi, throttle120/phút, offset/total và giới hạn đoạn theo PHP. Staging private finance-video-parts/authID/hash(Book:UUID:total).part; tối đa6stage/user, stage quá24h được dọn khi tạo lượt tải mới. Không gắn vào giao dịch hoặc trả URL ở bước chunk. Server kiểm MIME bằng finfo sau khi đủ byte và kiểm lại lúc gắn. Khi lưu giao dịch, video_uploads[{id,total}] phải trỏ đúng stage auth/Book đủ byte; unique(book_id,upload_uuid) chặn gắn lại. Copy file private finance-media, metadata trong transaction; rollback dọn file mới và giữ stage để thử lại, commit mới dọn stage/gỡ file cũ.

Migration000051 thêm mime và upload_uuid vào bảng hiện có, ảnh cũ mặc định image/jpeg. Endpoint photos cũ giữ URL và hỗ trợ Content-Type video/Range từ BinaryFileResponse; gallery ảnh/video dùng viewer hiện có, hỗ trợ tải xuống. Video giữ nguyên byte và metadata, không transcoding; MOV/HEVC phát được hay không phụ thuộc thiết bị/codec. CSV/XLSX không nhúng tệp; recurring/duplicate không sao chép tệp. Quy tắc tổng6ảnh/video ở mục này thay giới hạn6ảnh bên dưới.

Migration000051 đã áp dụng local; PHP syntax và route:list đạt. Không upload tệp thật/test/lint; chưa UAT playback/seek/retry/cross-tenant hoặc giới hạn proxy/hosting. TypeScript/build được ghi ở IMPLEMENTATION_STATUS.md.

Nhật ký bé có nút Chụp ảnh cạnh chọn ảnh/video hiện có. Chụp xong đưa vào hàng đợi upload, lưu nhật ký rồi tải qua endpoint media cũ. Không tạo nhật ký thiếu nội dung hoặc tự lưu khi người dùng chưa bấm Lưu. Không thay giới hạn/video/phân quyền của Bé.

ImageSourcePicker dùng capture=environment trên thiết bị touch. Camera gốc và việc xác nhận ảnh do trình duyệt/hệ điều hành quyết định; một số trình duyệt vẫn đưa lựa chọn tệp. Máy tính hỗ trợ getUserMedia và secure context có preview webcam, chụp và đính kèm; không audio. Không có quyền khi chưa chạm nút. Stop mọi track khi đóng/hủy/unmount; stream đến muộn sau hủy cũng stop. Camera không khả dụng có chọn tệp dự phòng. Không tự bật micro hoặc tải camera nền.

Thu chi: khi tạo/sửa giao dịch có Chụp ảnh/Thư viện, ảnh xem trước và gỡ tệp. Tối đa6 ảnh/giao dịch. Client đọc ảnh tối đa20MiB, chuẩn hóa JPEG1600px và tối đa1MiB/tệp trước gửi; không hỗ trợ đọc mọi định dạng HEIC trên mọi trình duyệt. Server xác minh image/jpeg/png/webp <=5MiB/4096px rồi tái mã hóa JPEG1600px qua ChildPhoto::store với directory finance-photos. Giữ EXIF orientation khi nguồn có và extension EXIF hỗ trợ; metadata khác bị loại. Thực tế còn phụ thuộc giới hạn upload/post của PHP/proxy.

Migration000050 tạo finance_transaction_photos (id,book_id,transaction_id,path,created_at). FK ghép transactions(book_id,id) cascade khi xóa, path unique, index book/transaction/id. Migration mới tạo bảng trống, không đọc hoặc nhập ảnh thật. Down chặn khi còn ảnh.

POST finance/{scope}/{space}/transactions hoặc POST .../transactions/{id} với _method=PUT: FormData fields giao dịch như cũ, photos[] và remove_photo_ids[]. JSON cũ vẫn được hỗ trợ, không thay response204. Scope chỉ personal/household, Book đã bật, version/UUID hiện có, owner hoặc member đúng creator, viewer không ghi. Kiểm ID ảnh gỡ thuộc giao dịch/sổ hiện tại; giới hạn6 tính sau các ID gỡ. Dữ liệu và metadata cùng DB transaction; rollback dọn file mới, chỉ dọn file đã gỡ sau commit. Dọn vật lý thất bại giữ orphan private cho bảo trì, không biến lần ghi đã commit thành lỗi/replay. Không log đường dẫn/nội dung/tiền.

GET finance/{scope}/{space}/transactions/{id}/photos/{photo}?download=1 kiểm lại Book/membership/enabled và cặp transaction-photo; ảnh JPEG no-store/nosniff, không URL public/symlink. Download trả filename trung tính. Danh sách Thu chi chỉ tải metadata ảnh của20 dòng hiện tại; DTO chỉ id,mime,url, không path. Gallery dùng lại viewer hiện có với tên/alt ảnh giao dịch, không truy vấn dữ liệu nhật ký bé.

Ghi/sửa/xóa giao dịch throttle60/phút, file GET120/phút. Xóa giao dịch xóa metadata cascade và dọn file sau commit. Giao dịch chuyển ví chỉ đính kèm bên chuyển, không dòng received. Nhân bản/định kỳ không sao chép ảnh. CSV/XLSX vẫn xuất dữ liệu giao dịch, không nhúng ảnh; backup vận hành hiện có duyệt toàn bộ private storage nên không cần mở public ảnh.

PHP syntax/route:list/TypeScript/build đã kiểm tra. Không chạy test/lint hoặc chụp/tải ảnh thật; chưa nghiệm thu mobile/webcam, EXIF thực tế, cross-tenant/rollback/storage/PHP quota hoặc hosting. Không tự gửi Push/thực hiện backup/restore để thử.
