# Cho bé và nhạc chill

## Tinh gọn truyện theo yêu cầu mới
Đã bỏ mục Đọc cùng bé, sáu truyện chữ/TTS khỏi catalogue và thanh chuyển chế độ; Truyện đọc mở thẳng bản thu và Truyện hôm nay. Bỏ đoạn chú thích RSS ở cuối danh sách. Tên kênh vẫn hiển thị trong lựa chọn/metadata từng tập, tài liệu giữ nguồn. Các đoạn mô tả Đọc cùng bé bên dưới là lịch sử trước thay đổi này.

## Phối nhạc và gợi ý hôm nay
- Nhạc chill hỗ trợ bật Phát cùng tiếng thiên nhiên, chỉnh âm lượng lớp thiên nhiên riêng (mặc định35%), chọn preset hoặc chỉnh13tiếng rồi Áp dụng. Tiếng nền dùng Web Audio với WAV sinh tại thiết bị, nhạc vẫn phát trực tiếp qua audio gốc; không fetch/decode nhạc ngoài hoặc đòi CORS của nguồn nhạc. Chọn bản nhạc kế giữ tùy chọn phối; đổi sang radio/podcast/cho bé/âm thanh độc lập thu hồi lớp nền. Tạm dừng/hẹn tắt/đóng player/logout dừng cả hai, hủy callback decode muộn và đóng AudioContext; thu nhỏ vẫn giữ phát. Không tự phát khi mở trang.
- Truyện hôm nay hiện3bản thu trong kênh đang chọn, chọn từ toàn catalogue đã lọc explicit, ổn định theo ngày Asia/Ho_Chi_Minh và đổi khi ngày server đổi (lần tải tiếp). Không theo hồ sơ bé/tuổi/hành vi nghe, không AI hay dữ liệu cá nhân. Tìm kiếm và trang danh sách không thay gợi ý; gợi ýẩn khi tìm, chạm nghe/tạm dừng và next/prev theo3truyện đó. Nguồn lỗi giữ cơ chế báo lỗi/chọn kênh khác.
- Chưa nghiệm thu phát đồng thời/âm lượng/khóa màn hình trên Android/iOS thực tế; giới hạn mạng nguồn nhạc cũ vẫn áp dụng.

## Mở rộng kho nghe theo yêu cầu mới

Truyện mặc định chuyển sang **Truyện kể thu sẵn**, tải danh sách RSS trực tiếp từ ba kênh tiếng Việt: Cô Ủn Ỉn (157 tập tại lúc đối chiếu), An Nguyen (192), VNPodcast (285). Đây là số tập theo từng kênh, có thể trùng truyện và thay đổi theo nguồn. Cô Ủn Ỉn giới thiệu giọng thật; không khẳng định mọi kênh đều là giọng người. Tìm tên không dấu trong kênh, 12 tập/trang và chuyển trang ở cả đầu/cuối. Giữ sáu truyện tự biên soạn trong mục Đọc cùng bé, không còn phụ thuộc giọng thiết bị ở chế độ mặc định.

API xác thực GET /api/v1/kids-stories/{channel}, chỉ ba nguồn cố định, không nhận URL ngoài. XML chặn DOCTYPE/entity ngoài, giới hạn 3MB, timeout12s; metadata công khai giữ30phút phía server, không cache API trong PWA. Chỉ enclosure thuộc đường dẫn Anchor/CloudFront của đúng feed, bỏ tập gắn explicit; render văn bản, không HTML/ảnh từ feed. Audio phát tại nguồn, không tải bản thu về máy chủ, không trích lời hay bỏ quảng cáo. Quyền bản thu thuộc tác giả; RSS công khai không được gọi là CC0. Người lớn chọn nội dung phù hợp.

Nguồn RSS:
- https://anchor.fm/s/fcad7684/podcast/rss — Cô Ủn Ỉn.
- https://anchor.fm/s/10411e568/podcast/rss — An Nguyen.
- https://anchor.fm/s/f32db7f4/podcast/rss — VNPodcast.

Động vật tăng thành10tiếng: mèo, chó, bò, chim, vịt, ngựa, cừu, gà trống, heo, voi. Sáu bản thêm đều đối chiếu CC0 và có ghi công/URL preview tại CREDITS.md; phát một lần khi chạm. Xe cộ giữ3tiếng. Không nhúng video hoặc quảng cáo cho bé.

Nhạc chill tăng4→34bản, metadata30bản bổ sung ở chillCatalog.json lấy từ catalogue chính chủ Incompetech: piano, ambient, guitar/harp, chill/jazz; tìm kiếm và10bản/trang, hàng đợi theo kết quả lọc. Ru ngủ tăng2→8bản không lời. Mỗi bản ghi tên tác giả, nguồn và CC BY4.0; không thêm dịch vụ trả phí. Giữ nghe theo yêu cầu, âm lượng và hẹn tắt chung.

Đối chiếu mạng: cả ba RSS tải được, enclosure mẫu mỗi kênh trả206 audio/mpeg qua Range1KB. Sáu preview CC0 tải được. Incompetech trả catalogue nhưng các lần kiểm MP3 bổ sung bị timeout từ máy hiện tại; URL lấy đúng filename chính chủ, **chưa xác nhận phát đủ34bản**. Player có lỗi/thử lại; cần kiểm lại kết nối nguồn nếu không nghe được. Chưa nghe/đánh giá giọng bằng tai hay nghiệm thu Android/iOS. Không chạy test/lint, không sửa dữ liệu người dùng.

## Bản đầu (lịch sử)

Nghe & thư giãn có tab Cho bé: Truyện đọc, Ru ngủ, Động vật, Xe cộ. Truyện gồm6bản tiếng Việt tự biên soạn, có nội dung mở ra đọc và nút nghe bằng SpeechSynthesis của thiết bị. Chỉ chọn giọng vi, không giả tiếng Việt bằng giọng tiếng Anh. Thiếu giọng báo rõ, người dùng vẫn đọc nội dung; không có API TTS trả phí, không gửi nội dung cá nhân. Giọng hệ điều hành có thể dùng mạng; chưa hứa chạy offline/khóa màn hình trên mọi máy. Tạm dừng giữ câu hiện tại; tiếp tục đọc lại từ đầu câu để tránh lỗi resume trên mobile. Chuyển bản/dừng/logout/rời component hủy utterance cũ, generation chặn callback muộn. Thu nhỏ vẫn nghe theo giới hạn trình duyệt.

Ru ngủ có2bản instrumental êm từ Kevin MacLeod (piano và ambient), phát lặp, hẹn tắt dùng bộ phát chung. Đây là nhạc nghe thư giãn trước giờ ngủ, không khẳng định có tác dụng điều trị hay bảo đảm trẻ ngủ. Động vật gồm mèo/chó/bò/chim; xe cộ gồm ôtô/chuông xe đạp/tàu hỏa. Bản thu thực, chạm mới phát, phát một lần, không tự chuyển tiếng. Nguồn CC0 và MP3 cụ thể tại frontend/public/listen/kids/CREDITS.md; tiếng chim dùng nguồn Blanket đã có.

Thư giãn chia hai nhóm: Âm thanh thiên nhiên (mixer/3D cũ) và Nhạc chill không lời.4bản Dream Culture, Meditation Impromptu01, Music for Manatees, Evening Fall(Harp), lấy filename/ISRC/thời lượng từ catalogue chính chủ https://incompetech.com/music/royalty-free/pieces.json . Mỗi bản ghi nguồn + tác giả + CC BY4.0 trong UI, phát MP3 bản gốc trực tiếp qua HTTPS, không tải/bundled/cache toàn bộ nhạc.

Nguồn/giấy phép:
- https://incompetech.com/music/royalty-free/licenses/ (nhánh Creative Commons miễn phí, cần ghi công).
- https://incompetech.com/music/royalty-free/index.html?isrc=USUAN1300046 (Dream Culture).
- https://incompetech.com/music/royalty-free/index.html?isrc=USUAN1100163 (Meditation Impromptu01).
- https://incompetech.com/music/royalty-free/index.html?isrc=USUAN1400009 (Music for Manatees).
- https://incompetech.com/music/royalty-free/index.html?isrc=USUAN1100236 (Evening Fall, Harp).
- https://creativecommons.org/licenses/by/4.0/ . Không thay nhạc bằng bản YouTube/Spotify hoặc nội dung thương mại chưa có quyền.

Player chung quản lý một nguồn tại một thời điểm, âm lượng/hẹn tắt/tạm dừng/next-prev/MediaSession. Seek cho podcast và nhạc có thời lượng; ambient vẫn sinh WAV cục bộ như cũ. Chuyển loại luôn release audio/blob/utterance trước phát, không tự bật microphone hoặc tải nguồn trước khi chọn. LocalStorage chỉ prefs radio/volume/vị trí podcast như cũ, không lưu truyện giọng nói hay dữ liệu bé. UI4tab và4nhóm cho bé, thẻ2cột cho âm thanh ngắn, truyện mở nội dung khi cần.

Không thay backend, tài khoản/quyền Bé nhà mình/Push/DB. Xác minh kỹ thuật catalogue và HTTP Range206 của4MP3, tải6bản CC0 công khai thành công; chưa nghe/đối chiếu chất lượng bằng tai hoặc nghiệm thu Android/iOS thực tế. Giữ không chạy test/lint.
