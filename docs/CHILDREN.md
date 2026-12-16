# Bé nhà mình · chia sẻ với hộ

Cá nhân → Bé nhà mình quản lý hồ sơ bạn tạo. Hộ gia đình → Bé nhà mình xem hồ sơ tác giả đã chia sẻ vào đúng hộ. Không có trong Đại gia đình.

Thêm/Sửa hồ sơ → **Ai được xem hồ sơ bé?** → Chỉ mình tôi hoặc một hộ bạn là owner/member. Chia sẻ bao gồm tên, ngày sinh, ghi chú và toàn bộ nhật ký. Chưa chia sẻ từng trường/tài khoản; một hồ sơ chỉ chia sẻ một hộ. Không suy diễn bố/mẹ theo tên/gia phả.

- Tác giả giữ quyền quản lý, sửa/xóa nhật ký và xóa hồ sơ có xác nhận tên. Người khác, kể cả chủ hộ, chỉ xem.
- Member/viewer cùng hộ được đọc. Viewer không tạo chia sẻ mới vào hộ đó.
- Chọn Chỉ mình tôi để thu hồi, giữ nguyên nhật ký. Người đọc rời hộ mất quyền ở request tiếp theo.
- Tác giả rời hộ: FK membership xóa share, giữ hồ sơ riêng. Tham gia lại không tự khôi phục consent.
- Không tự đồng bộ gia phả, sự kiện, nhắc việc hoặc gửi thông báo.

## Dữ liệu/API
Migration 000027 thêm child_household_shares: child_id PK, owner_user_id, household_id, timestamps; FK ghép child/owner → child_profiles id/owner, owner/household → household_members user/household; cả hai cascade delete. Index household/child. Không công khai hồ sơ cũ bằng migration.

GET /children mặc định chỉ hồ sơ auth, trả thêm households có thể chia sẻ; ?household=ID yêu cầu membership và chỉ share đúng hộ. GET /{id}/records kiểm tác giả hoặc share+membership, query household tùy chọn ràng buộc đúng hộ. DTO child thêm can_manage/shared_household_id/shared_household_name, bỏ owner/timestamps thừa. Metadata share danh sách đọc theo lô.

POST/PUT hồ sơ thêm shared_household_id nullable; vắng key khi PUT giữ nguyên, NULL thu hồi. Không nhận owner từ client. Khóa user/profile/membership và version trong transaction. Tất cả mutation chỉ tác giả; 403 chỉ được đọc, 404 ngoài quyền/tenant, 409 version, 422 validation.

Không chẩn đoán hoặc tự đề xuất lịch tiêm, không cache API/log nội dung sức khỏe. Giữ kiểm tra ngày/số đo cũ. Tests SQLite memory/sandbox chỉ dữ liệu giả.

## Nâng cấp
Giữ DB/env/APP_KEY, php artisan migrate rồi npm run build, không seed/reset. MySQL DDL commit từng phần, migration kiểm schema để tiếp tục nếu gián đoạn, không DROP bảng để chạy lại. Rollback bỏ quyền chia sẻ, giữ hồ sơ/nhật ký; cần kế hoạch sao lưu khi vận hành.
