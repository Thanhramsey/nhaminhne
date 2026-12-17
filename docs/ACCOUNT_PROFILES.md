# Hồ sơ tài khoản và gia phả

Menu tài khoản góc phải → Thông tin tài khoản. Tên đăng nhập tách khỏi email liên hệ nullable; có ngày sinh tùy chọn, giới tính, biệt danh, avatar, điện thoại và mạng xã hội. Không tự điền thông tin chưa được cung cấp.

## Hồ sơ riêng

Ngày sinh là DATE 1900 đến ngày hiện tại theo Việt Nam; DateField dùng Vuetify và chặn ngày tương lai. Giới tính có Nam/Nữ/Khác/Không muốn tiết lộ, có thể để trống. Biệt danh tối đa 60 ký tự.

CCCD đã ngừng thu thập: không có ô nhập hoặc masked trong /me; API từ chối ghi/xóa. Cột mã hóa legacy vẫn giữ hidden, không tự xóa/giải mã khi trả hồ sơ. Xem [hợp đồng tên đăng nhập và liên hệ](USER_IDENTITY.md).

Avatar JPEG/PNG/WebP tối đa 2 MB, kích thước nguồn tối đa 2048×2048. GD giải mã rồi tạo JPEG mới cạnh lớn tối đa 512, loại metadata; không nhận SVG hoặc URL ngoài. Lưu file UUID trong storage/app/private, không storage:link ra public. Thay/xóa dọn file cũ; lỗi lưu DB dọn file mới. Header no-store, nosniff; tên/path gốc không trả cho client. Cần GD có JPEG, fileinfo và quyền ghi disk local. Ảnh nguồn lớn hơn giới hạn cần thu nhỏ trước chọn. Chưa có cắt ảnh thủ công.

## Chia sẻ có lựa chọn

Trong hồ sơ có từng đại gia đình hiện đang tham gia, với 4 ô Ngày sinh/Giới tính/Biệt danh/Avatar, mặc định tắt. Lưu chia sẻ để bật hoặc thu hồi riêng từng trường, từng nhóm. Tài khoản viewer vẫn tự quản lý hồ sơ/chia sẻ của mình. Chủ gia đình không bật chia sẻ thay người khác.

Chủ đại gia đình vào Gia phả → chọn người → Liên kết tài khoản, chọn thành viên trong đúng nhóm và lưu. Một tài khoản chỉ liên kết một người trong mỗi gia đình; có thể gỡ liên kết bằng Chưa liên kết. Không ghép bằng tên/email hoặc CCCD tự động. Liên kết không tự công bố trường riêng. Khi đã liên kết, tên tài khoản và những trường được chia sẻ hiện trên thẻ; thông tin sinh/giỗ thủ công của hồ sơ gia phả vẫn là dữ liệu chia sẻ riêng của cây như trước, không đồng nghĩa với trường riêng trong tài khoản.

Backend kiểm membership hiện tại của cả người xem và tài khoản được liên kết. Rời/thu hồi thành viên chặn đọc avatar và DTO, API xóa lựa chọn chia sẻ của thành viên bị gỡ để tránh bật lại ngoài ý muốn. Avatar chia sẻ chỉ được phục vụ khi còn liên kết và đồng ý trong đúng nhóm, không có URL công khai.

## Gia phả trực quan

Thẻ có ảnh/initials, màu nhận diện, tên, biệt danh/ngày sinh/giới tính nếu được phép, nhãn tài khoản và quan hệ. Gom vợ chồng cùng thế hệ trước khi tính các tầng cha mẹ–con; gộp đường từ cùng cặp cha mẹ đến một con. Không suy ra quan hệ từ tên hoặc trường hồ sơ. Đường nối SVG không tương tác, nút thẻ có bàn phím, tìm kiếm viền vàng, thu/phóng và Vừa khung. Cây cuộn riêng, không làm tràn trang mobile. Xem chi tiết bên dưới trên toàn chiều ngang; thêm/sửa vẫn dùng dialog rộng.

Bo hoặc người chưa có tài khoản vẫn dùng hồ sơ gia phả độc lập, initials khi chưa có avatar tài khoản. Hồ sơ Bé nhà mình riêng tư không tự xuất dữ liệu sang cây.

## Vận hành và kiểm thử

Migration 000026 thêm các cột users, profile_family_shares và linked_user_id cho tool_records; không sửa nội dung tài khoản hiện có. Local hiện 29 migrations. Giữ APP_KEY để giải mã CCCD; đổi/mất key có thể làm dữ liệu không đọc được. Backup mã hóa theo quy trình hiện tại, không tải ảnh/CCCD/credentials vào Git hoặc artifacts công khai.

Tài khoản/quyền hiện có giữ nguyên. Liên kết dữ liệu gia đình local do người dùng đã cung cấp được thực hiện bằng mapping ID riêng ngoài Git; không tạo CCCD, ngày sinh hoặc đồng ý chia sẻ giả. Unit/feature/E2E chỉ dùng dữ liệu giả và avatar hình học.

Nguồn kỹ thuật: [Laravel encryption](https://laravel.com/php/docs/13.x/encryption), [Laravel file validation](https://laravel.com/php/docs/13.x/validation#validating-files). Chưa nghiệm thu hosting hoặc điện thoại vật lý; chưa có chia sẻ CCCD, xác minh giấy tờ, crop ảnh hoặc hồ sơ đồng phụ huynh.

## Quyền quản trị hồ sơ được bổ sung
Theo yêu cầu mới, admin family có thể sửa name/email/birth/gender/nickname/avatar của tài khoản được phép quản lý và reset mật khẩu qua màn riêng. Owner/delegated admin có phân cấp; không sửa owner hoặc self tại màn admin. CCCD ngừng thu thập, consent chia sẻ vẫn self-only; gia phả không tự công khai theo thao tác admin. AvatarFile dùng chung giới hạn/re-encode của self upload. Revision HMAC bảo vệ admin khỏi ghi đè snapshot cũ; không cần schema mới. Xem FAMILY_ACCOUNTS.md, đặc biệt giới hạn quyền reset toàn tài khoản và cảnh báo mật khẩu tạm.

## Liên hệ mới
Hai số điện thoại, Facebook/Zalo/TikTok/Instagram, quê quán, nơi ở, nghề nghiệp và giới thiệu ngắn đều tùy chọn. Dùng ContactFields chung self/admin/create, outlined compact40px, grid2cột desktop/1cột mobile. Chỉ self/admin có can_manage được thấy; không tự chia sẻ gia phả. Chi tiết username/email/migration/quyền tại USER_IDENTITY.md.
