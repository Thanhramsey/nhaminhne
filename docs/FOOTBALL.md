# Bóng đá · xử lý trận đang diễn ra

## 21/12/2026 · Cầu thủ đúng đội

Nguồn Arsenal–MU chứa một wrapper .team với hai .team-head và hai .team-content. Parser cũ duyệt toàn wrapper và coi index0 là home nên cả22 cầu thủ bị gán Arsenal. Parser mới đọc từng panel tương ứng header, chuẩn hóa tên đội rồi đối chiếu home/away của feed; không chia danh sách đôi bằng số cầu thủ hoặc tự đoán theo tên cầu thủ. Hỗ trợ cả hai panel trong một wrapper và từng wrapper riêng có một header/panel. Cấu trúc/tên không xác định thì không gán nhầm đội. Khử trùng theo side/số áo/tên, giữ rating null.

Cache detail.v3 bỏ qua kết quả gán sai ở v2 mà không clear cache toàn hệ thống. Diagnostic provider thực tế cho trận yêu cầu trả11home/11away; Raya ở home, Fernandes ở away và không ở home. Chỉ dữ liệu bóng đá công khai, không gọi tài khoản/gửi Push. PHP syntax đạt, không test/lint, không sửa FE nên không build lại hoặc tuyên bố UAT giao diện. Đóng/mở lại chi tiết để client lấy kết quả mới.

Nguồn cố định Bongda24h, ba giải epl/ucl/vleague như trước. Lỗi trước đây: parser results chỉ nhận FT/AET/PEN, fixtures chỉ nhận vs/HH:mm rồi lọc kickoff tương lai. Trận đang đá vì thế bị bỏ ở cả hai. Nguồn công khai đã có Arsenal–Man United với phút thi đấu nhưng parser bỏ.

Kết quả giờ gồm trận đang diễn ra và đã kết thúc. Trận live có field live:true, status giữ theo nguồn, homeGoals/awayGoals là tỷ số tạm. Chỉ nhận phút hợp lệ, HT/H1/H2/1H/2H/ET/ET1/ET2, không suy diễn live từ giờ khởi tranh và không gắn trạng thái cho trận hoãn/hủy. Live xếp trước, còn lại giữ thứ tự nguồn bằng sort ổn định. UI ghi Đang diễn ra, chi tiết nói rõ tỷ số chưa cuối.

Fixtures vẫn chỉ trận chưa bắt đầu và có kickoff hợp lệ để không ảnh hưởng PersonalAlerts nhắc trước trận. Endpoint/permissions cũ giữ nguyên. Detail resolve URL từ feed đã whitelist, không nhận URL ngoài từ client; source không có link chi tiết thì không tự tạo. Không có điểm cầu thủ khi nguồn thiếu.

Cache version football.v5, results30giây, fixtures/BXH180giây. Detail.v2 live30giây, còn lại180giây. UI tải lại results mỗi60giây khi document hiển thị, không loading và không mở chi tiết; unmount dọn interval. Refresh cùng tab không reset số trận người dùng đã mở thêm. Không hứa live chính xác từng giây; còn tùy độ mới nguồn. Không cache API trong PWA, API private/no-store.

Đã gọi provider thật ở CLI với nguồn công khai, xác nhận có target/live trong results và không có target đã bắt đầu trong fixtures. Diagnostic chỉ count/bool/status, không đọc tài khoản hoặc gửi Push. PHP syntax/TypeScript/build kiểm riêng; không chạy test/lint hoặc UAT điện thoại.
