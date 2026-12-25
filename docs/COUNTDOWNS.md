# Đếm ngược ngày · 22/12/2026

Mốc thủ công vẫn dùng bảng countdowns của hộ, owner/member tạo và owner/tác giả sửa/xóa, viewer chỉ đọc. Bổ sung các mốc tự động chỉ tính lúc GET, không insert hoặc sao chép, không tạo nhắc Push mới.

AutomaticCountdowns lấy lần sắp tới trong366ngày, tối đa2099-12-31. Ngày hôm nay do server Asia/Ho_Chi_Minh, tính âm trên ngày dân sự UTC bằng Recurrence/lunar-months hiện có. Lịch hộ và lịch family chính auth còn membership, chỉ sự kiện once/yearly/lunar, mỗi sự kiện một lần kế tiếp; không lôi personal hoặc hộ khác, không mở rộng quyền sửa.

Sinh nhật từ Gia phả thuộc family auth còn tham gia: ngày sinh tài khoản chỉ khi linked membership còn và profile_family_shares.show_birth, hoặc ngày nhập thủ công đã chia sẻ trong cây như quy tắc Birthdays hiện có. Không lấy ngày sinh tài khoản riêng trực tiếp. Bỏ người đã ghi ngày mất. Sinh nhật bé chỉ từ child_household_shares đúng hộ và tác giả còn membership/chưa xóa mềm, không hồ sơ riêng chưa chia sẻ. Dedup sinh nhật cùng linked_user_id giữa cây/nhật ký, lấy một nguồn; 29/2 dùng28/2 khi không nhuận. Không trả năm sinh/tuổi gốc.

Giỗ từ details.anniversary (ngày dương đối chiếu âm đã nhập), regular/last tương tự lịch; không chuyển ngày mất thành ngày giỗ bằng suy đoán. Nếu anniversary đã có event_id cùng anchor/lunar thì dùng event nguồn. Mốc thủ công trùng tên/ngày chính xác được ưu tiên, không tạo thêm auto tương ứng; các hồ sơ tự động khác ID nhưng cùng tên vẫn giữ riêng. Tên sự kiện chứa Sinh nhật/Giỗ được phân nhóm để lọc, không thay recurrence người dùng đã chọn.

Ngày lễ: Tết Dương lịch1/1, Thống nhất30/4, Lao động1/5, Tổ quốc tri ân27/7, Quốc khánh2/9, Văn hóa Việt Nam24/11, Tết Nguyên đán1/1âm và Giỗ Tổ10/3âm thường. Đây là mốc ngày lễ cho kế hoạch, không phải toàn bộ lịch nghỉ bù/hoán đổi/nghỉ phép cho mọi cơ quan. Nguồn đã đọc22/12/2026: [Báo Điện tử Chính phủ – Lịch nghỉ lễ năm2027](https://xaydungchinhsach.chinhphu.vn/lich-nghi-tet-nghi-le-2027-119261115134738791.htm); có thể cập nhật danh mục khi quy định đổi. Không gọi API ngoài mỗi lần mở.

GET households/{household}/countdowns giữ q/status/page, thêm source=all/manual/automatic/birthday/anniversary/holiday/event. Merge/lọc/sort trước phân trang12, trả count/last_page/today/automatic_count và từng dòng automatic/source. ID tự động là chuỗi auto:..., không ghi được vào route CRUD chỉ nhận số. Tự động chỉ có sắp tới, bộ lọc Đã qua dành cho mốc thủ công. Không ghi kết quả/tên/ngày vào localStorage/cache/log.

UI giữ Thẻ/Danh sách, ô số ngày màu theme bên trái và tên/ngày bên phải, nguồn gọn ở chân, đánh dấu Hôm nay, sửa/xóa icon mép phải. Mobile bộ lọc2cột, Tìm/Làm mới cùng hàng và Thêm mốc luôn thấy. Bỏ khối hướng dẫn theo yêu cầu22/12; nguồn/quy tắc giữ trong tài liệu này. Không chạy test/lint, chưa UAT hồi quy âm nhuận/29-2/cross-tenant hoặc mobile thiết bị.
