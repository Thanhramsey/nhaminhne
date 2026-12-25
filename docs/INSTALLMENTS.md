# Quản lý trả góp

## UI22/12/2026
Thanh danh sách gom số khoản phù hợp/tổng, chọn nhiều kỳ và đổi Thẻ/Danh sách cùng một hàng. Mobile dùng icon cho chọn nhiều với nhãn truy cập, giữ vùng chạm44px. Chọn tất cả kỳ tháng này nằm trong thanh batch khi mở chọn nhiều.
Thẻ/list đặt Đóng hồ sơ màu đỏ cùng hàng Lịch các kỳ/Sửa/Xóa, không còn mục xổ Thêm và không hiện Xuất JSON. Hồ sơ đóng vẫn có Mở lại và quy trình xóa lịch sử bảo vệ như cũ; đây là thay đổi bố cục, không nới điều kiện đóng/xóa hoặc bỏ API export.
Bộ lọc mở bằng nút tháng ở đầu (tháng/năm/tên/trạng thái/Xem tháng/Làm mới), mặc định thu gọn. Tổng quan có Còn phải đóng trên header, mở để xem4số cùng ghi chú tổng chưa có ngày. Không đổi phạm vi số liệu. Lịch các kỳ có summary/tiến độ gọn, checkbox/kỳ/ngày/tiền cùng dòng; lịch sử ghi nhận thu gọn mặc định. HistoryControls giữ tìm/phân trang, không lặp thêm pagination cuối dialog. Câu hệ thống “Nhập từ ô đã tích trong sheet; chưa xác định ngày thanh toán thực tế.” bị ẩn ở UI, giữ nguyên DB và nhãn Đã đóng/Chưa có ngày. Các ghi chú khác vẫn hiển thị.
Người dùng đã chốt: kỳ thángM → sao kê21/(M+1) → hạn15/(M+2). Ví dụ kỳ11/2026, sao kê21/12/2026 và hạn15/01/2027; chỉ từ16/01/2027 mới quá hạn nếu chưa đóng. Đây là quy ước riêng của bảng người dùng, không tuyên bố áp dụng cho mọi ngân hàng. Frontend gửi cycle=statement21_due15 trên GET danh sách/chi tiết. Tháng theo dõi là tháng sao kê: chọn12/2026 lấy kỳ11/2026, ba tổng due/covered/remaining theo kỳ này; actual vẫn theo paid_on trong12/2026, undated không gán tháng.
InstallmentCycle chỉ derive period_month/statement_on/payment_due_on, không UPDATE due_on/paid_on hoặc lịch sử. due_on/first_due_on trong DB giữ mốc tháng kỳ cũ; form ghi rõ Ngày thuộc tháng kỳ đầu. Ngày sao kê và hạn ở chi tiết được tách riêng, quá hạn do server theo ngàyVN. describe.next_due_on là hạn thanh toán được derive trong chế độ này; không có cycle hoặc cycle=calendar vẫn giữ API cũ. Không schema/migration mới, không đổi tiền/UUID/version/quyền/luồng tích/batch. Các đoạn mô tả đến hạn trong phiên bản gốc bên dưới được thay bằng quy ước này khi UI gửi cycle mới. Chưa chạy test/lint/hồi quy thiết bị theo yêu cầu.

Cá nhân/Hộ → Tài chính → Trả góp (desktop), hoặc Tiện ích → 💳 Quản lý trả góp. Chủ sổ chủ động bật Thu chi trước. Khoản cá nhân chỉ chủ tài khoản xem; khoản hộ chia sẻ toàn hộ, kể cả viewer. Không có module này trong đại gia đình.

## Quy trình

1. Thêm khoản mua góp trong dialog 960px: tên món, đơn vị tùy chọn, giá trị gốc, số tháng và ngày đến hạn kỳ đầu.
2. Mặc định tổng phải trả bằng giá trị gốc. Nếu hợp đồng có phí/lãi đã xác định, bật tổng khác giá trị gốc và nhập tổng qua các kỳ theo hợp đồng. Không tự tính lãi/phí.
3. Chia đều bằng VND nguyên, dồn phần lẻ vào kỳ cuối; hoặc nhập số mỗi tháng và xem lại kỳ cuối trước lưu. Ví dụ giả 1.000.000 đồng / 3 kỳ = 333.333, 333.333, 333.334 đồng.
4. Chọn tháng/năm bằng Vuetify rồi bấm Xem tháng. Tích kỳ của khoản đã đóng đủ, xác nhận ngày thực đóng và ghi chú tùy chọn. Có thể ghi đóng sớm hoặc muộn so với hạn, nhưng ngày ghi đóng không được ở tương lai.
5. Mở Lịch các kỳ để tích các tháng cũ, xem toàn bộ kỳ và lịch sử. Bỏ tích có xác nhận, giữ dòng lịch sử Đã bỏ tích; có thể tích lại với lần ghi mới.
6. Lọc Chưa đến kỳ/Đang trả/Đã trả đủ hoặc tìm tên/đơn vị. Quá hạn căn cứ kỳ chưa đóng sớm nhất và ngày Việt Nam phía server, không phải số kỳ liên tiếp đã trả.
7. Chủ sổ có thể xuất JSON, đóng hồ sơ đã ghi đủ, mở lại. Xóa toàn bộ chỉ khi đã đóng, gõ đúng tên và mật khẩu hiện tại; không có thùng rác. Chỉ hồ sơ chưa từng có lịch sử mới xóa trực tiếp được.

Tổng tháng gồm: tiền đến hạn trong tháng; đã ghi cho các kỳ tháng đó; còn phải ghi cho tháng đó; thực đóng trong tháng theo ngày thực đóng. Đóng kỳ tháng 1 vào tháng 2 làm giảm nghĩa vụ tháng 1 nhưng nằm trong thực đóng tháng 2. Không có kỳ của hợp đồng ở tháng đã hết lịch thì không cộng vào nghĩa vụ tháng đó. Bốn tổng tính toàn sổ, không thay theo tìm kiếm/lọc trạng thái bên dưới. Đây là ghi chép do người dùng xác nhận, không đối soát ngân hàng.

Ngày cuối tháng neo theo ngày gốc: 31/1 → 28/2 → 31/3 trong năm không nhuận. Kỳ cuối điều chỉnh tiền lẻ, tổng luôn bằng tổng hợp đồng. Không suy ra lịch sử từ một số “đã trả N tháng”; người dùng tích đúng từng kỳ và chọn ngày ghi nhận.

## Quyền và tính nhất quán

- Mọi truy vấn/sửa/xuất đi qua Book, không nhận book_id hay created_by từ client. Owner hộ quản lý tất cả; member chỉ tạo/sửa/tích khoản mình tạo; viewer chỉ đọc. Cá nhân của A không đọc được bằng tài khoản B.
- VND nguyên trên PHP 64-bit/BigInt; API tiền dạng chuỗi. Lịch kỳ do server sinh, client không chọn số tiền của lần tích.
- Khóa sổ + hợp đồng + kỳ và kiểm version trong transaction; request_id UUID duy nhất theo sổ chống ghi trùng khi tích. Version cũ/đã tích/trùng UUID trả 409.
- Sau bất kỳ lịch sử nào, kể cả bỏ tích, không sửa gốc/tổng/số kỳ/ngày kỳ đầu/tiền tháng. Vẫn sửa tên/đơn vị/ghi chú. Đã đóng chặn ghi và bỏ tích.
- FK ghép ngăn liên kết kỳ/thanh toán khác sổ hoặc hợp đồng. Audit chỉ action/ID/người thực hiện, không log số tiền/ghi chú. API no-store, không lưu dữ liệu tài chính vào localStorage/PWA.
- Nếu lỗi mạng hoặc 409: làm mới và xem lịch sử trước khi thử ghi lại. Không tự động gửi lại một thanh toán mới.

## Phạm vi hiện tại

Tối đa 100 hợp đồng/sổ, 120 kỳ/hợp đồng, 1000 dòng lịch sử/hợp đồng; lịch 2000–2099, lịch sử phân trang 24 dòng. Mỗi tích là đóng đủ một kỳ; chưa hỗ trợ đóng một phần kỳ, lịch số tiền biến đổi từng tháng, tái cơ cấu, trả trước giảm lãi, nhắc tự động hoặc import sheet/XLSX. Ghi trả góp không tạo giao dịch hay thay số dư ví M4. JSON xuất chứa toàn bộ kỳ/lịch sử nhưng chưa có nhập lại tự động.

Sheet người dùng gửi chỉ tham khảo bố cục và thao tác tích; không sửa sheet, không nhập dữ liệu tài chính thật, không sao chép các khoản gốc vào seed/test. Kiểm thử chỉ dùng dữ liệu giả. Chưa nghiệm thu điện thoại vật lý hoặc hosting.

## Lịch sử nhập chưa rõ ngày (000025)
paid_on cho phép NULL trong dữ liệu nhập có kiểm soát nếu nguồn chỉ có ô đã đóng. API tích mới vẫn bắt buộc ngày thanh toán hợp lệ; không được tự lấy ngày nhập/ngày đến hạn làm ngày đã thanh toán. Kỳ có payment_id vẫn là đã đóng dù paid_on NULL. Những dòng này được tính đã đóng/còn lại nhưng không tính thực đóng của tháng. summary.undated là tổng active chưa có ngày trong toàn sổ và UI có chú thích. Để bổ sung ngày qua UI: bỏ tích lần cũ, tích lại với ngày thực đóng; giữ dấu lịch sử. Ngày đến hạn có thể khác ngày thực thanh toán. Migration down chặn nếu còn NULL để tránh mất ý nghĩa dữ liệu. Không có endpoint import công khai.

## Chọn nhiều kỳ · 16/12/2026

Bấm **Chọn nhiều kỳ**, tích những khoản muốn ghi hoặc bấm **Chọn tất cả kỳ tháng này** (chỉ các khoản đang hiện theo bộ lọc và có quyền sửa). Bấm **Xác nhận các kỳ đã chọn**, kiểm tra tên/kỳ/tổng, chọn ngày thực đóng và lưu một lần. Có thể mở **Lịch các kỳ → Chọn nhiều kỳ trong lịch** để chọn các kỳ khác tháng; những lựa chọn đã có được giữ khi mở lịch hợp đồng khác. Tối đa 120 kỳ/lần. Kỳ đã tích hoặc hồ sơ đã đóng không được chọn lại. Hủy hộp xác nhận chưa ghi dữ liệu; làm mới/thay tháng xóa lựa chọn. Các kỳ có ngày thực đóng khác nhau cần ghi thành nhóm riêng.

Backend POST payments/batch kiểm tra toàn bộ quyền, cặp hợp đồng/kỳ, version và trạng thái trước lưu. Khóa Book, hợp đồng và kỳ; tất cả trong một transaction, lỗi bất kỳ rollback cả nhóm. Mỗi hợp đồng tăng version một lần dù chọn nhiều kỳ. UUID đầu nhóm đặt trên khoản ghi đầu tiên theo ID kỳ; các khoản còn lại dùng UUIDv5(namespace=request_id, name=period_id). Gửi lại UUID kể cả sau bỏ tích trả 409. Không có tự gửi lại khi lỗi mạng. Số tiền luôn lấy từ lịch server, không có đóng một phần kỳ hoặc bỏ tích hàng loạt.

UI mới có icon món mua, phần trăm tiến độ, tiền đã đóng/còn lại và vùng kỳ theo tháng. Xuất JSON/đóng hồ sơ nằm dưới **Quản lý hồ sơ**, chỉ chủ sổ. Ẩn đúng ghi chú hệ thống nhập sheet cũ trên thẻ; vẫn giữ dữ liệu gốc/lịch sử và những ghi chú người dùng khác. Không chạy UPDATE xóa ghi chú hàng loạt hoặc tự tích dữ liệu local.

Không cần migration: tái sử dụng các bảng và FK hiện có (000024/000025), không sửa schema hay dữ liệu local.
