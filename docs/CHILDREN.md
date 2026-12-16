# Bé nhà mình · chia sẻ với hộ

Cá nhân → Bé nhà mình quản lý hồ sơ bạn tạo. Hộ gia đình → Bé nhà mình xem hồ sơ tác giả đã chia sẻ vào đúng hộ. Không có trong Đại gia đình.

Thêm/Sửa hồ sơ → **Ai được xem hồ sơ bé?** → Chỉ mình tôi hoặc một hộ bạn là owner/member. Chia sẻ bao gồm tên, ngày sinh, ghi chú và toàn bộ nhật ký. Chưa chia sẻ từng trường/tài khoản; một hồ sơ chỉ chia sẻ một hộ. Không suy diễn bố/mẹ theo tên/gia phả.

- Tác giả giữ quyền quản lý, sửa/xóa nhật ký và xóa hồ sơ có xác nhận tên. Người khác, kể cả chủ hộ, mặc định chỉ xem; tác giả có thể cấp riêng quyền cùng cập nhật nhật ký như mục 000028 bên dưới.
- Member/viewer cùng hộ được đọc. Viewer không tạo chia sẻ mới vào hộ đó.
- Chọn Chỉ mình tôi để thu hồi, giữ nguyên nhật ký. Người đọc rời hộ mất quyền ở request tiếp theo.
- Tác giả rời hộ: FK membership xóa share, giữ hồ sơ riêng. Tham gia lại không tự khôi phục consent.
- Không tự đồng bộ gia phả, sự kiện, nhắc việc hoặc gửi thông báo.

## Dữ liệu/API
Migration 000027 thêm child_household_shares: child_id PK, owner_user_id, household_id, timestamps; FK ghép child/owner → child_profiles id/owner, owner/household → household_members user/household; cả hai cascade delete. Index household/child. Không công khai hồ sơ cũ bằng migration.

GET /children mặc định chỉ hồ sơ auth, trả thêm households có thể chia sẻ; ?household=ID yêu cầu membership và chỉ share đúng hộ. GET /{id}/records kiểm tác giả hoặc share+membership, query household tùy chọn ràng buộc đúng hộ. DTO child thêm can_manage/shared_household_id/shared_household_name, bỏ owner/timestamps thừa. Metadata share danh sách đọc theo lô.

POST/PUT hồ sơ thêm shared_household_id nullable; vắng key khi PUT giữ nguyên, NULL thu hồi. Không nhận owner từ client. Khóa user/profile/membership và version trong transaction. Mutation hồ sơ chỉ tác giả, nhật ký cho tác giả/editor đã cấp quyền; 403 chỉ được đọc, 404 ngoài quyền/tenant, 409 version, 422 validation.

Không chẩn đoán hoặc tự đề xuất lịch tiêm, không cache API/log nội dung sức khỏe. Giữ kiểm tra ngày/số đo cũ. Tests SQLite memory/sandbox chỉ dữ liệu giả.

## Nâng cấp
Giữ DB/env/APP_KEY, php artisan migrate rồi npm run build, không seed/reset. MySQL DDL commit từng phần, migration kiểm schema để tiếp tục nếu gián đoạn, không DROP bảng để chạy lại. Rollback bỏ quyền chia sẻ, giữ hồ sơ/nhật ký; cần kế hoạch sao lưu khi vận hành.

## Cùng cập nhật nhật ký · 000028
Trong Thêm/Sửa hồ sơ, sau chọn hộ, từng thành viên có VSelect Chỉ xem/Cùng cập nhật. Mặc định hộ vẫn chỉ đọc như chia sẻ hiện tại; không tự cấp quyền cập nhật cho chủ hộ/họ hàng. Người được chọn được thêm/sửa/xóa nhật ký, gồm các mục người khác đã nhập. Chỉ tác giả hồ sơ được sửa tên/ngày sinh/ghi chú hồ sơ, cấp/thu hồi quyền hoặc xóa hồ sơ. Viewer của hộ không được cấp cập nhật; mỗi lần ghi kiểm lại vai trò hiện tại. Rời hộ xóa grant bằng FK, tham gia lại không tự khôi phục. Thu hồi editor vẫn được đọc nếu còn chia sẻ hộ; bỏ chia sẻ/move hộ xóa mọi grant.

POST/PUT hồ sơ nhận editor_ids list unique tối đa 100, chỉ user thuộc cùng hộ đang share và role owner/member, không gồm chính tác giả. Vắng trường giữ grants cũ nếu hộ không đổi; [] thu hồi. NULL hộ cần [] hoặc bỏ editor_ids để cascade. DTO thêm can_edit_records và editor_ids (chỉ tác giả nhận danh sách); households thêm members{user_id,name,role} để tác giả chọn đúng tài khoản. Nhật ký giữ version cấp profile; editor ghi tăng version của chủ hồ sơ, không lấy owner từ client. child_audits.owner_user_id là chủ hồ sơ, actor_user_id là người ghi; bản ghi cũ actor NULL có thể hiểu là owner theo quy tắc cũ. Không audit nội dung.

Migration thêm child_editors PK(child_id,user_id), FK (child_id,household_id)→child_household_shares và (user_id,household_id)→household_members, cascade. Không backfill editor cho dữ liệu cũ.
