# Đánh giá Three.js · 20/12/2026

Người dùng đã yêu cầu thử Three.js trong Nghe & thư giãn. Đã thêm three 0.187.0, @types/three cùng phiên bản, MIT. Bản license được giữ ở frontend/public/licenses/three.txt.

Tab Thư giãn có cảnh Chiều bên hồ, Đêm mưa ấm và Sớm trong rừng, dựng hình học trực tiếp, không mô hình/texture ngoài. Có ngôi nhà, mái tam giác, cửa sổ, cầu gỗ, cây, nước và hạt chuyển động. Người dùng vuốt đổi góc, mở rộng, tắt cảnh và chọn màu cảnh. Tùy chọn bật/tắt/cảnh lưu riêng từng tài khoản trên thiết bị.

Wrapper tải động canvas và Three.js khi mở tab. Canvas tắt khi đóng/rời tab, dừng animation khi ẩn trang hoặc ra khỏi vùng nhìn. Giới hạn 24 fps, pixel ratio tối đa 1.5, không bật shadow map/postprocessing. Tôn trọng prefers-reduced-motion bằng khung tĩnh, có fallback khi WebGL lỗi và giải phóng tài nguyên khi unmount. Không đổi player, bản phối hoặc âm lượng hệ thống.

Chưa đo FPS, pin, nhiệt hoặc xác nhận WebGL trên Android/iOS thật.

| Vị trí | Giá trị có thể có | Đề xuất |
| --- | --- | --- |
| Nghe & thư giãn | Cảnh nhà nhỏ, mưa hoặc đêm theo lựa chọn người nghe | Phù hợp nhất cho thử nghiệm tách biệt |
| Kỷ niệm của bé | Phòng ảnh 3D cho ảnh đã có quyền xem | Chỉ bổ sung nếu có nhu cầu, giữ timeline mặc định |
| Chi tiết bóng đá | Sân 3D tương tác để mở thống kê cầu thủ | Chờ nguồn tọa độ và thống kê đáng tin cậy |
| Thu chi, lịch, danh sách, công thức | Hiệu ứng trình bày | Chưa có lợi ích rõ cho thao tác hằng ngày |

Nếu triển khai, tải động khi bật cảnh, giới hạn độ phân giải, dừng vẽ khi app ẩn/đóng cảnh, có ảnh tĩnh cho thiết bị thiếu WebGL 2, tôn trọng giảm chuyển động và giải phóng geometry/material/texture. Asset tự host có license. Không truyền dữ liệu hoặc ảnh gia đình sang dịch vụ ngoài.

Đã tham khảo tài liệu chính thức [Responsive Design](https://threejs.org/manual/pages/responsive.html), [Cleanup](https://threejs.org/manual/pages/cleanup.html) và [WebGLRenderer](https://threejs.org/docs/pages/WebGLRenderer).
