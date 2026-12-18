# Bé nhà mình · chia sẻ hồ sơ và liên kết tài khoản

Nhật ký mới của hồ sơ chia sẻ đại gia đình có thông báo trong app và Push cho subscription đã bật; không gửi khi sửa/thêm media hoặc cho chính người tạo. Xem [CHILD_NOTIFICATIONS.md](CHILD_NOTIFICATIONS.md) về quyền hiện tại và feed toàn tài khoản.

Xuất PDF theo năm/khoảng ngày, ảnh và quyền: xem [JOURNAL_PDF.md](JOURNAL_PDF.md). Nút Xuất nhật ký PDF trong chi tiết bé dành cho người có quyền đọc hiện hành; tệp tạo phía trình duyệt, không lưu server.

### Sửa danh sách liên kết tài khoản · 18/12/2026
Tài khoản đích có role viewer trong hộ/đại gia đình cũng có thể liên kết hồ sơ bé; trước đây bị loại nhầm ở cả danh sách và validation ghi. Người tạo vẫn phải là owner/member trong không gian chung với đích. Không nâng quyền viewer hay quyền sửa nhật ký; mỗi tài khoản tối đa một hồ sơ như cũ. Danh sách không lấy tài khoản đã xóa mềm, có tên đăng nhập và tìm không dấu; liên kết hiện hữu được giữ khi xóa mềm, cho phép gỡ hoặc khôi phục. Tài khoản đã liên kết hồ sơ khác báo lỗi rõ khi lưu. Không tự gán theo tên hoặc sửa tài khoản/hồ sơ thật. Chưa UAT người dùng/thiết bị, không chạy test/lint.

Trang chủ có endpoint `GET /children/memories` để hiện tối đa6kỷ niệm cùng ngày/tháng của các năm trước, chỉ từ hồ sơ được phép trong scope đang chọn; không có avatar công khai hay cache. Xem [HOME_FEATURES.md](HOME_FEATURES.md) cho trường trả về và giới hạn.

## Nhật ký gọn và lọc nhóm · 18/12/2026
GET records nhận `kind` (các nhóm nhật ký hiện hành), kết hợp năm/tháng/thứ tự và phân trang 12 mục. Bộ lọc luôn áp dụng sau kiểm quyền hồ sơ; periods phản ánh nhóm đã chọn. UI web/mobile dùng dòng ngày, tiêu đề, nhóm, số tệp; mở từng dòng để xem ghi chú, ảnh/video và sửa/xóa. Media chỉ dựng khi mở. Có chuyển trang trên/dưới; chuyển trang cuộn về bộ lọc. Không đổi dữ liệu hay quyền chia sẻ.

## Nhóm nhật ký · cập nhật 000035
Giữ milestone/growth/school/vaccine và bổ sung memory (Kỷ niệm), outing (Đi chơi/du lịch), birthday (Sinh nhật), daily (Sinh hoạt hằng ngày), other (Khác). Nhóm mới chỉ ghi nhận ngày đã qua hoặc hôm nay, không trạng thái dự kiến; chỉ school/vaccine giữ planned. Ảnh/video, quyền xem/ghi, version và timeline áp dụng như trước. Migration chỉ mở rộng enum kind, không đổi bản ghi cũ; down chặn nếu còn nhật ký dùng nhóm mới.

## Ảnh và video · cập nhật 000034 (thay giới hạn 000033 bên dưới)
Không giới hạn tổng số tệp ở mức4ảnh/nhật ký. POST `/children/{id}/records/{record}/media` nhận một `media`, `version`, `request_id` UUID. Ảnh JPEG/PNG/WebP tối đa20MB/8192px, video MP4/WebM/MOV tối đa100MB; API `media_limits` lấy min mức này và upload_max_filesize/post_max_size hiện tại. Không tự tăng cấu hình host. Nội dung lưu trước, từng tệp ghi riêng có khóa profile/editor/version, UUID chống trùng trong cùng record. Lỗi upload báo partial, giữ tệp chưa thành công để người dùng thử lại. Timeline hiển thị ảnh/video, video controls/playsinline/preload none và liên kết mở video. GET ảnh cũ được dùng chung cho media, kiểm quyền hiện tại và Range cho video qua BinaryFileResponse, private/no-store/nosniff. Trình duyệt có thể không hỗ trợ codec của MOV/MP4; chưa chuyển mã hoặc lọc metadata video. Không có album riêng hoặc dịch vụ ngoài.

Migration000034 thêm mime mặc định image/jpeg, request_id nullable và unique(record,request_id); ảnh cũ giữ nguyên. Down chặn nếu còn media ngoài JPEG để tránh mất loại dữ liệu. Nội dung và media có thể lưu một phần nếu mạng ngắt; UI giữ đúng ID nhật ký đã tạo để không tạo lại cha khi bấm lưu tiếp.

## Ảnh nhật ký và dòng thời gian · 000033
- Thêm/sửa nhật ký gửi multipart; sửa qua POST có `_method=PUT`. `photos[]` tối đa4 ảnh/nhật ký, JPEG/PNG/WebP, 2MB/ảnh, tổng6MB/lần, kích thước tối đa4096px mỗi cạnh. `remove_photo_ids[]` chỉ chứa ID ảnh thuộc đúng nhật ký. Version/quyền owner/editor áp dụng cho cả nội dung và ảnh trong một transaction.
- Ảnh tái mã hóa JPEG85%, cạnh dài tối đa1600px để loại metadata; tên UUID, disk local private `child-photos`, không public symlink/CDN. `child_record_photos` FK child_records cascade. Ghi DB thất bại xóa file mới; gỡ ảnh/xóa nhật ký/hồ sơ dọn file sau commit. Không tự retry transaction có file. File cleanup thất bại cần vận hành xử lý; không tự quét/xóa theo prefix.
- GET `/children/{id}/records/{record}/photos/{photo}` đi qua cùng lọc hồ sơ, scope/membership hiện tại rồi kiểm cặp nhật ký/ảnh; trả JPEG private/no-store/nosniff. Người xem nhật ký cũng xem ảnh đính kèm. Consent avatar tài khoản không thay đổi.
- GET records hỗ trợ `year`2000–2099, `month`1–12, `order`asc/desc; lọc server trước phân trang24 mục. Trả `periods` năm/tháng của đúng hồ sơ và `photos` ID/URL, không đường dẫn disk. UI timeline mới nhất, nhóm tháng/năm, lọc năm/tháng, chọn từ bé đến lớn và mở ảnh lớn trong dialog. Ảnh thuộc nhật ký, không album riêng; chưa HEIC/video.

Cá nhân quản lý hồ sơ do mình tạo. Tác giả có thể chia sẻ trọn hồ sơ và nhật ký với một hộ và một đại gia đình (độc lập nhau); người xem chỉ nhận hồ sơ được chia sẻ đúng không gian đang mở. Không tự đồng bộ gia phả, suy diễn quan hệ hoặc chia sẻ dữ liệu cũ khi nâng cấp.

## Quyền truy cập

- Tác giả quản lý hồ sơ, chia sẻ/thu hồi, liên kết/huỷ liên kết tài khoản, sửa/xóa hồ sơ và nhật ký. Xóa hồ sơ cần gõ lại tên và xóa cascade nhật ký.
- Thành viên hộ có share được xem. Tác giả có thể chọn editor theo hộ để cùng ghi nhật ký; viewer hộ chỉ xem. Editor không được sửa hồ sơ.
- Mọi thành viên của đúng đại gia đình được chia sẻ chỉ xem hồ sơ và nhật ký. Không cấp quyền ghi từ đại gia đình; khi mở không gian đại gia đình, UI và API đều chặn ghi.
- Tài khoản được tác giả liên kết có thể xem hồ sơ và toàn bộ nhật ký ở mọi không gian. Tài khoản liên kết không sửa/xóa; tác giả vẫn kiểm soát hồ sơ. Mỗi tài khoản chỉ liên kết với một hồ sơ bé. Khi bỏ liên kết, quyền đọc bị thu hồi ở request tiếp theo.
- Quyền chia sẻ đại gia đình không làm lộ tên không gian hộ và ngược lại. Người rời hộ/đại gia đình mất quyền ở request tiếp theo; share đại gia đình của tác giả bị xóa bằng FK khi tác giả rời nhóm, hồ sơ và nhật ký vẫn còn riêng.
- Avatar lấy từ tài khoản liên kết. Tác giả/tài khoản liên kết được xem ảnh; người xem đại gia đình chỉ thấy ảnh nếu chính tài khoản bé đã bật `show_avatar` cho đúng group và vẫn là thành viên group. Viewer hộ không được xem avatar tài khoản; chỉ thấy biểu tượng mặc định. Endpoint ảnh riêng tư kiểm tra lại quyền hiện tại; luôn trả `private, no-store`.

## Dữ liệu/API

Migration 000027 tạo `child_household_shares`; 000028 tạo `child_editors`; 000032 thêm `child_profiles.linked_user_id` nullable, unique, FK `users` (xóa tài khoản thì bỏ liên kết) và `child_family_group_shares`. Bảng share đại gia đình khóa `child_id`, FK ghép đến đúng chủ hồ sơ và membership `family_group_members`; gỡ membership tác giả tự thu hồi share. Không backfill/hé lộ hồ sơ hiện hữu.

`GET /children?household=ID` và `GET /{id}/records?household=ID` yêu cầu membership hộ và chỉ trả share của đúng hộ (cùng hồ sơ được liên kết trực tiếp với tài khoản đang đăng nhập). Tham số `family_group=ID` tương tự cho đúng đại gia đình. Không có scope, API trả hồ sơ do tác giả tạo và hồ sơ gắn với tài khoản hiện tại. Mọi lần đọc bản ghi đều lọc qua hồ sơ đã cấp quyền.

`POST/PUT` hồ sơ nhận `shared_household_id`, `shared_family_group_id`, `linked_account_user_id` nullable; thiếu key khi PUT giữ giá trị cũ, NULL thu hồi. Chỉ tác giả sửa các liên kết; tài khoản được gắn phải là thành viên owner/member trong hộ/đại gia đình mà tác giả cũng thuộc, tài khoản không được gắn trùng. Không nhận owner từ client. Chia sẻ đại gia đình luôn chỉ đọc; không nhận editor cho đại gia đình. Khóa user/profile/membership và version trong transaction. API avatar kiểm quyền lại theo query scope và không để URL ảnh công khai; consent avatar theo từng family hiện hành vẫn do chính tài khoản bật.

Giữ giới hạn 20 hồ sơ/tác giả, 2000 nhật ký/bé, 24 bản ghi/trang. Ngày phải từ ngày sinh; trạng thái done không tương lai; chỉ lịch học/tiêm hỗ trợ planned. Không chẩn đoán, tính BMI, đánh giá phát triển hoặc tự đề xuất lịch tiêm. Không log nội dung hồ sơ/số đo/nhật ký và không cache API/ảnh.

## Giao diện và vận hành

Màn Bé nhà mình có trong Cá nhân, Hộ và Đại gia đình. Đại gia đình chỉ hiện hồ sơ đã chia sẻ đúng nhóm và chế độ chỉ xem. Form dùng VSelect; vùng chọn quyền editor dùng lưới có khoảng cách riêng để nhãn/ô chọn không chồng lên nhau. Avatar hồ sơ dùng ảnh riêng của tài khoản đã liên kết, nếu chưa có ảnh dùng biểu tượng mặc định.

Giữ DB/env/APP_KEY. Áp dụng migration bằng quy trình đã chốt trước khi chạy phiên bản mới; không seed/reset/restore. Migration mới additive, không đổi dữ liệu hồ sơ cũ. Tests SQLite memory/sandbox chỉ dùng dữ liệu giả; khi kiểm tra thay đổi này cần bao gồm household/family viewer, chéo tenant, revoke, linked user read-only, avatar private và tài khoản trùng. Người dùng hiện yêu cầu không chạy test/lint; không ghi nhận đã đạt kiểm thử thực tế.

JPEG ảnh nhật ký chuẩn hóa EXIF orientation trước resize/re-encode để ảnh chụp dọc không bị xoay. Trình xem dùng Vuetify Dialog: nền tối, zoom qua nút/bánh xe/chạm, kéo khi zoom và tải ảnh qua endpoint private hiện hữu (no-store + quyền hiện hành). Ảnh cũ bị sai hướng cần tải lại sau cập nhật.

## Trình xem ảnh và video
Thumbnail trong nhật ký mở Bigger Picture nội bộ, hỗ trợ chuyển ảnh/video của cùng bản ghi. Ảnh lớn hơn viewport tự mở ở độ phân giải gốc để kéo ngay; chạm ảnh để thu về vừa khung, chạm/zoom chuột để phóng và tải tệp. Video phát bằng native controls trong lightbox. URL vẫn dùng endpoint media riêng có xác thực hiện hành; không nạp thư viện hoặc media từ CDN. Ảnh lưu cũ có thể vẫn sai chiều nếu được tải lên trước khi chuẩn hóa EXIF được áp dụng; cần tải lại tệp đó.
