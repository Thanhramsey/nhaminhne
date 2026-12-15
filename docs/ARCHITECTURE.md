# Kiến trúc
SPA Vue 3, Router, Pinia, Vuetify 3 → proxy cùng origin → Laravel 13 /api/v1 → MySQL. Không cần daemon ngoài web và DB. Tổ chức theo tính năng với component, store và routes riêng. Tắt module bằng cách bỏ đăng ký route và shortcut đồng thời khóa API server. Module 3D sau MVP dùng import động riêng, không thêm Three.js vào bundle chung.
M2 tách lịch Việt UTC+7 có kiểm chứng khỏi dữ liệu dân gian M2b. Ba tab theo mục 8.1, thiếu nguồn hiển thị chưa có dữ liệu. M3 chỉ cache app shell, không cache API.

## Module trả góp
InstallmentSchedule thuần sinh lịch; InstallmentController + routes/installments.php dùng Book hiện có. Frontend src/installments tải động, tích hợp shortcut/nhóm Tài chính cho personal/household, không thêm SDK hoặc dịch vụ. Lifecycle tài chính dùng chung qua route prefix; không ghép ghi trả góp vào wallet transactions. Xem INSTALLMENTS.md.
