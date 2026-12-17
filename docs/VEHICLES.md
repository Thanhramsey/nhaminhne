# Hồ sơ xe

Hộ gia đình → Xe cộ (hoặc Sổ gia đình → Xe cộ). Thêm/Sửa trong VDialog 960px; Loại xe dùng VSelect: Chưa phân loại, Ô tô, Xe máy, Xe máy điện. Biển số là ô riêng, bỏ trống nếu chưa được cung cấp. Giữ các ô odo, bảo hiểm, đăng kiểm và bảo dưỡng hiện có; không tự suy diễn ngày hoặc số km.

API lưu vehicle_type enum nullable (car/motorcycle/electric_motorcycle) và license_plate nullable ở tool_records, tách khỏi name/details. Biển số chữ/số ASCII, tối đa 20 ký tự nhập, bỏ dấu cách/chấm/gạch và viết hoa để đối chiếu. Đây là chuẩn hóa nhập liệu, không xác minh đăng ký xe hoặc chủ sở hữu. Unique (household_id,license_plate): cùng hộ không tạo hai hồ sơ cùng biển, khác hộ độc lập; nhiều xe chưa có biển được phép. UI chèn gạch ở định dạng phổ biến khi biết loại xe, còn định dạng khác giữ chuỗi chuẩn hóa.

POST/PUT chỉ module vehicles nhận metadata; module khác không được nhận giá trị xe. Trường vắng khi PUT giữ nguyên, NULL xóa; version/quyền/khóa hộ như cũ, member chỉ sửa xe mình tạo, viewer chỉ đọc. Trùng biển 409, sai loại/ký tự 422. CHECK MySQL không cho cột metadata ở module khác. JSON details không chứa biển số/loại xe.

Xe máy điện không ghi nhật ký đổ xăng mới và không hiện L/100km trên UI. Vẫn có sửa chữa/bảo dưỡng; lịch sử cũ giữ nguyên. Chưa có nhật ký sạc, kWh hoặc tính tiêu hao điện. Không tự tạo chi phí thu chi, lịch bảo dưỡng/đăng kiểm hoặc chuyển lịch sử giữa xe.

Migration 000029 chỉ thêm cột/index/CHECK, không tự phân tích tên hoặc đổi dữ liệu cũ. Các hồ sơ cũ chưa phân loại cho đến khi được nhập rõ. down từ chối khi còn metadata để tránh làm mất biển số/loại xe. Khi nâng cấp giữ DB/env, migrate và build, không reset/seed. Dữ liệu local do người dùng chỉ định được chuyển riêng bằng mapping kiểm trùng/transaction, snapshot private ngoài Git; giữ ID, nhật ký, nhắc, người tạo và dữ liệu khác.

Trong dialog nhật ký, loại nhật ký dùng VuSelect compact. Khi API từ chối ngày lùi có log mới hơn hoặc odo thấp hơn số hiện tại, trả nguyên nhân tiếng Việt; frontend hiện rõ validation thay vì thông báo chung.

Cho phép bổ sung nhật ký lùi ngày. Khóa nhật ký xe và đối chiếu số km với mốc gần nhất cùng ngày/trước/sau; chỉ từ chối khi số km phá vỡ thứ tự thời gian. Odo trên hồ sơ giữ max hiện tại, không bị giảm khi nhập lịch sử.

Chi tiết xe hiển thị tổng chi phí sửa chữa+bảo dưỡng, lọc nhật ký theo loại, tóm tắt loại/biển số/odo; bộ lọc dùng VSelect. Không cộng chi phí nhiên liệu vào tổng dịch vụ.
