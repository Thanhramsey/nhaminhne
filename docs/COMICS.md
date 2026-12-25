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
```

Tên tập lấy từ số cuối tên tệp (`doraemon 3.mobi` → Tập 3). Mặc định đọc như sách Việt: trang đầu bên trái, vuốt sang trái để qua trang (không theo cờ manga trong MOBI). Người đọc đổi được trong Cài đặt đọc.

Ảnh được chuyển sang WebP chất lượng 75, rộng tối đa 1080px (trang đôi 1600px).

## Bộ gộp nhiều tập

Tệp nguồn có thể là các phần cắt theo dung lượng chứ không phải từng tập (bộ Doraemon đã tải: 7 tệp chứa tập 1–28). Lệnh nhập không tự nhận ra ranh giới tập. Với Doraemon đã tách tay một lần: thư mục `tap-1`…`tap-28`, và `series.json` ghi `split` là các tệp nguồn đã tách để lần nhập sau bỏ qua. Dùng `--force` sẽ nhập lại 7 phần và tạo trùng.

Vị trí bắt đầu từng tập (tệp:trang ảnh), dùng nếu phải tách lại: 1=1:36, 2=1:172, 3=1:390, 4=1:579, 5=1:842, 6=1:987, 7=2:211, 8=2:406, 9=2:666, 10=2:908, 11=3:163, 12=3:404, 13=3:550, 14=3:788, 15=4:52, 16=4:310, 17=4:576, 18=4:777, 19=5:56, 20=5:254, 21=5:478, 22=5:730, 23=6:24, 24=6:140, 25=6:336, 26=6:492, 27=6:750, 28=6:897. Tệp 1 trang 1–18 là phụ lục tập 6, trang 19–35 là phụ lục tập 11, đã chuyển về cuối đúng tập.

File gốc thiếu phần đầu ở tập 1, 2, 8, 12, 13, 28; tập 28 dừng khoảng trang 121 và không có tập 29 trở đi.

## Lưu trữ và triển khai

- Kết quả ở `backend/storage/app/comics/<bộ>/<tập>/` gồm `manifest.json` và các trang. Đổi vị trí bằng biến `COMICS_PATH`.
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

- **Lật trang** (mặc định): vuốt hoặc chạm mép để qua từng trang; chạm giữa để hiện/ẩn thanh; chụm hai ngón hoặc chạm đúp giữa trang để phóng to.
- **Từng khung** (tùy chọn trong Cài đặt đọc): app tìm rãnh trắng giữa các khung, phóng từng khung và đi theo thứ tự phải → trái, trên → dưới (đổi được cho truyện đọc trái → phải). Vuốt sang trái hoặc chạm mép phải để tiếp, mép trái để lùi. Chạm giữa để xem cả trang; chạm vào khung để đọc từ khung đó. Trang bìa, trang tên truyện và bố cục không tách được hiện nguyên trang. Nhận dạng chạy trong trình duyệt (`panels.ts`), không lưu trên máy chủ.
- **Cuộn dọc**: chọn trong Cài đặt đọc. Ở kiểu lật trang, điện thoại xoay ngang tự chuyển sang cuộn dọc.
- Trên máy tính dùng phím mũi tên, Esc để đóng.
- Cần có mạng, chưa hỗ trợ đọc offline. Tiến độ lưu theo trang, mở lại bắt đầu từ khung đầu của trang.
