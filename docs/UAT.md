# Kiểm tra thủ công
1. Mở ở 360 và 1366px. Xác nhận Be Vietnam Pro, không tràn ngang. Ngắt API rồi thử lại, khởi động API và bấm trạng thái để phục hồi.
2. Đăng nhập A. Thấy Nhà Mây và Nhà Lá, không có Nhà Nắng dù A quản lý đại gia đình. Chọn Nhà Lá, không được mời. Chuyển về cá nhân và tải lại.
3. Tạo hộ mới và đại gia đình mới. Chủ hộ mời một địa chỉ @example.test chưa dùng. Sao chép mã một lần, mở cửa sổ ẩn danh, chọn Tôi có mã mời và đặt mật khẩu mới. Xác nhận chỉ thấy hộ được mời và cá nhân. Không gửi mã ra ngoài.
4. Chủ hộ đổi viewer thành member rồi gỡ. Bên vừa bị gỡ tải lại phải mất quyền. Thu hồi lời mời khác và thử mã cũ. Đổi mật khẩu, đăng xuất rồi kiểm tra mật khẩu cũ thất bại.
5. GET /api/v1/me không cookie phải trả 401 JSON, route sai 404. Kiểm tra không thể tải .env, vendor hoặc log từ web.

## M2
- Dùng Tiện ích đổi 1/6 nhuận 2025 thành 25/07/2025, thử 30/6 nhuận phải báo không hợp lệ. Kiểm tra giao thừa và Tết 16–17/02/2026, chuyển năm và chi tiết ngày trên hai kích thước.
- Tạo việc ở cá nhân A. B không được thấy hoặc sửa kể cả biết ID. Trong Nhà Mây thử đổi quyền B và kiểm tra sau tải trang. Đặt nhắc trước ba ngày, hoãn và hoàn thành riêng từng người. Xóa chuỗi thử bằng tài khoản có quyền.

## M2b
1. Xem ngày 17/02/2026, kiểm tra 12 giờ, Can Chi và Tư Mệnh. Ngày 04/02/2026 đổi cách tính tháng, xem sự khác nhau. Lưu bằng A, tải lại, kiểm tra B không bị đổi.
2. Đổi mục đích, cuối tuần và giờ, kiểm tra khoảng rỗng và giới hạn năm 2099. Mở kết quả vào lịch và thử Thêm nhanh.
3. Xem tử vi bằng con giáp và năm giả lập. Kiểm tra trạng thái thiếu dữ liệu, không có request chứa năm sinh và ô trống khi mở lại. Không nhập thông tin thật.

## Giao diện rộng và menu tài khoản
- Kiểm tra ở 360, 1366 và 1920 px. Bấm nút ba gạch hoặc nút cuối sidebar, tải lại và kiểm tra trạng thái. Trên điện thoại dùng thanh dưới.
- Bấm ảnh chữ cái góc phải, thử đóng bằng Escape và bấm ra ngoài. Chuyển giao diện tối, tải lại, xem lịch và mở hộp thoại. Kiểm tra lại giao diện sáng.
- Thử lưu tên hiển thị trên tài khoản giả, kiểm tra tên ở góc phải và bộ chọn không gian. Đổi email cần mật khẩu hiện tại. Kiểm tra email trùng, đăng nhập lại, đổi mật khẩu và đăng xuất. Chỉ dùng dữ liệu thử nghiệm.

## M3
- Kiểm tra Chrome bản build ở 4173, manifest, cài và gỡ trong hồ sơ tạm, mở lại khi mất mạng, kiểm tra Cache Storage không có API. Khi có bản mới, nhập dở, chọn Để sau rồi kiểm tra nội dung còn nguyên. Chỉ cập nhật sau khi lưu.
- Tạo sự kiện giả nhắc hôm nay. Kiểm tra chuông, chuyển không gian, đọc, hoàn thành, hoãn và đăng xuất. Tắt Cron vẫn thấy hộp. Thử chạy lặp, mất quyền trước retry, 404 và 410 bằng HTTP giả.
- Chưa thử Android và iOS thật. Trước khi công bố cần kiểm tra cài trên Chrome Android và [iOS 16.4 trở lên từ màn hình chính](https://webkit.org/blog/13878/), từ chối, bật, tắt, thiết bị thứ hai, nhận khi đóng ứng dụng và không lộ nội dung. Chỉ thử gửi khi có môi trường và sự đồng ý riêng.

## M4
- Dùng sổ thử riêng, thử mặc định tắt và bật theo từng hộ hoặc cá nhân. Xác nhận Đại gia đình không có sổ và trang chủ không hiện số dư. Kiểm tra member, viewer và thu hồi quyền.
- Tạo hai ví 100.000đ mỗi ví. Chi 35.000đ từ A, chuyển 5.000đ sang B. Kỳ báo cáo chỉ có 35.000đ chi, số dư lần lượt 60.000đ và 105.000đ. Ngân sách 50.000đ còn 15.000đ. Thử chỉnh và xóa, từ chối sửa với version cũ.
- Thử ngày 31 qua tháng 2, đồng bộ hai lần, dừng lịch. Lọc một kỳ, tải CSV và XLSX, đối chiếu đúng một dòng cho chuyển ví, không có sổ khác. Kiểm tra chuỗi giống công thức. Tắt sổ, kiểm tra quyền truy cập bị chặn và không mất giao dịch đã ghi.

## M5
- Tạo kèo và hai phương án. Đổi phiếu rồi gửi lại, xác nhận chỉ có một phiếu. Chốt rồi thử đổi. Kiểm tra tham dự, danh sách việc và liên kết nhóm chi. Thử option hoặc task của kèo khác.
- Với người dùng giả có quyền ghi, thử chia 101 đồng cho ba người, kết quả 34, 34, 33 theo thứ tự ID tăng. Thử 25% và 75%, trọng số, số tiền cố định và từ chối tổng sai.
- Ba chủ hộ cùng chủ động công bố tên hộ. A trả 3.000.000đ, B trả 2.100.000đ, C trả 1.200.000đ chia đều. Chỉ C cần trả A 900.000đ. C báo đã trả, B và C không được xác nhận nhận thay A. A xác nhận một lần thì cả ba cân bằng. Thử gửi lặp, từ chối hoặc rút yêu cầu, kiểm tra nhật ký và số dư.
- Thử chủ đại gia đình ngoài nhóm chi, viewer, thành viên đã gỡ và ID của đại gia đình khác. Kiểm tra không phát sinh giao dịch hoặc số dư M4.

## M6
- Gia phả chỉ xuất hiện ở đại gia đình. Tạo hai người giả, nối cha/mẹ → con và vợ/chồng. Thử tự nối, nối ngược thành chu trình và ID khác phạm vi. Chọn tên ở đầu liên kết để đổi hồ sơ đang xem.
- Tạo tài sản có ngày mua, hạn bảo hành, serial giả. Tải PDF hoặc ảnh dưới 2 MB, thử người ngoài hộ tải cùng ID. Bật nhắc, kiểm tra sự kiện lịch cùng phạm vi. Sửa tắt nhắc rồi kiểm tra lịch đã gỡ.
- Xe bắt đầu 100 km, đổ đầy 10 L. Tiếp đến 200 km đổ đầy 10 L, kết quả 10 L/100km. Thử một lần đổ thiếu ở giữa, odo giảm, ngày lùi. Mốc bảo dưỡng km hiện trong hồ sơ.
- Hóa đơn cá nhân hoặc hộ ghi chi phí dự kiến và lịch sử payment. Thử người khác sửa của mình, viewer ghi mới, người khác hộ đọc. Kiểm tra không tạo giao dịch M4.
- Bộ tính tiết kiệm 10 triệu, 6%/năm, 12 tháng lãi đơn 600.000đ. Vay 12 triệu không lãi trong 12 tháng trả đều 1 triệu. Chia 101 đồng cho 3 người có hai phần thêm một đồng.

Hoàn thiện M6 cần thử thêm nhiều hạn nhắc, sửa giữ/gỡ nhắc, xóa hồ sơ gỡ lịch, ngày 31 qua tháng 2 và hoàn kỳ mới nhất. Gia phả hiển thị thế hệ 1–2, nút phóng to/thu nhỏ và chọn người. Xóa chi phí không thay số km vật lý của xe.

## M7a
Bổ sung 6 món hai lần vẫn là 6 món. Gõ nam trong nguyên liệu tìm món nấm. Chọn món từ kết quả, đưa vào thực đơn hôm nay. Xếp trứng sốt cà chua vào hai bữa, đi chợ có 6 quả trứng và 400g cà chua. Đánh dấu đã mua, tạo lại lượng không đổi vẫn giữ dấu. Mục tự thêm không bị mất. Đổi lượng phải bỏ dấu mua cho nguyên liệu đổi lượng.
Kiểm tra hộ khác không thấy món, member không xóa món của owner, viewer không cập nhật danh sách. Thử sửa với version cũ. Xem tuần kế tiếp không thấy dữ liệu tuần trước. Thử thêm/sửa/xóa công thức và chặn xóa món đang có trong thực đơn.

## M7b
Tạo lô trứng 2 quả có hạn hôm nay, có lời nhắc. Lọc và tìm món trứng sốt cà chua (3 quả), xếp hôm nay. Tạo đi chợ có trừ kho thì còn thiếu 1 quả, tồn thật vẫn 2. Ghi dùng 1 quả hai lần thì về 0 và gỡ lời nhắc. Thử dùng quá tồn, version cũ, khác hộ và viewer.
Kiểm tra ngày Việt Nam qua mốc UTC 17:00. Lô đã qua hạn không trừ vào mua thêm. Lô hết hạn trước ngày bữa tương lai không trừ dù hôm nay còn hạn. Lô cùng tên khác đơn vị không gộp. Tạo lại đi chợ không làm mất mục tự thêm. Xóa lô phải gỡ lịch nhắc.

## M7c
Dùng ảnh giả trong receipt-image.ts, đọc thật bằng OCR. Trứng 2 quả 30.000đ và thịt 0,5kg 65.000đ phải tạo hai dòng, 2 quả và 500g. Bỏ tổng hóa đơn, sửa tên, kiểm tra đơn vị và giá, nút lưu khóa đến khi xác nhận. Không có POST giá trước xác nhận. Sau lưu có hai lô và hai dòng giá, thịt là 13.000đ/100g.
Thử nhập cùng file lần nữa, UUID gửi lại, dòng âm hoặc ngày tương lai, khác hộ và viewer. Lần mua 2 quả giá 40.000đ so với 30.000đ hiển thị tăng khoảng 33,33%. Hủy dòng giá không xóa lô. Kiểm tra không gửi request HTTP ra khỏi loopback và không lưu tên hàng vào web storage. Chưa thử camera thật.

## M7d
Thêm Máy khoan demo, Kho → Kệ A → Hộp 2. Tìm Hộp 2 phải thấy đồ. Cho Bạn demo mượn, nút xóa bị khóa. Ghi nhận đã trả thì trạng thái về ở nhà và còn lịch sử. Lọc quá hẹn chỉ các lượt mượn chưa trả có due_on trước hôm nay. Thử cho mượn lặp, ngày trả trước ngày mượn, version cũ, member sửa đồ của owner, viewer và ID khác hộ.

## M7e · Sổ tay gia đình
Dùng dữ liệu giả, vào không gian hộ → 📒 Sổ tay gia đình. Thêm thợ demo private, kiểm tra tài khoản thứ hai cùng hộ và owner khác tác giả không thấy. Tác giả chọn Cả hộ, xác nhận rồi kiểm tra member/viewer thấy; member không được sửa mục người khác, viewer không ghi. Owner được sửa shared nhưng không đổi phạm vi của tác giả khác. Thu hồi về private rồi làm mới tài khoản kia, không còn thấy. Kiểm tra tìm kiếm và lọc nhóm/phạm vi, sửa/xóa, hai tab version cũ trả 409, hộ khác không đọc/ghi được. Kiểm tra dialog 360px/1366px, bàn phím và theme tối; xác nhận tel/mailto href với số/email giả, không thực hiện gọi/gửi thật. Điện thoại thật và hosting chưa nghiệm thu.

## M7f · Checklist du lịch / về quê
Chọn hộ → 🧳 Checklist chuyến đi. Tạo chuyến demo, chọn ngày qua Vuetify và mẫu Về quê qua VSelect, xác nhận dùng mẫu, thêm/bỏ việc rồi lưu. Kiểm tra tiến độ khi đánh dấu/bỏ đánh dấu. Tài khoản member cùng hộ được đánh dấu nhưng không sửa/xóa chuyến do người khác tạo; chủ hộ được quản lý. Viewer xem và không ghi, hộ khác không đọc/ghi được. Hai tab cùng version: thao tác sau trả 409, làm mới rồi mở lại. Đổi tên/điểm đến/ngày, sửa nội dung phải giữ những việc đã đánh dấu; dùng mẫu đặt lại sau xác nhận. Thử tìm, phân trang, xóa có xác nhận. Kiểm tra 360/1366px, theme tối và bàn phím trên thiết bị của người dùng; không dùng điểm đến/lịch trình thật. Chưa kiểm thử thiết bị thật hoặc hosting.

## M7g · Hub và đếm ngược
Mở Tiện ích ở 360, 1366 và 1920px: lưới dùng hết vùng nội dung, không tràn ngang; đổi ngày dương/âm vẫn chạy, chọn ngày bằng Vuetify, thử tháng nhuận. Thử sáng/tối, bàn phím, thu gọn sidebar và các phạm vi cá nhân/hộ/đại gia đình; module chỉ xuất hiện đúng phạm vi. Trong hộ mở ⏳ Đếm ngược ngày, tạo ngày demo hôm nay bằng DateField và nhóm qua VSelect, kiểm tra Hôm nay, sửa/xóa có xác nhận. Tạo ngày trước/sau để kiểm tra Đã qua/Còn ngày và bộ lọc, tìm kiếm, Làm mới qua ngày Việt Nam. Member không sửa/xóa mục người khác, viewer chỉ xem, hộ khác không đọc/ghi. Hai phiên version cũ trả 409. Chưa thử thiết bị thật hoặc hosting, không dùng ngày/lịch trình thật.

## M7h · Quỹ tiết kiệm
Dùng số liệu giả. Cá nhân → Tiện ích → 🐷 Quỹ: sổ tắt không thấy số tiền, chỉ chủ sổ chủ động bật từ Thu chi. Tạo mục tiêu 1.000.000, chọn ngày qua DateField; góp 500.000 đạt 50%, rút 150.000 còn 350.000 và 35%. Chọn góp/rút bằng VSelect, kiểm lịch sử đúng hai khoản và ví không thay. Đổi mục tiêu, tìm và phân trang, xóa quỹ trống; quỹ đã ghi không được xóa. Member trong hộ góp được nhưng không rút/sửa quỹ người khác; viewer chỉ xem. B không đọc quỹ cá nhân A hoặc quỹ hộ khác dù biết ID. Hai tab version cũ hoặc gửi lại request_id bị 409; rút quá số dư bị 422 và không đổi lịch sử. Tắt thu chi ẩn/chặn ghi quỹ. Thử dialog mobile/desktop, bàn phím/theme tối trên thiết bị người dùng; thiết bị thật và hosting chưa kiểm thử.

## Tối ưu bố cục Bộ tính / Sổ gia đình
Ở 360/1366/1920px, Bộ tính dùng hết vùng nội dung, desktop hai cột và mobile xếp dọc, thử ba phép tính và dữ liệu sai. Sổ gia đình chưa chọn hồ sơ phải có danh sách đầy ngang; chọn rồi mới chia cột. Thêm mới/Sửa mở dialog, desktop rộng tối đa 960px, mobile còn lề 12px và cuộn được. Thử ngày Vuetify trong dialog, lỗi ở trong form, Hủy và Escape giữ hồ sơ đang chọn. Nhật ký xe/thanh toán mở bằng nút riêng trong dialog, lưu xong đóng và cập nhật lịch sử. Thử keyboard/focus, theme tối và thiết bị thật khi UAT; chưa nghiệm thu thiết bị thật/hosting.

## M7i · Sổ nợ riêng
Cá nhân → Tiện ích → 📓 Sổ nợ riêng; sổ tắt chỉ hướng dẫn chủ động bật. Tạo tên giả, Tôi cho vay/đi vay qua VSelect, ngày qua DateField, gốc 1.000.000; ghi trả 400.000 còn 600.000, hủy trả còn 1.000.000 và lịch sử Đã hủy. Ghi đủ trả xong, nút Ghi khoản trả ẩn; kiểm tra quá ngày hẹn còn nợ có nhãn quá hạn. Thử tên/hạn/ghi chú sửa được, gốc/chiều/ngày không đổi sau có lịch sử. B không xem/sửa/xóa/hủy nợ A dù biết ID; hộ/đại gia đình không có shortcut. Version/UUID trùng bị 409, vượt còn lại/ngày sai bị 422. Lỗi mạng xem lịch sử trước ghi lại. Test 360/1366px, cuộn dialog và không tràn ngang; thiết bị thật/theme tối/hosting cần UAT thêm.

## Bé và vòng đời tài chính
Dùng dữ liệu giả: Cá nhân → 🧸 Bé nhà mình, tạo tên gọi/ngày bằng Vuetify, nhập số đo và lịch học/tiêm dự kiến, sửa/xóa nhật ký, version cũ bị 409. B hoặc chủ hộ không thấy bé riêng của A dù biết ID; chỉ đọc khi A chủ động chia sẻ vào hộ chung. Xóa bé gõ đúng tên, không còn nhật ký. Thử ngày trước sinh/số đo sai/done tương lai bị 422; không có tự đề xuất lịch tiêm/chẩn đoán. UAT thêm theme tối, keyboard, Android/iPhone thật và hosting.
Quỹ/Sổ nợ: owner tải JSON và kiểm tra record/entries đúng hồ sơ; member/viewer không export/state/purge hộ. Đóng quỹ có số ghi chép không thay ví, đóng nợ chưa trả đủ bị 422; đóng khóa ghi, mở lại ghi được. Xuất trước, xóa hồ sơ đóng bằng tên + mật khẩu, sai thông tin bị chặn và dữ liệu giữ nguyên. Kiểm tra 2 tài khoản, ID khác sổ, version cũ, CSRF và không cache API. JSON chưa có nhập lại tự động, không dùng file xuất chứa dữ liệu thật trong test.

## M8a · Checklist trước dùng thật
Kiểm tra ứng dụng ở Tiện ích: API phản hồi/cache không có API, không hiểu local secure-context là HTTPS production. Kiểm tra offline chỉ shell, cài/gỡ PWA desktop và hoãn/hủy cập nhật giữ form; chấp nhận mới reload. Android/iPhone thật, đóng app/Push, hosting HTTPS/SameSite/Secure/CSRF, cron/quota và rollback còn phải thử thủ công trước nghiệm thu M8. Không dùng dữ liệu thật khi chưa ký nhận.
Operator đọc BACKUP_RESTORE, sao lưu mã hóa vào private mới, giữ key riêng, diễn tập script dữ liệu giả và kiểm report. Mật khẩu sai, archive path traversal và schema/thư mục đã có phải bị chặn. Verify bảng/checksum/APP_KEY/login/IDOR trước đổi DB. Không thử restore vào schema app hoặc xóa DB theo prefix. Dependency audit/version ghi tại thời điểm kiểm, cần chạy lại trước phát hành.

## Sidebar theo nhóm
Ở desktop thử mở/thu nhóm, menu compact/expanded và cuộn riêng, brand/footer còn thấy, tooltip/nhãn bàn phím đầy đủ. Cá nhân có Nợ/Bé; hộ có Bé theo chia sẻ nhưng không có Nợ riêng, đại gia đình không có tài chính riêng. Click Khoản định kỳ/Bảo hành/Xe/Gia phả phải mở đúng phân hệ và aria-current đúng; đổi dropdown phải đổi active menu mà không load hai lần. Kiểm tra readonly vẫn chặn Thêm nhanh, theme tối và nội dung không tràn ngang khi đổi độ rộng. Mobile giữ 5 nút, menu nhóm desktop không lộ thành nút trùng. Không đổi API hoặc dữ liệu.

## Popup chọn không gian
Mở bằng chuột/Enter, kiểm tra ba nhóm, icon, tên/vai trò và tick không gian hiện tại. Chuyển sang hộ rồi mở lại phải chọn đúng, Escape/click ngoài đóng. Kiểm tra 360/1366px sáng/tối, tên dài, cuộn popup nếu nhiều không gian và không tràn ngang. Không đổi quyền hoặc danh sách spaces được backend trả. Chỉ dữ liệu giả, thiết bị thật chưa nghiệm thu.

## Trả góp
Dùng món giả 1.000.000 đồng/3 kỳ, kiểm 333.333/333.333/333.334, neo 31/1 → 28/2 → 31/3. Chọn tháng không có kỳ phải có nghĩa vụ 0. Tích kỳ tháng 1 nhưng ngày đóng tháng 2: nghĩa vụ tháng 1 được ghi, thực đóng tháng 2 tăng. Bỏ tích giữ lịch sử, tích lại không nhân đôi số đang đóng. Mở lịch các kỳ tích những tháng cũ. Kiểm filter và tổng tháng vẫn toàn sổ.
A cá nhân không lộ cho B; hộ member đọc khoản owner nhưng không sửa/tích, viewer không tạo/ghi; owner xử lý toàn hộ. Sau lịch sử không đổi lịch tiền, version cũ/trùng UUID/cross-period bị chặn. Đóng chỉ sau trả đủ, export có cả lần bỏ tích, đóng khóa ghi, mở lại và purge cần đúng tên/mật khẩu. Không đổi ví M4. Thử dialog ngày/select trên 360px/desktop, dark theme, keyboard; thử điện thoại vật lý/hosting còn pending.

## Nội dung lịch/tử vi 2.0
Dùng năm giả 1984 và năm xem 2026: Giáp Tý/Hải Trung Kim, Bính Ngọ/Thiên Hà Thủy, tuổi mụ 43; chi Tý–Ngọ ghi Lục xung nhưng không kết luận tai họa. Riêng con giáp không hiện nạp âm sinh khi chưa nhập năm. Kiểm năm trước sinh, 1900/2099/2100, đổi tab xóa năm sinh, URL/storage/request không chứa năm nhập. Tháng 6 nhuận 2025 bắt đầu 25/7, có 29 ngày, hết 22/8. Lễ tối đa 4/60 ngày, không vượt 2099, mở ngày bằng nút lễ đúng chọn lịch. Thử nội dung ngày, nhóm 12 giờ, DateField/VSelect, sáng/tối, 360/1366px, link nguồn và không tràn ngang. Luận giải thiếu nguồn vẫn ghi chưa có dữ liệu; câu hỏi tự nhìn lại không được hiểu là dự đoán. Thiết bị vật lý còn pending.

## Lịch sử trả góp nhập
Dùng dữ liệu giả để kiểm paid_on NULL: kỳ vẫn đã tích, lịch sử ghi chưa xác định ngày, còn phải đóng giảm, actual tháng không tăng và undated toàn sổ tăng. Bỏ tích rồi tích lại với ngày thực giảm undated và đưa vào actual đúng tháng. API không cho tích mới không ngày. Khi kiểm DB người dùng chỉ đọc đúng tài khoản/hộ, không đưa ảnh/nội dung thật vào test-results hoặc Git.

## Hồ sơ và cây gia đình
Dữ liệu giả: nhập biệt danh, giới tính, DateField ngày sinh không tương lai; thêm CCCD 000000000001 với mật khẩu, sau lưu ô trống và chỉ thấy ••••••••0001, không full số trong API/gia phả. Sai mật khẩu/format bị chặn, bỏ trống giữ, xóa cần mật khẩu.
Tải avatar giả JPEG/PNG/WebP, kiểm header/ảnh chuẩn hóa, header tài khoản đổi theo, ảnh SVG/quá 2MB/quá2048px bị từ chối. Owner gắn tài khoản vào đúng người; chưa chia sẻ không thấy trường riêng. Tự bật từng ô trong từng family, người khác chỉ thấy các trường đó. Thu hồi/mất membership không tải lại avatar được. Cây có initials khi thiếu ảnh, cặp đôi cùng thế hệ, đường nối cha mẹ/con, tìm kiếm/zoom/Vừa khung và scroll trên360px không tràn trang. Kiểm sáng/tối và quyền member/viewer không gắn tài khoản. Hồ sơ Bé không tự lộ ngày sinh lên cây. Kiểm thêm thiết bị vật lý/hosting còn pending.

## Trả góp nhiều kỳ
- Dữ liệu giả: hai hợp đồng, chọn từng ô/chọn tất cả kỳ tháng, bỏ chọn, Hủy xác nhận không ghi; chọn lại, chọn ngày qua DateField rồi xác nhận một lần. Lịch/tổng hai hợp đồng phải khớp.
- Trong lịch chọn nhiều kỳ cùng hợp đồng (kể cả kỳ cuối có phần lẻ); ngày đóng chung, lịch sử từng kỳ riêng. Kỳ đã tích không chọn lại; bỏ tích vẫn xác nhận riêng.
- Member không tích khoản người khác, viewer chỉ xem, chuyển phạm vi không mang lựa chọn cũ. Thay đổi version bằng phiên khác phải chặn cả nhóm, không có ghi dở.
- Mobile 360px/desktop, theme tối, dialog và nút đóng lịch có thể cuộn đến, không tràn ngang. Vòng đời hồ sơ nằm trong Quản lý hồ sơ.
- Tử vi năm 2026: liên kết đúng con giáp ở trang nguồn, không kèm năm sinh trong URL; năm khác không mượn bài 2026. Đây là liên kết ngoài, chưa có luận giải đầy đủ offline.

## Bé nhà mình · bố mẹ cùng xem
Bé giả mặc định riêng, tài khoản khác không xem dù cùng hộ. Tác giả chọn hộ qua VSelect. Tài khoản thứ hai chọn đúng hộ → Bé nhà mình, đọc hồ sơ/số đo/lịch, không sửa/xóa. Viewer đọc nhưng không ghi; hộ khác/đại gia đình bị chặn. Thu hồi → làm mới mất hồ sơ. Gỡ membership người đọc/tác giả mất quyền, thêm lại không tự khôi phục consent. Xóa cần tên, cascade nhật ký/share. Không dùng dữ liệu thật cho E2E.

## Cùng cập nhật bé
Dữ liệu giả A tạo hồ sơ/share hộ, B ban đầu chỉ đọc. A chọn Cùng cập nhật cho B, B thêm/sửa/xóa nhật ký được nhưng không sửa/xóa profile hoặc đổi quyền. A nhìn thấy mục B tạo; hai bên dùng version profile, bản cũ 409. A đổi B về Chỉ xem: B còn đọc nhưng không ghi; bỏ share thì B mất đọc. Viewer hộ không được cấp cập nhật; downgrade viewer chặn ghi, rời hộ xóa grant. Đổi hộ không mang editor cũ sang hộ mới. Kiểm VSelect trong dialog trên mobile/desktop.

## Hồ sơ xe có loại/biển số
Dữ liệu giả: tạo Ô tô biển 00a-000.01, lưu và xem 00A-00001, sửa lại không bị báo trùng với chính hồ sơ. Tạo biển cùng hộ khác cách chấm/gạch phải409, hộ khác độc lập. Để trống biển cho xe điện, xem Chưa có biển số, loại đúng. Xe điện không có lựa chọn Đổ xăng hoặc L/100km; ghi bảo dưỡng/sửa chữa được. Viewer chỉ đọc, member không đổi xe người khác. Sửa tên không gửi metadata bằng client cũ giữ cột cũ; NULL mới xóa. DateField/VSelect trong dialog và kiểm mobile/desktop, giữ dữ liệu nhắc/nhật ký.

## Admin tài khoản đại gia đình — chưa chạy UI ở lần bổ sung này
Dùng dữ liệu giả: chọn đại gia đình → Thành viên & tài khoản; owner cấp/thu hồi admin member; viewer không được cấp; chủ hộ bật/dừng cho phép thêm người. Admin tạo mới kèm hộ hoặc hộ mới, gán thành viên có sẵn cùng family; thử nhóm/hộ ngoài scope, tự gán, email trùng và membership có sẵn. Xác minh tài khoản mới phải đổi mật khẩu và đăng xuất được, admin không đọc sổ riêng. Mở/chọn VSelect trong hai dialog 960px ở desktop/mobile, thử dark mode. Người dùng yêu cầu bỏ test BE/FE, chưa thực hiện Playwright hoặc kiểm thiết bị cho phần này.

## Lời mời cài PWA — chờ thiết bị thật
- Dùng bản build/preview trong secure context: khi Chrome/Edge phát beforeinstallprompt, thẻ hiện Cài ứng dụng; bấm mới mở hộp cài native, từ chối không lặp ngay. Không giả lập event rồi tuyên bố đã cài native.
- Để sau và hủy hộp native: tải lại vẫn ẩn trong7ngày; localStorage bị chặn không gây crash (chỉ hoãn phiên). Cài xong có appinstalled hoặc mở standalone thì ẩn.
- Safari iPhone/iPad hiện Hướng dẫn cài, kiểm menu Chia sẻ/Thêm vào Màn hình chính, dialog đóng được bằng bàn phím/nút. Kiểm bố cục360px, safe area, dark mode và không đè bottom nav.
- Offline/lỗi máy chủ/cập nhật SW ưu tiên PwaStatus, không tự reload hay làm mất form. Không tự xin quyền Notification. Dev hoặc HTTP LAN không hứa có nút cài. Các ca native/thiết bị này chưa chạy ở lần thay đổi hiện tại theo yêu cầu bỏ test BE/FE.

## Back và khôi phục phiên — bản sửa theo video điện thoại
Chưa chạy Playwright/thiết bị ở lần sửa này theo yêu cầu bỏ bộ test. Người dùng thử sau khi cập nhật PWA: Trang chủ → Lịch → đổi tháng → Back về Trang chủ; Forward về đúng tháng; Lịch → chi tiết ngày → Back về tháng; đổi Xem ngày/Tử vi rồi Back; Sổ gia đình đổi module rồi Back đồng bộ menu và một lần tải. Mở VDialog rồi Back xem đóng lớp con trước; lưu trước khi thử với form đang nhập. Trang chủ đầu history được phép Back thoát hệ điều hành.
Đóng/mở app cùng URL khi phiên còn hiệu lực: thấy Đang khôi phục phiên, tự vào nếu /me200; offline/máy chủ lỗi hiện thử lại, /me401 mới yêu cầu đăng nhập. 419 khi đang đăng nhập làm mới CSRF/kiểm /me, không tự gửi lại mutation. Thử mất mạng/4G, thu hồi phiên và Quick Tunnel đổi host (host mới cần đăng nhập). Cookie có hạn120phút không phải remember-forever; chưa chứng minh lỗi mất cookie trên điện thoại vì video chỉ quay đến lúc thoát.

## Admin sửa/reset — chờ UAT giao diện
Sau cập nhật cả BE/FE: owner sửa basic/avatar người thường, delegated admin bị chặn khi target owner/admin/self/khác family; viewer không ghi. Chọn DOB trước2000 trong dialog960px, VSelect giới tính và file picker mobile; đổi/xóa/giữ avatar, ảnh quá giới hạn bị chặn. Hai phiên sửa cùng target phải409 nếu snapshot cũ. Reset cần mật khẩu admin/tên đúng, hủy target sessions, đăng nhập tạm gặp bắt đổi mật khẩu; tự đổi sau reset không cho request dùng password cũ ghi đè. CCCD/consent không lộ hoặc đổi. Chưa chạy bộ BE/FE hoặc thiết bị ở lần sửa; đã có31smoke giả rollback và disk riêng.

## Username và liên hệ
Dữ liệu giả riêng: login username có/không email; username uppercase chuẩn hóa; email không đăng nhập; email null nhiều tài khoản, username/email trùng bị chặn; đổi username/email cần password và phiên cũ hết hiệu lực. Self/admin thêm/xóa liên hệ, revision cũ409, viewer/chéo family bị chặn; gia phả không lộ liên hệ. CCCD không UI/masked/API ghi. Kiểm mobile390/320, DateField/VSelect và dialog cuộn tới mật khẩu/Lưu. Mã mời email khớp và username khách mới; không thử/reset tài khoản thật chỉ để làm fixture.
