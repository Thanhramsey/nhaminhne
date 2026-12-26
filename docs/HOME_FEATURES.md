# Ba tiện ích Trang chủ · 18/12/2026

## 1. Giờ nhắc và nhắc lại

Migration 000040 bổ sung `events.reminder_time` (HH:mm, mặc định08:00) và `reminder_repeat_days` (0/1/3/7, mặc định0). Đã áp dụng local bằng đúng migration này; không reset/seed DB. Client cũ thiếu trường khi PUT giữ giá trị hiện có; POST dùng mặc định. API giữ CalendarScope/Gate/lock và xác nhận đặt lại trạng thái chuỗi khi đổi cấu hình nhắc.

Editor dùng VSelect giờ mỗi15phút, nhắc trước0là đúng ngày. API chấp nhận HH:mm hợp lệ. Inbox chỉ sinh mục ngày hiện tại khi tới giờ Việt Nam; batch không còn chặn cứng trước08:00, thay bằng giờ từng sự kiện, kiểm lại thời gian/membership/read/done/snooze trước gửi. Notification click và payload chung không thay, không lộ nội dung trên màn hình khóa. Chu kỳ scheduler5phút, hàng đợi/network/OS có thể làm trễ; không hứa đúng phút.

Nhắc lại là tùy chọn: thêm tối đa một inbox/occurrence/ngày vào đúng chu kỳ1/3/7ngày tính từ ngày nhắc gốc hoặc ngày hoãn. Chỉ tiếp tục đến7ngày sau occurrence và trước ngày nhắc gốc của kỳ kế tiếp, tránh chồng nhiều kỳ. Hoàn thành dừng nhắc riêng người đó; đọc thông báo chỉ đánh dấu đã đọc, không coi là hoàn thành. Hoãn đọc các mục cũ, đổi mốc cho lần sau. Reset xóa inbox/delivery của đúng occurrence/user rồi cho sinh lại; không xóa trạng thái người khác. Unique inbox_occurrence và one_push_per_device giữ chống trùng; retry transport hiện có vẫn tối đa3lượt.

Sự kiện cũ mặc định08:00/không lặp, quy tắc lịch âm/thiếu ngày không đổi. Cần review thiết bị cho giờ00:00/07:00/23:45, lead0/1, đọc khác hoàn thành, done/snooze/reset, sửa lịch, mất membership trước retry, nhiều kỳ lặp và ranh giới2000/2099. Không tự gửi thử/worker/sự kiện thật trong lần triển khai source này.

## 2. Ngày này năm trước

GET `/api/v1/children/memories` nhận `household` hoặc `family_group` như ChildController, personal không nhận owner từ client. Đi qua đúng `$readable` và kiểm membership hiện hành trước truy vấn. Chỉ lấy tối đa6 nhật ký done cùng ngày/tháng dương lịch, năm trước hiện tại theo Asia/Ho_Chi_Minh; nhóm milestone/memory/outing/birthday/daily/other. Không đưa đo sức khỏe/lịch tiêm/học vào gợi nhớ. Ngày29/2 không dồn sang28/2ở năm thường. Không sinh dữ liệu hoặc thông báo mới.

Trả tên hồ sơ/tiêu đề/ghi chú của bản ghi đã được quyền xem, số năm trước và tối đa một cover/file mỗi bản ghi. Cover chỉ URL private đã có, không path/public symlink/avatar. Media endpoint vẫn kiểm quyền/scope khi mở. API no-store. UI xóa kết quả khi đổi scope, hủy request cũ, refetch khi đổi ngày; không lưu records vào storage/cache. Dialog xem cover hoặc video và Mở nhật ký đầy đủ chuyển sang hồ sơ được phép, lọc năm/tháng/tiêu đề trong ChildrenView. Nội dung kỷ niệm không đưa vào URL lịch sử trình duyệt.

## 3. Lối tắt yêu thích

HomeShortcuts lấy whitelist quickActions theo scope hiện có. Mỗi tài khoản/loại không gian chọn 4–8 mục, đổi thứ tự bằng nút lên/xuống, Hủy/Lưu/Mặc định. Mặc định tối đa 8 mục đầu được phép; mobile và desktop dùng cùng tập/thứ tự. Lựa chọn cũ được giữ thứ tự; nếu trước đó chọn đủ 6 mục, bổ sung mục được phép còn thiếu một lần để đạt tối đa 8. Lựa chọn ít hơn 6 mục được giữ nguyên. Thiết lập mới lưu riêng theo thiết bị, không thay đổi bản lưu cũ. Không có thao tác cấp thêm quyền, API vẫn kiểm quyền từng module.

Chỉ lưu mảng key chức năng vào localStorage theo tài khoản và loại không gian. Không lưu tên người/nhà, dữ liệu tài chính, token hoặc hồ sơ. Không đồng bộ lựa chọn giữa điện thoại và máy tính. Dữ liệu lưu lỗi/không hợp lệ quay về whitelist mặc định; browser chặn storage vẫn áp dụng trong lần mở hiện tại và có thông báo.

## Kết quả triển khai

- vue-tsc --noEmit và PHP syntax các file đã sửa đạt; route children/memories có trong route:list; migration000040 chạy local thành công; build frontend/PWA thành công.
- Không chạy suite test/lint theo yêu cầu phiên; chưa UAT thực tế điện thoại, các ca chéo tenant hay vận hành gửi Push. Người dùng cần tự review/test trước nghiệm thu; không coi syntax/typecheck là bằng chứng hồi quy.
- Chưa commit hoặc deploy production, không đổi khóa/cấu hình bật Push, không chạy job gửi thử. Các thay đổi khác đã có trong workspace được giữ lại.
