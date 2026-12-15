# Quy tắc bắt buộc
- Trước khi sửa đọc toàn bộ PROJECT_PLAN.md, trạng thái và tài liệu liên quan. Kiểm tra Git, Laragon, PHP, Composer, Node và MySQL. Giữ nguyên thay đổi của người khác. Hỏi trước nếu chưa rõ về mất dữ liệu, bảo mật hoặc quyết định không thể đảo ngược.
- M0 → M1 → M2 → M2b → M3 → M4 → M5 → M6 → M7 theo từng phân hệ. Mỗi mốc có migration, UI tiếng Việt mobile-first, tài liệu API/ERD, test thực tế. Chạy toàn bộ lệnh README, ghi kết quả, lỗi, file và bước sau vào IMPLEMENTATION_STATUS.md. Chỉ commit và sang mốc kế khi đạt nghiệm thu. Không nhận đã thử thiết bị/hosting nếu chưa thử.
- Giữ Vue 3, TS, Pinia, Router, Vuetify 3, Vite, Be Vietnam Pro tự host, Laravel REST v1, Sanctum session CSRF, MySQL. Module độc lập, không Three.js trong MVP. Không mạng xã hội, chat, album, dịch vụ trả phí, production hay gửi thật.
- Chỉ dữ liệu giả. Không commit secret, backup, env, vendor hoặc dependencies tải về. Không reset DB hiện có. Chỉ test RefreshDatabase trên SQLite memory. Không mở đăng ký.
- Kiểm tra quyền phía server theo DATABASE_DESIGN.md cho từng truy vấn, kể cả export/file. Test chéo tenant và viewer. Không log token hay dữ liệu nhạy cảm, không cache API trong PWA.
- Lịch tuân thủ mục 8.1, UTC+7, kiểm nguồn và license, test tháng nhuận và ngày thiếu. Không bịa luận giải.

- Bắt buộc cho toàn bộ web và PWA, kể cả module mới. Dùng Vuetify 3 VSelect cho danh sách chọn và dùng lại frontend/src/calendar/DateField.vue (VDatePicker) cho ô chọn ngày. Không dùng thẻ select hay input type="date" nguyên bản. Giữ đúng kiểu giá trị, kiểm thử mở và chọn trong dialog trên điện thoại và máy tính. Tuân thủ DESIGN_SYSTEM.md và chạy npm.cmd run lint trong frontend.

- M4 chỉ cho sổ cá nhân và hộ chủ động bật. Mọi truy vấn, báo cáo và tệp xuất đi qua Book đã kiểm tra quyền. Không log số tiền, ghi chú hay truy vấn có dữ liệu tài chính. Tính VND nguyên. Giữ khóa sổ, version và hai dòng chuyển ví trong một DB transaction. Chạy FinanceTest và E2E sổ tạm trước khi sửa quy tắc thu chi.

- M5 phải kiểm tra membership đại gia đình và danh sách nhóm chi riêng. Không đọc ví M4 để chia tiền. Phân bổ VND số nguyên, khóa nhóm và ghi trong transaction. Chỉ bên nhận xác nhận đã nhận. Không tự chuyển khoản hoặc suy đoán trạng thái thanh toán. Khi sửa chạy ActivitiesTest và E2E hai tài khoản giả.

- M7b tồn nguyên liệu dùng chung trong hộ. Khi sửa tính tồn hoặc đi chợ, chạy PantryTest và pantry.spec. Không tự đổi đơn vị, không trừ kho khi chỉ tính danh sách cần mua. Duy trì kiểm tra version, khóa hộ, hạn theo ngày bữa và mốc ngày Việt Nam.

- M7c OCR chạy cùng origin trên trình duyệt, không thêm CDN hay dịch vụ AI bên ngoài. Không gửi ảnh/OCR text lên API. Luôn duyệt các dòng trước lưu, hạn dùng mặc định trống. Chạy PricesTest, receipt.test và receipt.spec dùng ảnh giả trước khi sửa nhập hóa đơn. public/ocr sinh từ dependency khóa, không commit mô hình vào Git.

- M7e sổ tay luôn lọc hộ và (visibility household hoặc created_by hiện tại) trước tìm kiếm/phân trang/ghi. Owner không được đọc liên hệ riêng của người khác; chỉ tác giả đổi phạm vi chia sẻ. Member sửa/xóa của mình, viewer chỉ đọc. Khi sửa chạy ContactsTest và contacts.spec. Không log nội dung liên hệ, không tự đồng bộ danh bạ hoặc gọi/gửi thư.

- M7f checklist chuyến đi dùng chung trong hộ. Owner/member được đánh dấu từng việc; chỉ owner hoặc người tạo sửa danh sách và xóa. Mọi lần ghi khóa hộ/membership, kiểm tra version và ID việc trong đúng checklist. Không tự tạo sự kiện hoặc gửi nhắc. Khi sửa chạy TripsTest và trips.spec.

- Trang Tiện ích là lưới full-width, không dùng class editor hay max-width của form cho cả trang. Module mới bổ sung vào UtilityHub theo đúng phạm vi. M7g countdown dùng chung trong hộ; owner/member tạo, owner hoặc tác giả sửa/xóa, viewer chỉ đọc. Số ngày tính phía server theo Asia/Ho_Chi_Minh, không lấy đồng hồ client. Khi sửa chạy CountdownsTest và countdowns.spec, giữ test đổi ngày âm dương hiện có.

- M7h quỹ tiết kiệm đi qua Book đã kiểm quyền và chỉ hoạt động khi sổ chủ động bật. Không tạo quỹ cho đại gia đình; không hiện số tiền ở hub/home. Tiền VND nguyên, tổng và target trả chuỗi. Góp/rút chỉ ghi chép độc lập với ví M4. Khóa sổ và goal, kiểm version, request_id chống trùng; không rút âm. Khoản ghi bất biến; xóa lịch sử chỉ qua quy trình purge đã đóng, xác minh tên/mật khẩu của chủ sổ. Chạy SavingsTest, FinanceTest và savings.spec khi sửa.

- Bộ tính toán và danh sách Sổ gia đình phải dùng hết chiều ngang nội dung; chỉ chia cột danh sách/chi tiết khi đã có chi tiết. Thêm/sửa hồ sơ và ghi nhật ký dùng VDialog rộng tối đa 960px, lề 12px và cuộn được; DateField/VSelect trong dialog. Tách editingId khỏi ID hồ sơ đang chọn để hủy Thêm mới không làm mất lựa chọn. Khi sửa chạy tools.spec và calculator.spec.

- M7i Sổ nợ riêng chỉ resolve Book personal từ auth()->id(), không nhận chủ sở hữu/phạm vi từ client. Chỉ chạy khi sổ cá nhân bật. Gốc và khoản trả VND nguyên, FK ghép theo sổ, version và UUID chống trùng. Không trả vượt gốc còn lại, không gửi nhắc/đòi nợ hay đổi ví. Hủy khoản trả giữ dấu lịch sử; không đổi gốc/chiều vay/ngày bắt đầu sau lịch sử; xóa nợ có lịch sử chỉ qua quy trình purge đã đóng, xác minh chủ sổ. Khi sửa chạy DebtsTest và debts.spec.

- M7j Bé nhà mình mặc định và hiện chỉ riêng owner_user_id từ auth, không tự cấp quyền cho hộ/họ hàng. Không chẩn đoán, tính chỉ số sức khỏe hoặc tự đề xuất lịch tiêm. Phụ huynh tự nhập lịch học/tiêm dự kiến hay đã ghi nhận; số đo/mốc chỉ ngày đã qua. Mọi ghi khóa user/profile và version; child_records luôn qua profile đã cấp quyền. Xóa hồ sơ gõ lại tên, hard-delete cascade; audit không tên/số đo/nội dung. Chạy ChildrenTest/children.spec.
- Cập nhật vòng đời tài chính: chủ sổ được xuất JSON, đóng/mở lại và purge hồ sơ đã đóng có lịch sử qua endpoint riêng. Purge cần version, tên chính xác và mật khẩu hiện tại, có rate limit; xóa entries trước cha trong transaction. Fund đóng giữ số ghi chép, nợ chỉ đóng khi đã trả đủ. Chặn mọi ghi/hủy cũ khi đã đóng; không tự chuyển tiền. Chạy FinancialLifecycleTest/lifecycle.spec và các bộ tài chính hiện có.

- M8a công cụ vận hành chỉ CLI, không endpoint tải backup toàn hệ thống. Backup cần maintenance/dừng writer, mật khẩu môi trường ngoài Git, AES-256 libzip và thư mục ngoài public. Restore tự động chỉ local/loopback/schema nhaminh_restore_<12hex> mới và directory mới, tài khoản import chỉ quyền schema thử; không DROP/ghi đè DB hiện có. Không log SQL/bindings/secret, không bật Cron/Push/production. tools/m8-rehearsal.php chỉ tạo schema mới dữ liệu giả, giữ report .local ngoài Git. Chạy OperationsTest, FinanceTest, PWA update/readiness và bộ chung; M8 tổng thể còn cần thiết bị/hosting/UAT thật. Không xóa schema/artifact theo prefix hàng loạt.

- Điều hướng desktop dùng SideNavigation theo nhóm và phạm vi, không trộn quỹ/nợ/bé cá nhân vào hộ/đại gia đình. Sidebar có vùng cuộn riêng, brand/footer cố định, thu gọn vẫn có title/aria-label và active state. Mobile giữ 5 đích dưới. Mở M6 bằng registry:<module>, ToolsView kiểm module theo choices; đồng bộ dropdown với menu, không phát sinh request lặp khi đổi nội bộ. Chạy sidebar.spec/access.spec/tools.spec khi sửa menu.
