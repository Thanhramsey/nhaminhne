# Nhà Mình Nè! • Giao diện
Nền sáng #F3F6F8, tiêu đề #183648, nút chính #167C68 chữ trắng, vàng #E5B65B chỉ nhấn trang trí. Be Vietnam Pro 400/600/700 qua Fontsource tự host WOFF2, swap, sans-serif dự phòng, giấy phép frontend/BeVietnamPro-LICENSE.txt. CSS chung áp dụng overlay và form. Dùng cùng bundle cho PWA, đặt textStyle.fontFamily cho ECharts khi bổ sung.

Trình đọc truyện dùng toàn màn hình trên mobile, có safe area; desktop mở rộng tối đa 1440px và chiều cao gần toàn màn hình. EPUB giữ cột chữ dễ đọc; PDF hiển thị trang liên tục theo chiều dọc, vừa chiều rộng mặc định, chỉ cuộn ngang khi người đọc phóng trang.

Bảng tùy chỉnh đọc nổi phía trên nội dung, cuộn riêng, giới hạn chiều cao và có nút đóng; điều khiển tối thiểu 44px. Nhóm nền, chữ, bố cục và tốc độ; chỉ hiện những tùy chọn phù hợp với định dạng sách. Khi đổi định dạng EPUB, cố giữ đoạn đang đọc; trạng thái và thiết lập lưu trên thiết bị.

Tủ truyện mobile dùng thẻ hai cột cho sách chữ và bộ truyện tranh; bìa tranh hiển thị trọn, không cắt. Danh sách tập có ba cột, xuống hai cột dưới 360px; bộ lọc tập thu gọn để ưu tiên nội dung và báo khi có lựa chọn đang áp dụng. Sách chữ chưa có bìa dùng biểu tượng sách, không tạo ảnh bìa giả.

Truy cập nhanh mặc định tối đa 8 mục, sắp lưới 4 cột và về 3 cột dưới 360px; hộp tùy chỉnh cho chọn và sắp thứ tự 4–8 mục theo phạm vi.

Lưới 4px, khoảng cách 8/12/16/24/32. Nội dung 16px, tiêu đề 21–34px. VBtn cao ≥44px. Nút và trường nhập bo 7px, khối 8–10px. VTextField có nhãn, VAlert cho lỗi, xác nhận thao tác phá hủy. Một cột 360px, không cuộn ngang. M2 thêm điều hướng dưới trên mobile, sidebar từ 960px, panel lịch chuyển thành chi tiết riêng khi hẹp. Luôn hiện tên và phạm vi, không hiện số tiền riêng ở trang chung.

M2 dùng điều hướng dưới 5 mục khi hẹp, sidebar từ 960px. Chi tiết ngày thay lịch tháng trên mobile, có nút quay lại. Số âm nhỏ đi cùng số dương lớn, ký hiệu N cho tháng nhuận, hình thoi vàng đánh dấu lễ. Ngày có sự kiện dùng icon: bánh cho sinh nhật, nến cho ngày giỗ, trái tim cho kỷ niệm/cưới và lịch cho sự kiện khác; hiện tối đa hai icon/ngày, phần còn lại gộp bằng số đếm. Ngày chọn có nền xanh; hôm nay có viền xanh. Icon đi kèm chú giải và tên sự kiện trong nhãn truy cập.

M2b hiển thị ba nút chuyển tab trong Lịch, trạng thái chọn dùng aria-pressed. Nhãn tiếng Việt và chữ mô tả phân biệt nhóm giờ. Lưới 12 con giáp có tên chi và con vật. Bảng giờ, trang tra cứu và ghi chú đều kế thừa Be Vietnam Pro. Chi tiết phương pháp mở bằng bàn phím qua Nguồn và giới hạn.

Xem ngày mặc định dùng thẻ tờ lịch giấy màu kem, đầu trang đỏ, ngày dương lớn và ngày âm/Can Chi phân cấp rõ. Có nút quay lại bố cục tra cứu cũ; trên màn hẹp các chi tiết giờ tự xuống hàng. Cấu hình nhắc mùng 1/rằm dùng VSwitch và VSelect, đặt ngày trước mặc định 3 ngày.

Khi đổi không gian, đóng danh sách chọn và phủ màn bằng hộp trạng thái căn giữa có vòng xoay cùng tên không gian đích cho tới khi `/me/space`, `/me` và quyền thành viên tải xong. Dùng màu theme và cùng bố cục đáp ứng desktop/mobile; không cho kích hoạt lại lúc đang bận.

## Giao diện web sau M2b
Vùng làm việc sử dụng chiều rộng còn lại bên cạnh menu trái. Khoảng đệm co giãn 20–40px. Từ 960px dùng menu dọc cố định rộng 214–248px, thu gọn còn 76px. Dưới 960px giữ điều hướng dưới và nút tài khoản góc phải. Form đăng nhập, hồ sơ và mật khẩu giữ giới hạn chiều rộng để dễ đọc. Khối ngày và lịch nhỏ dùng hai cột trên desktop.

Thanh trên cao 68px (62px khi hẹp) chứa lựa chọn không gian và menu tài khoản. Nút thu gọn phải có nhãn cho trình đọc màn hình. Avatar lấy chữ cái tên, không tải ảnh. Giao diện tối dùng nền #101C24, khối #192A35, chữ #E2EEE9, điểm nhấn #7ADCC5. Dùng biến CSS chung theo màu Vuetify, giữ Be Vietnam Pro. localStorage chỉ lưu tùy chọn nhaminh.theme và nhaminh.sidebar cho thiết bị, không chứa thông tin người dùng.

## M3
Chuông 44px cạnh tài khoản, số chưa đọc theo không gian. Hộp thông báo xếp dọc trên điện thoại, tách cột thiết bị trên màn hình lớn. Dấu chấm và nút đánh dấu đã đọc giúp nhận biết ngoài màu sắc. Icon ứng dụng dùng mdiHomeHeart, sinh bằng node scripts/icons.mjs trong frontend. PWA dùng cùng font Be Vietnam Pro tự host và theme web.

## Hộp sự kiện
Hộp thêm và sửa sự kiện rộng tối đa 800px. Giữ lề tối thiểu 12px mỗi bên trên màn hình hẹp. Biểu mẫu dùng toàn bộ chiều rộng hộp và cuộn dọc khi không đủ chiều cao.

## Ô chọn ngày và danh sách trên web và PWA
- Dùng DateField.vue với v-model là chuỗi ngày YYYY-MM-DD và label tiếng Việt. Hiển thị DD/MM/YYYY, thứ Hai đầu tuần, Hôm nay theo giờ Việt Nam. Dùng bộ chuyển ngày của Vuetify với parseISO và toISO để tránh lệch ngày. Khoảng hỗ trợ của lịch là 2000–2099. Bộ chuyển đổi âm lịch giữ riêng các ô ngày, tháng, năm và lựa chọn tháng nhuận.
- Dùng VSelect của Vuetify 3. Mỗi lựa chọn có title tiếng Việt và value đúng kiểu dữ liệu API. Mặc định viền outlined, màu primary, font Be Vietnam Pro. Dùng VDialog cho biểu mẫu có lớp chọn nổi. Kiểm tra chọn bằng bàn phím, đóng lớp con, cuộn và chế độ tối.
- Không dùng select hoặc input type="date" của trình duyệt trong template Vue. ESLint kiểm tra hai trường hợp này khi chạy npm.cmd run lint.

## M4 · Sổ thu chi
Không đặt số tiền trên trang chủ. Hiển thị rõ không gian và khoảng thời gian trong sổ. Màn hình hẹp ưu tiên ví và ngân sách, thao tác ghi nhanh ở đầu. Phân biệt thu, chi và chuyển bằng tên, biểu tượng, dấu và màu. Ngày dùng DateField, danh sách dùng VSelect, nhập VND có gợi ý định dạng. Biểu đồ ECharts SVG dùng Be Vietnam Pro và kèm danh sách số tiền chính xác.

## M5 · Hoạt động đại gia đình
Hai tab Lên kèo và Chia tiền. Hiển thị tên đại gia đình, kèo hoặc nhóm hiện hành. Dùng DateField, VSelect và nút chọn có aria-pressed. Tách đề xuất khỏi lịch sử thanh toán. Luôn ghi rõ bên trả, bên nhận, trạng thái và số VND, tránh chỉ dùng màu. Trên mobile giữ 5 nút dưới và mở module qua Trang chủ hoặc Tiện ích.

## Nội dung lịch và danh mục thu chi
Biểu tượng 12 con giáp kết hợp thẻ kiến thức Can Chi và năm âm, không tạo dự báo ngẫu nhiên. Danh mục gợi ý thêm qua thao tác chủ sổ, chỉ bổ sung tên chưa có cùng loại.

## M6
Sổ gia đình có bộ chọn phân hệ Vuetify, danh sách và chi tiết hai cột trên desktop, một cột trên mobile. Các ngày chưa biết bỏ chọn, không tự điền thành dữ liệu thật. Gia phả dùng liên kết cha/mẹ → con và nút tên để duyệt. Bộ tính có giả định ngay cạnh kết quả.

## M7a
Căn bếp dùng màu xanh và biểu tượng món ăn, thẻ công thức, ba tab Kho món / Thực đơn tuần / Đi chợ. Bộ lọc không dấu, chọn món ngẫu nhiên, tuần 7 thẻ responsive. Dialog công thức dùng VDialog rộng tối đa 800px, DateField và VSelect thống nhất. Trạng thái đã mua thể hiện cả dấu kiểm và gạch chữ.

## M7b
Tab Tủ lạnh nằm trong Căn bếp, dùng thẻ lô, số lượng rõ, vị trí và hạn. Dấu nhắc và chữ trạng thái đi cùng màu. Form có DateField, VSelect cho đơn vị/vị trí, lọc trạng thái. Link tìm món chuyển về kho món có bộ lọc. Mọi thao tác ghi hiện trạng thái đang xử lý, chặn nút trong lúc gửi.

## M7c
Tab Giá lần trước có thẻ đơn giá, ngày mua, cửa hàng và giá trước theo cùng đơn vị. OCR có ảnh đối chiếu, chữ gốc, bảng dòng sửa được và dấu xác nhận. Dòng chưa rõ đơn vị có cảnh báo bằng chữ. Camera dùng file input có capture environment, không yêu cầu quyền camera lúc mở ứng dụng. Năm tab căn bếp xếp lưới trên màn hình nhỏ.

## M7d
Trang Đồ này cất đâu có tìm kiếm, lọc phòng/trạng thái, thẻ vị trí và khối đang cho mượn. Dialog Vuetify tối đa 700px, DateField cho ngày mượn, hẹn và trả. Quá hẹn có chữ rõ ràng, lịch sử trong details, nút xóa vô hiệu khi đang mượn.

## Sổ tay gia đình
Module 📒 có thẻ liên hệ, nhãn 🔒 Riêng tôi / 🏠 Cả hộ, lọc Vuetify VSelect và tìm kiếm. Dialog tối đa 800px, cuộn dọc và còn lề 12px ở mobile. Nhóm sửa chữa, gara, cửa hàng, dịch vụ, khác. Mặc định riêng; xác nhận trước chia sẻ toàn nội dung và ghi chú. Nút gọi/soạn thư chỉ mở trình xử lý tel/mailto khi người dùng bấm. Giữ Be Vietnam Pro, màu theme và card responsive.

## Checklist chuyến đi
🧳 mở module checklist dùng chung trong hộ. Card thể hiện ngày, điểm đến, tiến độ dạng số và thanh, các việc có vùng chạm ít nhất 48px. Dùng Be Vietnam Pro và biến theme chung; thẻ giãn theo chiều rộng màn hình. Dialog tối đa 800px, cuộn dọc, DateField/VDatePicker cho ngày khởi hành và VSelect cho mẫu du lịch/về quê/tự soạn. Nêu rõ toàn hộ được xem trước lưu. Áp dụng mẫu phải xác nhận thay nội dung đang soạn và đặt lại đánh dấu; sửa nội dung bình thường giữ đánh dấu.

## Tiện ích rộng và M7g
UtilityHub dùng toàn bộ vùng làm việc, không áp class editor giới hạn 600px. Thẻ công cụ lưới auto-fit với bề rộng tối thiểu 290px, khoảng cách 20px desktop/12px mobile, icon 52px, mô tả và mũi tên, bo góc 8px. Phạm vi quyết định module hiển thị; không hiển thị dữ liệu thu chi riêng trong hub. Bộ đổi ngày tách hai cột dương/âm từ 960px, xếp dọc trên mobile, giữ DateField và chức năng đổi ngày.
Countdown có thẻ số ngày lớn, trạng thái Hôm nay/Đã qua bằng chữ, nhãn nhóm và ngày dương; dialog 800px, VSelect + DateField. Font Be Vietnam Pro và biến theme chung (--card, --line, --accent, --muted); hỗ trợ focus bàn phím. Cột mốc chia sẻ cả hộ được thông báo trước lưu.

## M7h · Quỹ tiết kiệm
🐷 Quỹ tiết kiệm xuất hiện ở hub trong cá nhân/hộ, không hiện số tiền tại hub/home. Card số dư, mục tiêu, tiến độ, ngày tùy chọn và lịch sử; dùng toàn chiều ngang lưới responsive. Nêu rõ phạm vi cá nhân hoặc chia sẻ hộ, đây là ghi chép độc lập với ví. Sổ tắt chỉ có hướng dẫn mở sổ, không hiện dữ liệu quỹ. Dialog 800px, VSelect loại góp/rút và DateField cho ngày; nhập tiền là chuỗi chữ số VND, có gợi ý định dạng. Lịch sử phân trang, không có nút xóa khoản đã ghi.

## Tối ưu Bộ tính và Sổ gia đình
Bộ tính toán không dùng giới hạn tools-form 760px: desktop từ 960px gồm cột nhập và cột kết quả, lưới metric có số lớn; mobile xếp dọc, không tràn ngang. Giữ nguyên thuật toán/giả định, không lưu dữ liệu nhập. Sổ gia đình có toolbar gọn, module selector và hành động; danh sách toàn chiều ngang khi chưa chọn hồ sơ, khi chọn mới chia hai cột. Thêm/sửa hồ sơ và thêm nhật ký xe/thanh toán nằm trong Vuetify VDialog tối đa 960px, có Hủy, khóa lúc gửi, lỗi trong dialog và cuộn dọc trên mobile. Chọn ngày và danh sách vẫn dùng DateField/VSelect. Dialog đóng bằng Hủy không thay hồ sơ đang chọn.

## M7i · Sổ nợ riêng
📓 chỉ hiện trong hub cá nhân, không hiển thị số tiền ở hub/home. Card lưới tận dụng chiều ngang, phân biệt Bạn cho vay/Bạn đi vay, số còn lại lớn, gốc/đã trả và trạng thái quá hạn/đã trả đủ bằng chữ. Tạo/sửa và ghi trả dùng dialog 960px, VSelect chiều vay, DateField các ngày; lịch sử có trạng thái Đã hủy và xác nhận hủy khoản trả. Nêu rõ riêng tư và không chuyển tiền/nhắc đòi nợ. Be Vietnam Pro/theme chung, mobile một cột và cuộn dialog.

## Bé nhà mình và vòng đời hồ sơ
🧸 ở Tiện ích cá nhân, không lặp hero/tên người dùng hoặc giải thích quyền đã hiện theo từng hồ sơ. Thanh tác vụ gọn; danh sách hồ sơ dạng thẻ có icon, ngày sinh, trạng thái chia sẻ, chiều rộng tối đa360px. Desktop khi đã chọn hồ sơ dùng cột danh sách tối thiểu320px cạnh chi tiết rộng; mobile xếp dọc. Biểu mẫu 960px dùng DateField/VSelect, mục số đo có cm/kg và số lẻ; nhãn lịch tự nhập, dự kiến/đã ghi nhận, riêng tư rõ ràng. Không biểu đồ chuẩn tăng trưởng/chẩn đoán/khuyến nghị tiêm. Xóa gõ tên và thông báo không có thùng rác.
RecordLifecycle dùng chung Quỹ/Sổ nợ: Xuất JSON, Đóng/Mở lại, xóa toàn bộ chỉ khi đóng; dialog xóa 800px yêu cầu tên và mật khẩu, nhắc nên xuất trước. Mật khẩu chỉ trong form tạm, xóa khi đóng form, không vào storage. UtilityHub tải lười để giảm JS màn hình đầu.

## M8a · Kiểm tra ứng dụng
🛡️ ở hub mọi không gian, không lộ trạng thái backup/số liệu tenant khác. Card full-width responsive hiển thị API, HTTPS/local, service worker, chế độ ứng dụng và cache chứa API hay không. Nút Kiểm tra lại không sửa/xóa cache hoặc dữ liệu. Phân biệt kiểm tra thiết bị hiện tại với nghiệm thu hosting/backup do người vận hành. PWA chỉ cập nhật sau xác nhận, hoãn giữ nội dung nhập. Cùng Be Vietnam Pro/theme.

## Menu trái theo nhóm
SideNavigation tách riêng, sidebar desktop 264px (224px từ 960–1250), compact 76px; brand và footer giữ cố định, phần nhóm cuộn riêng. Hằng ngày: Trang chủ/Lịch/Thêm nhanh. Tài chính: Thu chi/Quỹ/Khoản định kỳ và Sổ nợ chỉ cá nhân. Gia đình & nhà cửa: Bé chỉ cá nhân, Bếp/Đồ cất đâu/Bảo hành/Xe/Sổ tay chỉ hộ, Gia phả chỉ đại gia đình. Kế hoạch & gặp gỡ: chuyến đi/ngày đáng nhớ ở hộ, lên kèo ở đại gia đình. Công cụ và Quản lý ở mọi phạm vi. Nhóm rỗng không hiện.
Mỗi nhóm mở/thu được, tự mở khi điều hướng vào mục con. Active có nền xanh ngọc chuyển sắc, vạch trái và chấm; icon MDI, nhãn gọn và tooltip khi compact. Chỉ trạng thái compact lưu localStorage như trước, nhóm mở nằm trong phiên component. Be Vietnam Pro, màu sidebar xanh đậm hiện có, góc 7–10px. Mobile vẫn 5 nút, không đưa danh sách nhóm dài xuống bottom nav. M6 mở thẳng đúng phân hệ và khi đổi dropdown phải cập nhật mục active; tách key lần điều hướng khỏi tên module để không tạo lại component/request hai lần khi đổi nội bộ.

## Menu chọn không gian
Popup dùng danh sách native button gọn thay nút tonal khối xám. Chia Cá nhân/Hộ gia đình/Đại gia đình từ spaces đã được API cấp; mỗi dòng có icon, tên, vai trò và dấu tick/nền xanh khi đang chọn. Nhãn accessible vẫn là loại · tên để nhận biết đúng phạm vi. Rộng tối đa 360px, mobile còn lề 12px, box-sizing border-box cho popup và row để padding không gây tràn. Giữ Be Vietnam Pro, hỗ trợ theme tối, Enter mở, Escape/click ngoài đóng. Màu/icon chỉ minh họa, không thay quyền backend.

## Trả góp
Mục Trả góp nằm nhóm Tài chính cá nhân/hộ, shortcut 💳 tại Tiện ích. Lưới tận dụng chiều ngang, 4 thẻ tổng tháng và card khoản đáp ứng màn hình. Thể hiện trạng thái bằng chữ cùng tiến độ, không chỉ màu; checkbox Vuetify có nhãn kỳ + tên khoản. Tích/bỏ tích mở xác nhận, lịch các kỳ mở dialog cuộn, form 960px lề 12px. DateField/VSelect thống nhất, Be Vietnam Pro và theme hiện tại. Tổng toàn sổ ghi nhãn rõ để phân biệt kỳ đến hạn với ngày thực đóng. Không hiển thị tiền ở shortcut/home.

## Nội dung lịch và tử vi
Bộ chọn và kết quả tử vi dùng hết chiều ngang theo từng khu vực trên desktop, không giữ một cột điều khiển hẹp bên cạnh kết quả dài gây khoảng trắng. 12 biểu tượng con giáp, thẻ năm sinh/năm xem, các nhóm chi và chu kỳ có tiêu đề rõ; kết quả không dựa vào màu để phân biệt. Mobile xếp dọc, không tràn ngang; năm dùng VTextField, lựa chọn dùng VSelect, ngày dùng DateField. Ghi rõ nguồn/giới hạn và tách câu hỏi tự nhìn lại khỏi dữ liệu tử vi. CalendarFacts trong lịch sự kiện dùng details gọn; ở Xem ngày mở đầy đủ.

## Hồ sơ và cây gia đình
Hồ sơ toàn chiều ngang, hero avatar 104px desktop/64px mobile, form 2 cột từ 800px; DateField có min/max, VSelect giới tính, nhóm CCCD riêng và chia sẻ theo đại gia đình. Header dùng avatar đã tải, fallback initials. Không ảnh ngoài hoặc icon thay ảnh chân dung giả.
Cây dùng card 190px, vòng avatar64px, initials theo tên khi chưa có ảnh, màu nhánh và badge. Gom cặp đôi cùng thế hệ, trái tim giữa cặp, đường cha mẹ–con SVG; nền chấm nhẹ, tìm kiếm viền vàng, chọn viền xanh, Vừa khung/zoom/cuộn vùng riêng. Không encode giới tính bằng màu hoặc tự đoán từ tên. Chi tiết nằm dưới để giữ hết chiều rộng cây; theme tối/Be Vietnam Pro giữ nhất quán. CCCD không xuất hiện trên thẻ hoặc tooltip.

## Trả góp
Thẻ full-width theo lưới responsive có icon món mua, chip trạng thái, tiến độ và hai cột tiền. Bo 6–8px, không lặp giá trị gốc khi bằng tổng. Tác vụ thường dùng ở cuối thẻ; quản lý vòng đời trong details riêng. Chế độ chọn nhiều có thanh tổng kỳ/tiền và hộp xác nhận VDialog 960px, DateField. Không dùng ô tích để ghi ngay khi chưa xác nhận. Giữ tương phản theme tối và vùng chạm tối thiểu 44px.

## Bé nhà mình · chia sẻ
VSelect trong dialog hồ sơ: Chỉ mình tôi hoặc tên hộ, ghi rõ chia sẻ cả hồ sơ/nhật ký. Thẻ/chi tiết có tên hộ và Bạn quản lý/Chỉ xem; người đọc không hiện sửa/xóa. Hộ có Bé nhà mình trong nhóm Gia đình & nhà cửa và hub; mobile giữ 5 đích, không có trong Đại gia đình.

## Cùng ghi nhật ký bé
Trong dialog hồ sơ hiển thị tên thành viên và VSelect Chỉ xem/Cùng cập nhật, editor của viewer bị disabled. Nhãn Cùng cập nhật trên thẻ và chi tiết, tách nút nhật ký theo can_edit_records khỏi sửa/xóa hồ sơ theo can_manage. Giữ dialog 960px, DateField và Be Vietnam Pro.

## Metadata xe
Dialog xe có VSelect Loại xe và ô Biển số riêng, không bắt buộc. Thẻ và chi tiết hiện icon/type/biển số, giữ font và theme. Xe điện không hiện trường xăng và L/100km, không tự thay các nhóm lịch sử cũ.

## Tài khoản đại gia đình
Thành viên & tài khoản dùng toàn chiều ngang, lưới thẻ tự xuống cột theo mobile, chip phân biệt role và capability admin. Tạo/gán dùng VDialog tối đa 960px, lề 12px, nội dung cuộn, VSelect cho role/hộ; tài khoản mới có hướng dẫn đổi mật khẩu. Quyền thành viên/mã mời cũ đặt trong details, không trộn quyền admin tài khoản với quyền dữ liệu hộ. Desktop dùng nhãn Thành viên & tài khoản, mobile Thành viên trong phạm vi family; phạm vi cá nhân/hộ giữ Cá nhân.

## Mời cài PWA
Thẻ cài không chặn trang, góc dưới bên phải desktop, trên thanh điều hướng mobile và safe area. Dùng màu surface/primary theo theme, font Be Vietnam Pro, bo8px, nút ≥44px. Hai thao tác Cài ứng dụng/Hướng dẫn cài và Để sau; hoãn7ngày chỉ lưu timestamp nhaminh.install.snooze tại thiết bị. Hướng dẫn iOS dùng VDialog; mở app standalone ẩn lời mời. Tạm ẩn khi có trạng thái offline/cập nhật/lỗi. Không gộp cài PWA với xin quyền thông báo đẩy.

## Back trong web/PWA
Điều hướng shell qua Vue Router/hash: menu, tab lịch và chi tiết ngày có history để Back/Forward khôi phục màn hình; đổi tháng chỉ thay entry hiện tại. Không đưa tên, ID hồ sơ, ghi chú, tiền hoặc token vào URL/storage. Whitelist màn hình/module theo phạm vi, vẫn kiểm quyền API phía server. Tại Trang chủ đầu lịch sử, Back của hệ điều hành có thể đóng app; không tạo vòng lặp giữ người dùng. Các tab nội bộ module chưa tự biến thành route. Lúc khởi động có trạng thái khôi phục phiên; lỗi mạng không hiển thị như đã đăng xuất.

## Sửa tài khoản người nhà
Thẻ thành viên có avatar private hoặc initials, chip Cần đổi mật khẩu và nút Sửa tài khoản/Đặt lại mật khẩu theo can_manage. FamilyAccountEditor dùng VDialog960px, scroll, lề12px; DateField1900–hôm nay cho DOB, VSelect giới tính, VFileInput JPEG/PNG/WebP. Phân biệt rõ mật khẩu xác nhận của admin với mật khẩu tạm target. Hủy/unmount xóa password/file khỏi state; không localStorage. Reset hiển thị cảnh báo toàn tài khoản và nhập lại đúng tên.

## Thẻ người nhà và nhóm thao tác
Thẻ border nhẹ8px, avatar48px với hai chữ tên (bỏ biệt danh trong ngoặc khi tạo initials), email phụ và chip role có icon. Tài khoản đang dùng có nhãn Bạn; hộ hiển thị theo hàng nền nhẹ và nhãn Chủ hộ riêng. Footer chỉ có Sửa hồ sơ tonal/primary + Gán hộ text/icon, các thao tác reset/cấp-thu hồi admin gom vào VMenu dấu⋯ với VListItem icon/nhãn/mô tả. Vùng bấm44px, popup270px, keyboard/Escape theo Vuetify, aria-label cụ thể. Theme theo biến Vuetify, không đổi quyền hoặc API.

## Quyền thành viên và không gian
Danh sách quyền dùng hàng gọn: avatar chữ, tên, VSelect role rộng128–152px và icon gỡ có nhãn truy cập. Desktop chia danh sách/mời người thân, mobile một cột. Trường outlined density compact, vùng .v-input bên trong màn quản lý dùng border-box để chiều cao40px không cộng thêm padding; nút vẫn44px. Chữ phụ dùng --muted theo theme. Tạo không gian mở VDialog640px (lề12px, cuộn), nhận mã mời là ô nhập và nút cạnh nhau; không kéo nút kín trang.

Popup sửa tài khoản: Họ tên/email/biệt danh/giới tính cùng outlined, density compact, hide-details auto; grid gap16px, margin-bottom16px. Input bên trong form dùng border-box để VSelect không cao lệch so với text field; ảnh/mật khẩu cùng cách trình bày.

## Trang chủ/tiện ích trên mobile
<=959px Truy cập nhanh là lưới4cột icon42px + nhãn11px, mục tiêu bấm>=76px, <360px về3cột. Đặt sau thẻ hôm nay, trước agenda/lịch nhỏ; agenda rỗng giảm padding, không min-height dư. Phím tắt lọc theo scope hiện tại, không tải API module chỉ để hiển thị; điều hướng dùng go/shortcut chung. UtilityHub <=599px lưới3cột, icon40px/nhãn11px, bỏ mô tả dài và mũi tên; accessible name giữ tên tiện ích. Giữ mobile bottom nav5đích và khoảng an toàn dưới.

## Tên đăng nhập và liên hệ
Phân biệt Tên đăng nhập bắt buộc với Email liên hệ (tùy chọn), autocomplete username/email đúng mục đích; không gợi ý nhập email ở login. ContactFields dùng chung self/admin/create: 2cột desktop/1cột mobile, outlined compact40px, nhóm Liên hệ/Mạng xã hội/Thông tin thêm, label rõ và không kéo select cao dư. Tạo tài khoản gom liên hệ vào details tùy chọn; admin dialog vẫn960px/cuộn/footer cố định. Không CCCD ở giao diện hoặc tự chia sẻ liên hệ lên cây.

## Quản lý quan hệ gia phả gọn
Cây là nội dung chính, danh sách tên phụ đặt trong details. Quan hệ dùng thẻ lưới responsive310px tối thiểu, khoảng cách8px; icon trái tim/cha mẹ–con và nút gỡ44px có aria-label đầy đủ. Tên bấm mở hồ sơ, văn bản mô tả chiều quan hệ. Thêm quan hệ mở VDialog960px/lề12px với VSelect outlined compact40px, câu xem trước và Hủy/Lưu. Không kéo ba select dài trên trang. Popup teleport tự lấy biến màu Vuetify để nền/chữ tương phản cả hai theme; không dùng tên hoặc dữ liệu gia đình thực làm ví dụ trong mã.

## Chia sẻ hồ sơ bé
Mobile/PWA <=959px: chuyển Thẻ/Danh sách chỉ dùng icon44px, có aria-label/title và aria-pressed; desktop giữ chữ. Module gắn utility-compact ẩn hero chỉ chứa tiêu đề/giới thiệu trùng shell, bỏ khung/padding dư của utility-controls-panel; pantry giữ số lô sắp hết/quá hạn. UtilityHelp đưa hướng dẫn dài thành details mở được (desktop mở sẵn), không ẩn cảnh báo/empty-state/nội dung bản ghi. Card/list giảm padding14px/gap10–12px, vẫn giữ mọi nút >=44px. Tab bếp cuộn ngang, phần tổng trả góp giữ số và chú thích với spacing nhỏ hơn.

Xe/Tài sản/Định kỳ: mỗi card và list row có vùng mở chi tiết riêng, Sửa/Xóa là nút độc lập ngay trên grid, không lồng button trong button. Sửa nạp đúng metadata/nhắc/version rồi mở dialog trực tiếp; lưu xe trở về grid. Xóa mở dialog xác nhận tên và hậu quả, dùng version của row; viewer không có nút ghi, member chỉ row của mình. Chi tiết xe không còn nút sửa/xóa hồ sơ trùng.

Chi tiết xe mở trong dialog1040px, header tên xe và footer Đóng cố định, body cuộn chứa hồ sơ/nhắc hạn/hóa đơn/lịch sử. Danh sách xe luôn full-width kể cả đã chọn xe; đóng dialog giữ lựa chọn, Làm mới nền không tự bật lại dialog. Các form sửa/thêm nhật ký mở dialog hiện có trên lớp chi tiết. Các phân hệ khác giữ bố cục đang dùng.

Thiết kế record mới: nền surface trung tính, card border14px và shadow rất nhẹ; xanh primary chỉ nhấn icon/selected/hành động. Mỗi record chia record-heading, record-body, record-actions để không trộn tiêu đề/metadata/nút thành hàng flex hỗn tạp. Cards có footer thao tác tách viền; list là ba vùng tiêu đề/thông tin/thao tác, container hẹp850px giảm2cột và500px xếp dọc. Bộ đổi kiểu xem dùng segmented surface trắng/nền xám. Giữ trạng thái quá hạn, selected và nội dung người dùng.
Xe cộ/Sổ gia đình: hồ sơ và thêm nhật ký dùng VCard trong VDialog960px, header/footer cố định, body cuộn và input outlined; desktop2cột/mobile1cột. Sửa chi phí bỏ prompt native, dùng dialog640px có amount/note/Lưu/Hủy và lỗi ngay trong dialog. Không đổi chính sách quyền hoặc endpoint/version.

Thanh điều khiển tiện ích dùng UtilityToolbar: input/select outlined compact nhưng vùng field/nút tối thiểu44px, gap12px. Desktop bộ lọc co giãn bên trái, hành động Thêm/Làm mới bên phải, tự wrap theo chiều rộng. Mobile ô tìm kiếm full-width, bộ lọc hai cột và nhóm hành động hàng riêng co giãn; không đổi nút lọc thành tự submit hoặc ngược lại. Chỉ áp provider/style trong toolbar, không ảnh hưởng form thêm/sửa hay DateField trong dialog.

Danh sách bản ghi tiện ích dùng RecordView chung: hai nút Thẻ/Danh sách có icon, aria-pressed và vùng bấm44px. Mặc định thẻ; danh sách là hàng full-width có đường phân cách, xếp lại metadata/hành động và xuống dòng trên mobile, giữ nội dung/nút/quyền/chọn hiện hành. Nhớ mode theo tài khoản/module ở thiết bị, chỉ lưu chuỗi cards/list. Không đổi lưới trang hub, cây gia phả hoặc timeline nhật ký.

Ảnh/video chọn cùng VFileInput nhiều tệp, gửi lần lượt và hiển thị tiến độ X/Y; không cap4tệp. Video trong timeline có controls/playsinline, không autoplay, preload none; ảnh vẫn mở lớn. Login có checkbox remember30ngày và autocomplete username/current-password, trình quản lý mật khẩu thiết bị tự xử lý lưu/điền; không lưu password vào localStorage.

Nhật ký hiển thị timeline có đường dọc/dấu mốc và tiêu đề tháng/năm, bộ lọc VSelect năm/tháng/thứ tự tự xuống cột trên mobile. Lưới ảnh lazy-load bo góc; bấm mở ảnh lớn trong VDialog. Form nhật ký có VFileInput nhiều ảnh, preview/gỡ, giữ VDialog960px cuộn và gap giữa trường.

Form VDialog dùng một cột và gap14px giữa VSelect chia sẻ hộ, đại gia đình, tài khoản bé và ghi chú. Nhóm quyền người cùng cập nhật có nền nhẹ, viền bo và grid gap12px riêng giữa các VSelect để label không chạm nhau. Ảnh tài khoản liên kết cắt tròn ở chi tiết và vuông bo góc trong thẻ; ảnh luôn qua API private/no-store. Family reader chỉ thấy ảnh khi tài khoản bé đồng ý cho đúng family; household reader dùng biểu tượng mặc định. Trong scope đại gia đình chỉ hiển thị nội dung đã chia sẻ, không render nút ghi.

Màn Thông báo trên mobile: nội dung14px, heading16–17px, padding16px và gap12px. Danh sách/empty state ưu tiên trước; trạng thái thiết bị và nút bật/tắt/gửi thử luôn hiện. Cách nhận lời nhắc và hướng dẫn cài app dùng details/summary thu gọn mặc định, có focus bàn phím. Phản hồi thao tác/lỗi không đặt trong phần thu gọn.

Sửa sự kiện: khi đổi ngày/chu kỳ/số ngày nhắc, xác nhận bằng Vuetify dialog trong form, giải thích ảnh hưởng đến trạng thái nhắc của toàn chuỗi. Xóa sự kiện cũng cần dialog xác nhận tiếng Việt; không dùng browser confirm. Nhắc trước 0 ngày có nghĩa nhắc từ08:00 ngày diễn ra.

Thẻ lịch nhỏ Trang chủ mặc định thử kiểu tờ lịch: header đỏ dịu, số dương lớn kiểu serif, thứ và ngày âm. Mũi tên đổi từng ngày; nút chuyển hai chiều giữa tờ lịch và lưới tháng cũ. Không đổi dữ liệu ngày.

Chuẩn chiều cao trường Vuetify: density default/comfortable56px, compact44px cho v-field và input; không đặt chiều cao khác cục bộ nếu không có yêu cầu density đặc biệt. DateField không tự thêm margin dưới, khoảng cách do grid/form cha.

## Khung PWA iPhone
Viewport phủ màn hình nhưng vùng thao tác chừa safe-area bốn phía. Mobile giữ input/textarea 16px, nút ≥44px, không cấm pinch zoom. Dialog dựa VisualViewport khi bàn phím mở; điều hướng dưới tạm ẩn khi đang nhập với bàn phím hiện. Screen/module mới cuộn đầu, lịch đổi ngày giữ vị trí; Back/Forward sử dụng savedPosition của router. Cập nhật PWA xác nhận bằng VDialog trước reload.

## Tủ truyện tranh trên mobile
Tủ truyện mở đầu bằng danh sách bộ; chạm bộ mới vào danh sách tập. Tìm bộ ở thư viện, tìm/lọc tiến độ/sắp tập trong chi tiết bằng VSelect; ảnh bìa giữ trọn trang, không crop. Trình đọc tranh dùng safe-area, nút ≥44px và bảng cài đặt cuộn từ dưới lên trên màn hẹp; giữ lật trang làm mặc định, không chặn phóng to bằng pinch.
