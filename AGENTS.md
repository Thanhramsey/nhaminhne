# Quy tắc bắt buộc
- Trước khi sửa đọc toàn bộ PROJECT_PLAN.md, trạng thái và tài liệu liên quan. Kiểm tra Git, Laragon, PHP, Composer, Node và MySQL. Giữ nguyên thay đổi của người khác. Hỏi trước nếu chưa rõ về mất dữ liệu, bảo mật hoặc quyết định không thể đảo ngược.
- M0 → M1 → M2 → M2b → M3. Mỗi mốc có migration, UI tiếng Việt mobile-first, tài liệu API/ERD, test thực tế. Chạy toàn bộ lệnh README, ghi kết quả, lỗi, file và bước sau vào IMPLEMENTATION_STATUS.md. Chỉ commit và sang mốc kế khi đạt nghiệm thu. Không nhận đã thử thiết bị/hosting nếu chưa thử.
- Giữ Vue 3, TS, Pinia, Router, Vuetify 3, Vite, Be Vietnam Pro tự host, Laravel REST v1, Sanctum session CSRF, MySQL. Module độc lập, không Three.js trong MVP. Không mạng xã hội, chat, album, dịch vụ trả phí, production hay gửi thật.
- Chỉ dữ liệu giả. Không commit secret, backup, env, vendor hoặc dependencies tải về. Không reset DB hiện có. Chỉ test RefreshDatabase trên SQLite memory. Không mở đăng ký.
- Kiểm tra quyền phía server theo DATABASE_DESIGN.md cho từng truy vấn, kể cả export/file. Test chéo tenant và viewer. Không log token hay dữ liệu nhạy cảm, không cache API trong PWA.
- Lịch tuân thủ mục 8.1, UTC+7, kiểm nguồn và license, test tháng nhuận và ngày thiếu. Không bịa luận giải.
