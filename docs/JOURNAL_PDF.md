# Xuất nhật ký bé thành PDF

Mở hồ sơ bé → **Xuất nhật ký PDF**. Chọn một năm hoặc khoảng ngày bao gồm hai đầu mút; chọn kèm ảnh hoặc chỉ nội dung. Xuất tất cả nhóm nhật ký trong khoảng chọn, gồm trạng thái đã ghi nhận/dự kiến. Không lấy riêng trang đang xem, không áp dụng bộ lọc tìm/nhóm của danh sách. Mỗi lần tối đa600nhật ký và200ảnh; vượt giới hạn trả422 yêu cầu chia nhỏ hoặc bỏ ảnh, không cắt bớt âm thầm.

PDF A4 có bìa, tên hồ sơ, khoảng ngày, số nhật ký, nhóm tháng theo thời gian từ cũ đến mới, tiêu đề/ngày/nhóm/trạng thái, ghi chú, số đo nếu đã nhập, ảnh theo thứ tự và số trang. Ảnh giữ tỉ lệ, bố trí tối đa hai ảnh/hàng, giảm cạnh dài1600px/JPEG82% trong RAM để tiết kiệm bộ nhớ; ảnh gốc không đổi. Không nhúng video; ghi số lượng để mở lại tại nhật ký gốc. Không xuất avatar hay trường hồ sơ tài khoản.

Sau tạo có **Tải PDF**, **Mở / in** (mở PDF bằng trình duyệt để in) và **Chia sẻ** qua Web Share files nếu thiết bị hỗ trợ. iPhone/PWA có thể mở bản xem trước/hộp Chia sẻ tùy trình duyệt; cần UAT thực tế. Đóng hộp hủy tải tiếp và thu hồi blob URL; khi engine đang dàn trang, chờ thao tác đó kết thúc rồi bỏ kết quả. Tệp đã lưu/chia sẻ ra ngoài không thể thu hồi theo quyền ứng dụng; UI nhắc nội dung riêng tư trước xuất.

## Quyền và dữ liệu
- GET `/api/v1/children/{id}/export?from=YYYY-MM-DD&to=YYYY-MM-DD&images=0|1` có context household/family_group giống endpoint nhật ký. Dùng chính readable/share/link/membership hiện tại của ChildController trước truy vấn, kể cả linked account và group chỉ xem. Không nâng quyền sửa. Throttle6/phút; mỗi lần tạo gọi đầu và cuối để kiểm quyền/version, tối đa khoảng3lần tạo/phút.
- Trả name,version và items nội dung/media URL private; không đường dẫn storage. API/file no-store, không cache API trong SW. Mỗi ảnh tải qua endpoint photo hiện có có auth + quyền hiện hành, fetch same-origin/no-store, chỉ chấp nhận đường dẫn private dạng số trong origin và JPEG/PNG/WebP.
- Dàn trang ở trình duyệt bằng pdfmake lazy-load; ảnh và blob chỉ RAM, không localStorage/IndexedDB, không lưu PDF lên máy chủ, không gửi dữ liệu sang dịch vụ ngoài. Tải thiếu ảnh/quyền bị thu hồi thì hủy, không tạo bản thiếu ảnh. Sau dàn trang gọi lại export để kiểm quyền và version hồ sơ; thay đổi thì yêu cầu tạo lại. Không tự tải tệp trước hành động người dùng.
- Không đọc/ghi dữ liệu thật trong quá trình phát triển. Backend chỉ tải tối đa601nhật ký,201ảnh để phát hiện giới hạn và đếm video bằng SQL aggregate; không đọc toàn bộ tệp video.

## Dependency, font và hosting
- pdfmake0.3.16 (MIT) + @types/pdfmake0.3.6 khóa trong package-lock, build nội bộ, không CDN runtime. [Tài liệu createPdf/getBlob](https://pdfmake.github.io/docs/0.3/getting-started/client-side/methods/), [font tự host](https://pdfmake.github.io/docs/0.3/fonts/custom-fonts-client-side/url/).
- Be Vietnam Pro Regular/Bold TTF tự host tại frontend/public/fonts/pdf, font SIL OFL1.1 và bản license đi kèm. [Nguồn Google Fonts](https://github.com/google/fonts/tree/main/ofl/bevietnampro). Font engine chỉ được tải đúng hai URL tự host, không nhận URL ngoài từ nội dung.
- Không thêm PHP extension/Composer dependency hoặc worker; dùng được với quy trình build static hiện có trên shared hosting. Cần upload đầy đủ dist gồm fonts/pdf và assets. Không tuyên bố hosting/iOS đã nghiệm thu. Engine PDF lazy-load riêng nhưng được precache như asset JS hiện hành; fontTTF tải theo nhu cầu, không có dữ liệu cá nhân trong cache asset. Xuất cần API có mạng.

## Kiểm tra và giới hạn còn lại
Đã qua vue-tsc, cú pháp PHP, route:list và build frontend/PWA. Không chạy test/lint/visual PDF render hay tạo tệp từ dữ liệu thật theo yêu cầu người dùng tự kiểm. Cần UAT tiếng Việt/ngắt trang/ảnh dọc-ngang, nội dung dài, bộ nhớ iPhone với nhiều ảnh, download/share/print, hủy, quyền bị thu hồi giữa lúc xuất, số lượng vượt giới hạn và các vai trò/cross-tenant. Chưa coi PDF đã được nghiệm thu trực quan hoặc thiết bị. Build có cảnh báo chunk engine và main>500KB, không đổi kiến trúc vì cảnh báo này.
