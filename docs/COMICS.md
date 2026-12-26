# Truyện tranh

Nằm trong tiện ích **Đọc truyện**, tab **Truyện tranh**. Mọi tài khoản đã đăng nhập đều đọc được. Tiến độ đọc lưu theo tài khoản nên đổi thiết bị vẫn đọc tiếp.

## Thêm truyện

1. Đặt tệp vào `backend/books/<Tên bộ>/`. Mỗi tệp hoặc thư mục con là một tập.
   - Nhận MOBI không DRM (định dạng MOBI 6), CBZ/ZIP, hoặc thư mục ảnh JPG/PNG/WebP/GIF (sắp theo tên).
   - Chưa hỗ trợ PDF, CBR/RAR, EPUB, AZW3 chỉ có KF8.
2. Trong `backend/`, chạy:

```powershell
php artisan comics:import                                # mọi bộ, bỏ qua tập đã nhập
php artisan comics:import "Doremon" --title="Doraemon"   # một bộ, đặt tên hiển thị
php artisan comics:import "Ten bo" --direction=rtl       # manga đọc kiểu Nhật
php artisan comics:import "Ten bo" --force               # nhập lại
php artisan comics:import --source="D:\path\book.mobi" --title="Tên bộ"  # một tệp đặt trực tiếp ngoài thư mục bộ
php artisan comics:import --source="D:\path\tap42" --title="Tên bộ"     # một thư mục ảnh là một tập
```

Với nguồn là một tệp, `--title` đặt tên bộ và tập. Với nguồn là thư mục ảnh đơn, `--title` đặt tên bộ và số cuối tên thư mục đặt tên tập (`tap42` → Tập 42). Tên tập trong thư mục bộ lấy từ số cuối tên tệp (`doraemon 3.mobi` → Tập 3). Mặc định đọc như sách Việt: trang đầu bên trái, vuốt sang trái để qua trang (không theo cờ manga trong MOBI). Người đọc đổi được trong Cài đặt đọc.

Ảnh được chuyển sang WebP chất lượng 75, rộng tối đa 1080px (trang đôi 1600px).

MOBI Truyện cổ tích Việt Nam được nhận dạng là sách ảnh: danh sách HTML chứa ảnh trang thay vì văn bản truyện có thể tách để đọc chữ. Vì vậy sách nằm trong tab Truyện tranh dưới dạng một bộ/một tập; nội dung hiển thị qua trình đọc trang, không mất hình minh họa. Đã nhập đủ 623 trang WebP (khoảng 93,8 MiB), không lỗi/bỏ trang; tệp nguồn vẫn được giữ nguyên.

## Thần Đồng Đất Việt

Nguồn `backend/books/thandongdatviet` có 72 thư mục ảnh (6.320 JPG) và 4 PDF cho tập 42, 51, 52, 53 (372 trang). Đã nhập thành 76 tập/6.692 trang WebP, không bỏ ảnh lỗi; 68 tệp `.db` phụ được bỏ qua. PDF được render cục bộ thành JPG trong staging tạm rồi xóa sau khi xác minh. Nguồn gốc còn nguyên (6.392 tệp, 458.511.397 byte); đầu ra khoảng 445 MiB tại `storage/app/comics/thandongdatviet`, Git bỏ qua. Nguồn hiện thiếu các số tập 20, 23, 29, 74 và 80 trong dải 1–81. Không ghi DB/migration, chưa deploy hoặc UAT thiết bị.

## Jindodinho

Nguồn `backend/books/jindodinho` gồm 68 PDF, số tập 1–68, tổng 9.531 trang. Đã render và nhập thành bộ **Jindodinho - Đường dẫn đến khung thành (Bộ 3)**: đủ 68 tập và 9.531 trang WebP, khoảng 1,87 GiB tại `storage/app/comics/jindodinho`. Đã đối chiếu manifest và đủ ảnh theo số trang nguồn, kiểm tra danh mục và đường dẫn trang đầu/cuối từng tập. 68 PDF gốc được giữ nguyên; ảnh JPG tạm đã dọn. Không sửa DB hoặc tiến độ đọc, chưa kiểm tra giao diện trên thiết bị thật.

## Itto và Doraemon bóng chày

- **Itto - Sóng gió cầu trường**: nhập 27 MOBI/4.996 ảnh, gồm các mục 1–26 và phụ lục từ tệp số 27; không gọi phụ lục là tập 27. Trang đầu tệp 24 không ghi số, nên nhãn tập 24 nêu rõ theo tên tệp. Dữ liệu WebP khoảng 897 MiB.
- **Doraemon bóng chày**: nhập 21 MOBI/3.888 ảnh, gồm tệp 1–5 và 8–23; nguồn không có tệp 6–7. Tệp 8 bắt đầu ở trang in số 8, nên ghi rõ trên nhãn. Dữ liệu WebP khoảng 683 MiB.
- Đã đối chiếu trang đầu từng tệp, manifest và số ảnh, kiểm tra danh mục cùng đường dẫn trang đầu/cuối. Giữ nguyên 48 MOBI gốc; không sửa DB hoặc tiến độ. Chưa kiểm tra giao diện trên thiết bị thật.

## Đội Quân Nhí Nhố

Đã nhập 39 tệp MOBI thành 39 mục/6.653 trang WebP, nhãn tập 1–39 dựa trên tên tệp nguồn. Đối chiếu manifest và đủ ảnh theo số trang nguồn, kiểm tra ảnh đầu/cuối và danh mục; không có trang bị importer bỏ qua. Dữ liệu khoảng 1,27 GiB tại `storage/app/comics/doi-quan-nhi-nho-mobi`. Giữ nguyên tệp gốc, không sửa DB hoặc tiến độ; chưa kiểm tra giao diện và thao tác đọc trên thiết bị thật.

## Bộ gộp nhiều tập

Tệp nguồn có thể là các phần cắt theo dung lượng chứ không phải từng tập (bộ Doraemon đã tải: 7 tệp chứa tập 1–28). Lệnh nhập không tự nhận ra ranh giới tập. Với Doraemon đã tách tay một lần: thư mục `tap-1`…`tap-28`, và `series.json` ghi `split` là các tệp nguồn đã tách để lần nhập sau bỏ qua. Dùng `--force` sẽ nhập lại 7 phần và tạo trùng.

Vị trí bắt đầu từng tập (tệp:trang ảnh), dùng nếu phải tách lại: 1=1:36, 2=1:172, 3=1:390, 4=1:579, 5=1:842, 6=1:987, 7=2:211, 8=2:406, 9=2:666, 10=2:908, 11=3:163, 12=3:404, 13=3:550, 14=3:788, 15=4:52, 16=4:310, 17=4:576, 18=4:777, 19=5:56, 20=5:254, 21=5:478, 22=5:730, 23=6:24, 24=6:140, 25=6:336, 26=6:492, 27=6:750, 28=6:897. Tệp 1 trang 1–18 là phụ lục tập 6, trang 19–35 là phụ lục tập 11, đã chuyển về cuối đúng tập.

File gốc thiếu phần đầu ở tập 1, 2, 8, 12, 13, 28; tập 28 dừng khoảng trang 121 và không có tập 29 trở đi.

## Black Jack

Nguồn mới là thư mục `backend/books/BLACK JACK`: có 182 PDF, bao phủ số 1–181; hai bản `50.pdf` giống hệt SHA-256 nên chỉ nhập một lần. Đã render cục bộ các PDF thành ảnh rồi dùng importer hiện có tạo WebP: 181 tập, 4.090 trang, không lỗi/bỏ trang; mỗi tập hiện tên Tập 1–181. Tệp PDF gốc được giữ nguyên.

Catalog mới dùng các mục ảo trong `backend/storage/app/comics/black-jack/series.json`, tham chiếu trang trực tiếp trong thư mục WebP của từng tập. Năm thư mục WebP từ bản MOBI cũ đã được gỡ sau khi xác minh nguồn mới; các dòng tiến độ cũ trong DB không bị sửa nhưng không ánh xạ sang bản mới. Đọc bản mới bắt đầu từ trang 1. Không deploy hoặc kiểm tra thiết bị thật.

Importer chưa nhận PDF trực tiếp; lần cập nhật này dùng ảnh JPG tạm cục bộ, xóa sau khi nhập và kiểm tra xong.

## Lưu trữ và triển khai

- Kết quả ở `backend/storage/app/comics/<bộ>/<tập>/` gồm `manifest.json` và các trang. Catalog ảo có thể tham chiếu khoảng trang trong nguồn mà không nhân bản ảnh; cấu hình ở `<bộ>/series.json`. Đổi vị trí bằng biến `COMICS_PATH`.
- Đưa lên hosting: chép thư mục `storage/app/comics`, cập nhật source và chạy migrate. Không cần nhập lại trên hosting. Không cần chép `backend/books`.
- Thư mục này **không** nằm trong bản sao lưu `ops:backup` (bản sao lưu giới hạn 5.000 tệp). Giữ tệp gốc để nhập lại khi cần.
- `backend/books/` đã được Git bỏ qua. Theo dõi dung lượng: bộ Doraemon 7 tệp (5.920 trang) cần vài trăm MB trên gói hosting 3 GB.
- Chỉ dùng trong gia đình. Không mở đăng ký hoặc chia sẻ công khai nội dung có bản quyền.

## API

Cần phiên đăng nhập. `series`, `volume` chỉ gồm `a-z0-9-`.

| Endpoint | Ý nghĩa |
|---|---|
| `GET /api/v1/comics` | Danh sách bộ/tập và tiến độ của tài khoản, mới nhất trước |
| `GET /api/v1/comics/{series}/{volume}` | Kích thước từng trang, chiều đọc, trang đang đọc |
| `GET /api/v1/comics/{series}/{volume}/pages/{page}?v=` | Ảnh WebP |
| `PUT /api/v1/comics/{series}/{volume}/progress` | `{page}`, trả 204 |

Riêng ảnh trang dùng `Cache-Control: private, max-age=604800, immutable` để lật trang nhanh trên điện thoại. `v` đổi khi nhập lại. Ảnh đã tải có thể còn trong cache trình duyệt sau khi đăng xuất. Service worker không cache.

## Dữ liệu

```mermaid
erDiagram
    users ||--o{ comic_progress : reads
    comic_progress {
        bigint user_id FK
        string series
        string volume
        int page
        timestamp updated_at
    }
```

Duy nhất theo `(user_id, series, volume)`. Danh mục truyện không lưu trong DB.

## Cách đọc

- **Lật trang** (mặc định): vuốt hoặc chạm mép để qua từng trang; chạm giữa để hiện/ẩn thanh. Khi thanh ẩn, nút Cài đặt đọc vẫn mở được tùy chọn; chụm hai ngón hoặc chạm đúp giữa trang để phóng to.
- **Từng khung** (tùy chọn trong Cài đặt đọc): app tìm rãnh trắng giữa các khung, phóng từng khung và đi theo thứ tự phải → trái, trên → dưới (đổi được cho truyện đọc trái → phải). Vuốt sang trái hoặc chạm mép phải để tiếp, mép trái để lùi. Chạm giữa để xem cả trang; chạm vào khung để đọc từ khung đó. Trang bìa, trang tên truyện và bố cục không tách được hiện nguyên trang. Nhận dạng chạy trong trình duyệt (`panels.ts`), không lưu trên máy chủ.
- **Cuộn dọc**: chọn trong Cài đặt đọc. Ở kiểu lật trang, điện thoại xoay ngang tự chuyển sang cuộn dọc.
- Trên máy tính dùng phím mũi tên, Esc để đóng.
- Cần có mạng, chưa hỗ trợ đọc offline. Tiến độ lưu theo trang, mở lại bắt đầu từ khung đầu của trang.

## Tủ truyện nhiều tập

- Màn đầu hiển thị danh sách bộ truyện và số tập; chạm một bộ để mở chi tiết danh sách tập, có nút quay lại thư viện.
- Tìm kiếm tên bộ ở màn thư viện; trong chi tiết bộ, tìm theo tên/mã tập và lọc Chưa đọc, Đang đọc hoặc Đã tới trang cuối.
- Trên điện thoại, thư viện bộ dùng thẻ hai cột; danh sách tập xếp ba cột, hoặc hai cột dưới 360px. Bộ lọc và sắp xếp thu gọn, có nhãn khi đang áp dụng lựa chọn khác mặc định.
- Thứ tự tập mặc định tăng dần theo số tự nhiên. Trạng thái “Đã tới trang cuối” dựa trên trang đọc đã lưu, không phải xác nhận riêng rằng người đọc đã hoàn tất.
- Ảnh bìa hiển thị trọn trang, không cắt mất mép ảnh. Trên mobile, phần Cài đặt đọc mở thành bảng cuộn từ dưới lên, có nút Xong; các nút vẫn giữ vùng chạm tối thiểu 44px.
