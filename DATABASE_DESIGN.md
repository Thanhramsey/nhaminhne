# Thiết kế dữ liệu
```mermaid
erDiagram
 users ||--o{ household_members : joins
 households ||--o{ household_members : contains
 users ||--o{ family_group_members : joins
 family_groups ||--o{ family_group_members : contains
 users o|--o{ sessions : opens
```
MySQL InnoDB utf8mb4. Khóa chính ghép user_id và household_id hoặc family_group_id loại trừ membership trùng. FK xóa liên kết khi xóa cha. Session tham chiếu logic, không dùng làm quyền. Mỗi nhóm có owner độc lập, member thao tác theo policy, viewer chỉ xem. Không có quyền xuyên hộ, kể cả owner đại gia đình. Cá nhân suy ra từ user đăng nhập.

Ở các module mới chỉ một trong owner_user_id, household_id, family_group_id có giá trị, kiểm tra cả DB và request. Tách phạm vi trước tìm kiếm, thống kê, phân trang, export và tải file. Thêm index theo phạm vi và ngày. Timestamp UTC, hiển thị Asia/Ho_Chi_Minh, sự kiện cả ngày dùng DATE. Chưa có bảng tài chính.
