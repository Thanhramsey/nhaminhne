# Nguồn đọc truyện và nấu ăn · 20/12/2026

## Nghe cho bé và nhạc không lời · 22/12/2026
Xem [LISTEN_COLLECTIONS.md](LISTEN_COLLECTIONS.md): mặc định nghe truyện thu sẵn từ RSS Cô Ủn Ỉn/An Nguyen/VNPodcast (157/192/285tập tại lúc đối chiếu, có thể trùng truyện); tìm và phân trang12tập. Giữ6truyện tự biên soạn trong Đọc cùng bé.10tiếng động vật và3tiếng xe cộ từ Freesound/Blanket CC0;8bản ru ngủ và34bản instrumental Kevin MacLeod CC BY4.0, tìm/lọc/phân trang10bản. Nguồn podcast giữ bản quyền tác giả, không gọi RSS công khai là giấy phép mở. Phát audio trực tiếp từ nguồn; không tải nhạc thương mại hoặc lấy giọng trẻ/người dùng. Ba audio podcast mẫu trả206; Incompetech MP3 đang timeout ở lần kiểm mới, chưa xác nhận phát đủ kho nhạc.

## Truyện

Từ 26/12/2026, tủ Truyện chữ chỉ hiển thị sách do chủ ứng dụng nhập, gồm EPUB và sách PDF đã chuyển thành ảnh trang riêng tư. Danh mục truyện cũ từ Wikisource, Khu đọc mở, Global African Storybook và truyện kể lại không còn hiển thị; mã nguồn và tiến độ cũ được giữ lại. Những mô tả nguồn bên dưới là thông tin lịch sử, không còn là danh mục đang hiển thị.

Trước đây Wikisource tiếng Việt được tải từng chương theo nhu cầu; đã gặp HTTP 429 khi rà chương.

Bổ sung nguồn độc lập [Khu đọc mở](https://khudocmo.github.io/), 21 đầu sách của Vũ Trọng Phụng, Nhất Linh và Nam Cao, lọc trùng tên/tác giả với nguồn cũ. Danh mục được đối chiếu các trang tác giả. Nguồn công bố tác phẩm thuộc phạm vi công cộng tại Việt Nam và phần số hóa theo CC0, giấy phép riêng ở LICENSE.md từng repo. Đã đọc điều khoản nguồn mẫu Số đỏ. Không suy rộng sang các bản dịch hiện đại.

Nguồn có TXT/HTML/EPUB, chưa có API danh mục ổn định. Trước đây trình đọc lấy TXT trực tiếp qua raw.githubusercontent.com trong các repo khudocmo cố định, render văn bản, giữ thứ tự, chia phần dài theo đoạn để giảm DOM. Giữ tối đa ba tác phẩm trong bộ nhớ, không đưa vào SW hoặc lưu hồ sơ đọc ngoài thiết bị.

Đã truy cập được bản TXT của Số đỏ, Đoạn tuyệt và Sống mòn. Chưa đọc hết 21 cuốn hoặc đối chiếu toàn bộ lỗi số hóa. Chưa tìm được API miễn phí có quyền tích hợp cho các truyện dịch hiện đại như Harry Potter.

EPUB do chủ ứng dụng cung cấp được nhập cục bộ bằng `php artisan novels:import` vào disk private của Laravel. Chỉ tài khoản đăng nhập đọc được qua API `no-store`; không phát tệp EPUB gốc hay nội dung lên thư mục public, CDN hoặc service worker. Danh mục giữ metadata EPUB, phần đọc giữ thứ tự spine; tệp nguồn vẫn ở thư mục gốc do người dùng cung cấp, gồm `backend/books/novel` và `backend/books/sach`. Tệp rỗng được bỏ qua; không gắn nhãn giấy phép hoặc khẳng định quyền tái phân phối ngoài phạm vi đã được chủ ứng dụng xác nhận. Xem [API.md](API.md).

EPUB nhập mới có thể giữ hình JPEG/PNG/GIF/WebP theo vị trí cùng văn bản, truy cập qua endpoint ảnh private; cách trình bày được dàn lại, không bảo đảm giữ nguyên CSS hoặc bố cục EPUB. Sách đã nhập trước đó không tự nhập lại. Với PDF Đắc Nhân Tâm, 322 trang được render thành ảnh WebP 1500px để giữ trang có hình hoặc không trích được chữ; trang hiển thị trong Truyện chữ với điều chỉnh phóng to. Tệp PDF gốc được giữ nguyên. Việc chuyển PDF hiện là thao tác nhập riêng cho tệp này, lệnh `novels:import` chưa hỗ trợ PDF tự động.

Trình đọc PDF cuộn dọc liên tục, chỉ tải metadata và ảnh gần vị trí đọc, có chọn trang, phóng 100–300%, tự cuộn và thử lại khi tải lỗi. Tiến độ theo trang và vị trí trong trang lưu trên thiết bị như trước; không lưu ảnh vào service worker. EPUB vẫn đọc theo từng phần.

Bảng tùy chỉnh đọc mở nổi và cuộn được. EPUB hỗ trợ nền, phông, cỡ chữ 14–40px, độ đậm, giãn dòng/đoạn, căn chữ và lề; PDF giữ trang ảnh nên chỉ đổi nền xung quanh và phóng trang. Tốc độ tự cuộn và các tùy chọn được lưu theo tài khoản trên thiết bị, không đồng bộ giữa thiết bị; khôi phục mặc định không xóa tiến độ. Khi đổi định dạng chữ, trình đọc cố giữ vị trí nội dung đang xem.

Tham khảo các tùy chọn hiển thị từ hướng dẫn [Google Play Books](https://support.google.com/googleplay/answer/9755756) và [Kobo](https://help.kobo.com/hc/en-us/articles/360017639913-Adjust-font-size-and-change-the-font-style-on-your-Kobo-eReader); không tích hợp dịch vụ bên ngoài.

## Nấu ăn

- [Wikibooks tiếng Việt](https://vi.wikibooks.org/wiki/Chủ_đề:Ẩm_thực), API MediaWiki và nội dung CC BY-SA theo nguồn. Khi một trang danh mục lỗi, giữ phần danh mục đã tải.
- [Vietnamese Food API](https://github.com/dangduycuong/vietnamese-food-api), JSON miễn phí, 69 món/đồ uống tiếng Việt tại commit c00c8fb2f2bb90622258c8e0da6b78824dc80e29. Nguyên liệu và hướng dẫn được hiển thị trực tiếp trong Hôm nay ăn gì và Mẹo vặt. Ghi công dangduycuong, MIT, bản license ở frontend/public/licenses/vietnamese-food-api.txt.
- Hai nguồn chạy độc lập, hiện từng nguồn khi sẵn sàng. Giữ catalogue công khai trong bộ nhớ 15 phút, có Làm mới nguồn. Không vứt bỏ toàn bộ dữ liệu khi một nguồn lỗi.
- 12 công thức Nhà Mình Nè biên soạn vẫn có khi không kết nối được nguồn ngoài.

Đã khảo sát thêm [Open Recipe Corpus](https://github.com/Rippy1911/open-recipe-corpus), hiện có tiếng Ba Lan/Anh. [TheMealDB](https://www.themealdb.com/documentation) yêu cầu supporter key khi phát hành công khai. [Textual Chef](https://textualchef.com/developers/) có 100 bản mẫu API, chưa mở toàn bộ catalogue qua API miễn phí. Chưa gắn nhãn tiếng Việt cho nguồn chỉ có tiếng Anh hoặc thêm dịch vụ trả phí.
