# Ranh giới bảo mật
Không phục vụ gốc repo qua HTTP. Chỉ backend/public được công khai. Không log mật khẩu, token, dữ liệu gia đình. HTTPS, Secure, HttpOnly cho session khi lên host. XSRF cookie riêng cho client. Không cho đăng ký công khai. Mỗi thao tác phải kiểm tra membership hiện tại. Chủ DB/hosting có thể đọc dữ liệu, chưa có E2EE. Không nhập dữ liệu thật.

## M1
Dùng middleware web cho session và chống giả mạo request trên nhóm API tài khoản, auth:sanctum kiểm tra phiên. Tắt xác thực bằng bearer. Không có public register. Kiểm tra quyền trên server qua Space::check và Gate manage-space. Owner không thể tự hạ quyền hoặc bị gỡ. ID không thuộc phạm vi trả 404. Lời mời là mã bí mật, chưa xác minh quyền sở hữu địa chỉ email qua SMTP. Chỉ chia sẻ mã riêng với đúng người, thu hồi ngay nếu lộ. Email đích đã có tài khoản phải đăng nhập đúng tài khoản trước khi nhận.

## M3
Service worker chỉ lưu giao diện chung, icon và font. Không lưu API, CSRF hay dữ liệu người dùng trong Cache Storage. Push cần thao tác đồng ý trên từng thiết bị. Máy chủ chỉ chấp nhận HTTPS ở fcm.googleapis.com, updates.push.services.mozilla.com và web.push.apple.com, tắt chuyển hướng. Kiểm tra lại chủ thiết bị, quyền sự kiện, hạn và trạng thái đọc trước khi gửi. Màn hình khóa chỉ báo có lời nhắc. Mở thông báo dẫn đến hộp của không gian đang chọn. Đăng xuất gỡ thiết bị, hết phiên tự nhiên không đồng nghĩa hủy đăng ký. Trên máy dùng chung cần tắt thông báo và đăng xuất.

## M4 · Thu chi
- Mặc định tắt. Chủ sổ cá nhân là chính tài khoản đó. Chủ hộ chỉ quản lý sổ chung trong hộ. Thành viên và viewer của hộ đọc được nội dung sổ hộ. Không có quyền kế thừa từ đại gia đình. Kiểm tra quyền tại mỗi lần đọc, ghi và xuất. Nếu người tạo lịch mất quyền ghi, lần đồng bộ đến hạn sẽ dừng lịch của họ.
- Dữ liệu được giữ trong MySQL khi tắt. Xóa giao dịch là xóa hẳn khỏi sổ, bản sao lưu cũ có thể còn. Lịch đã dừng vẫn giữ mẫu, bao gồm ghi chú, để các kỳ cũ còn tham chiếu. Không ghi nội dung vào audit, console hoặc web storage. Chưa có E2EE. Người có quyền truy cập trực tiếp MySQL hoặc bản sao lưu vẫn đọc được.
- Chủ sổ tải tệp qua API có xác thực. Xuất theo lô 1.000 dòng vào tệp tạm ngoài webroot, xóa sau khi gửi. Bảo vệ ô văn bản có tiền tố công thức bảng tính. Người dùng chịu trách nhiệm lưu giữ và xóa bản tải về. Chưa hỗ trợ nhập sao kê, kết nối tài khoản ngân hàng hoặc khoản tiền thật.

## M5
- Người trong đại gia đình xem được kèo. Nhóm chi là tập con riêng, kể cả chủ đại gia đình cũng cần được chọn. Thành viên đọc được toàn bộ khoản chi của nhóm mình. Người có quyền ghi có thể ghi hộ người đã ứng tiền. Đây là thông tin do nhóm tự khai. Người bị gỡ khỏi đại gia đình mất quyền truy cập. Người hạ xuống viewer chỉ được đọc nhóm đã tham gia. Các nhãn và số dư cũ được giữ để đối chiếu.
- Chia sẻ tên hộ chỉ khi chính chủ hộ chọn, không chia sẻ số dư, danh sách thành viên hộ hay dữ liệu tài chính riêng. Ngừng đại diện không đổi nhãn trong nhóm đã tạo. Cả tạo chi, thay đổi số dư, biểu quyết và xác nhận đều kiểm tra quyền phía server. Nhật ký không chứa nội dung chi hoặc số tiền.
- Không có QR, chuyển tiền, đối soát ngân hàng hoặc Push thật. Nếu một bên không còn tham gia thì nhóm cần đối chiếu riêng. Khi bên nhận còn quyền, họ có thể từ chối yêu cầu sai. Không ai được giả danh bên kia để xác nhận.

## M6
Dữ liệu gia phả chia sẻ toàn đại gia đình, không nhập thông tin nhạy cảm không muốn chia sẻ. Hóa đơn trong storage local ngoài public, tên ngẫu nhiên, kiểm MIME và quota, tải qua API auth. Không ghi tên tệp gốc vào metadata. File có thể còn trên bản sao lưu. Chủ hosting vẫn có thể đọc DB và storage. Không xóa dữ liệu tự động hoặc đồng bộ giao dịch khi ngoại tuyến.

## M7a
Kho món, thực đơn và đi chợ chia sẻ cho thành viên hộ. Không có quyền từ Đại gia đình. Không cache API, web storage hoặc gửi dữ liệu sang dịch vụ AI. Audit chỉ lưu mã hành động, người thực hiện, hộ và ID. Thao tác xóa là xóa DB, bản sao lưu cũ có thể còn. Công thức được sử dụng trong thực đơn phải gỡ khỏi thực đơn trước khi xóa.

## M7b
Tồn kho và ghi chú chia sẻ với toàn hộ, member/owner quản lý chung, viewer chỉ đọc. API không nhận household_id trong body để đổi phạm vi. Version và transaction chặn trừ lặp hoặc tồn âm. Audit chỉ ghi action, người, hộ và ID. Không gửi nguyên liệu sang dịch vụ ngoài. Ngày hạn do người dùng nhập và trạng thái không thay cho việc kiểm tra thực phẩm.

## M7c
OCR worker, core và ngôn ngữ phục vụ cùng origin. Không ảnh/chữ OCR trong API, web storage, audit hoặc PWA cache. Dừng worker khi rời component, ảnh xem trước dùng blob URL được thu hồi. cacheMethod none cho dữ liệu OCR. Chỉ các dòng xác nhận gửi vào transaction API hộ. Thành viên được ghi lần mua của mình, chủ hộ hủy mọi dòng, viewer đọc.
Không suy ra thông tin tài chính từ ảnh hoặc tự ghi thu chi. Hash chỉ chống nhập lại cùng bytes trong hộ, không phải chứng từ xác thực. Lịch sử giá và tồn chia sẻ toàn hộ. Không thử bằng hóa đơn thật có thông tin người mua.

## M7d
Vị trí và tên người mượn chia sẻ toàn hộ, không hiện trong đại gia đình hoặc hộ khác. Chưa có liên kết tài khoản người mượn hay xác minh việc giao trả. API kiểm tra membership, tác giả và version trong transaction. Xóa đồ xóa lịch sử trong DB, bản sao lưu cũ có thể còn. Không ghi tên đồ, vị trí hay người mượn vào audit.

## M7e · Riêng tư danh bạ
Bắt buộc membership hiện hành và phạm vi hộ trước mọi truy vấn contacts. Private chỉ tác giả xem được, kể cả owner cũng bị chặn. Chỉ tác giả thay visibility; owner có thể sửa/xóa liên hệ đang chia sẻ, member chỉ của mình, viewer chỉ đọc. Rời hộ mất quyền cả mục private. UI xác nhận chia sẻ toàn nội dung/ghi chú; audit không ghi số điện thoại, email hoặc nội dung. HTTP(S) website được validate, Vue escape nội dung, liên kết ngoài noopener noreferrer. API không vào cache PWA; không sync hệ thống, không gọi hoặc gửi thư tự động. Phiên đang mở cần Làm mới để nhận việc thu hồi chia sẻ; không thể thu hồi bản đã đọc/sao chép.

## M7f · Checklist chuyến đi
Checklist chia sẻ cả hộ, UI báo rõ khi tạo/sửa. Backend kiểm tra membership hiện tại và household_id trước tìm kiếm/ghi. Owner/member cùng đánh dấu, chỉ owner/tác giả sửa toàn bộ hoặc xóa; viewer không được ghi. UUID việc chỉ có hiệu lực bên trong checklist đã cấp quyền. Transaction khóa hộ/membership và version ngăn phiên cũ ghi đè kết quả người khác. Không lưu nội dung chuyến đi trong audit hoặc cache PWA; không dùng API ngoài hoặc tự gửi nhắc. Thu hồi membership có hiệu lực ở lần gọi API kế tiếp, không thu hồi bản đã xem. Chỉ dùng dữ liệu giả khi UAT.

## M7g · Countdown
Dữ liệu chia sẻ toàn hộ, UI nói rõ trước lưu. Scope hộ và membership trước tìm kiếm/phân trang/ghi; owner không được quyền truy cập hộ khác qua nhóm. Owner/member tạo, owner/tác giả sửa/xóa, viewer chỉ đọc; khóa hộ/membership và version chặn ghi đè. Audit không có tên, ghi chú hoặc ngày cột mốc; API không cache PWA. Số ngày tính phía server theo ngày Việt Nam. Không gửi dữ liệu bên ngoài, không tự tạo lịch hoặc thông báo.

## M7h · Quỹ riêng và hộ
Mọi truy vấn quỹ và lịch sử đi qua Book, kiểm owner cá nhân hoặc membership hộ hiện hành; đại gia đình không kế thừa quyền. Sổ phải chủ động bật, sổ tắt không trả số liệu và chặn ghi. Không hiện số tiền trên hub/home. Owner/member tạo/góp, owner/tác giả quỹ sửa/rút/xóa quỹ trống, viewer chỉ đọc. Khóa sổ và goal, version chung, UUID duy nhất sổ và FK ghép chặn liên kết chéo tenant/ghi trùng. Không lưu số tiền hoặc nội dung vào audit/log, không cache API. Tiền nguyên, chặn rút âm và tràn giới hạn. Khoản ghi bất biến, giữ quỹ có lịch sử; điều chỉnh bằng khoản ngược chiều. Không ngân hàng/QR/chuyển tiền hoặc thay ví. Kiểm lịch sử sau lỗi mạng trước khi tạo yêu cầu mới.

## M7i · Sổ nợ riêng
Backend không nhận owner/scope từ client; Book personal resolve người đăng nhập, quét/sửa/xóa/tìm/lịch sử đều giới hạn book_id. Chủ hộ/đại gia đình không có quyền đọc nợ cá nhân. Phải chủ động bật sổ cá nhân; tắt không trả số liệu và chặn ghi. FK ghép ngăn nối khác sổ, khóa sổ/nợ và version chống ghi đè, UUID chống trùng cả sau hủy. VND nguyên, trả không quá số còn lại, ngày không trước gốc/không tương lai. Giữ dấu hủy tài chính để đối chiếu; không log tên, tiền hoặc ghi chú, không cache API. Không nhắc đòi nợ, chuyển tiền hay thay ví; không đưa dữ liệu thật vào seed/test.

## Bé và xóa dữ liệu tài chính
Child profile luôn owner_user_id=auth, records được tìm sau profile đã kiểm quyền; membership hộ/đại gia đình không cấp quyền. Khóa user/profile + version ngăn xóa/sửa đồng thời. Không đưa số đo, ngày sinh, tên bé hoặc nội dung vào audit; không gửi dịch vụ ngoài, không cache dữ liệu trong PWA. Chỉ seed giả, không tự suy đoán/chẩn đoán hay lập lịch tiêm. Xóa profile typed-name xóa cascade ngay, audit chỉ ID/hành động còn lại.
FinancialLifecycle chỉ owner Book đang bật, export JSON là attachment/no-store trong phiên có quyền, không tạo file public. Đóng khóa ghi; purge yêu cầu closed/version/tên/mật khẩu và rate limit. Password không log/storage, xác minh Hash Laravel; CSRF bảo vệ yêu cầu ghi. Xóa entries rồi cha nguyên tử, audit không tiền/ghi chú. Người dùng tự giữ file xuất riêng tư; file tải về không tự bị xóa khi logout. Chủ hosting/DB vẫn có thể đọc dữ liệu như giới hạn kiến trúc hiện có.

## M8a · Hardening local
Đã thêm HTTP headers/no-store, CORS cùng origin, tắt serve disk private và lỗi SQL đã lược thông tin. .htaccess public cho phép đúng public nhưng root source guard giữ chặn source/.local, chặn storage/dotfiles/sensitive suffix, headers static. HSTS chỉ production HTTPS; CSP hiện chỉ frame/base/object, không quảng cáo là full CSP hoặc penetration test. Local còn HTTP/root DB/cookie không Secure, không đủ điều kiện production.
ZIP dùng AES-256 của libzip, mỗi entry có manifest SHA-256; không tự thiết kế crypto. Backup/restore CLI ngoài public, không thêm web admin toàn tenant. Khôi phục dùng tài khoản tạm chỉ quyền schema mới để SQL không được quyền sửa DB khác. Mật khẩu process env/temporary cnf không argv/log; cnf/SQL tạm quyền hạn chế, Windows cần kiểm ACL, operator phải dọn private staging nếu lỗi. APP_KEY giữ riêng, đúng fingerprint trước restore. Cần mật khẩu ngẫu nhiên mạnh, không dùng lời dễ đoán. Xem BACKUP_RESTORE và M8_LOCAL_REPORT cho giới hạn, artifacts giả còn ngoài Git, schema mới không tự xóa.

## Trả góp
Book khóa membership/sổ và hợp đồng trước xử lý; personal lấy đúng auth ID, household bắt buộc membership hiện tại. Người tạo/member không được tích khoản của member khác; owner quản lý hộ, viewer chỉ đọc. FK ba cột chặn thanh toán khác hợp đồng/sổ; API cũng lookup đầy đủ. Client không truyền amount của lần tích. UUID + version/khóa chống lặp, void không xóa dấu lịch sử. Lifecycle chỉ chủ sổ, kiểm mật khẩu/tên/version và đóng đủ trước purge. Không log bindings/tiền/ghi chú, export riêng no-store, không cache API. Tests InstallmentsTest + installments.spec dùng giả; sheet tham khảo không được import vào DB.

## Hồ sơ tài khoản và avatar
CCCD encrypted bằng APP_KEY, hidden model, không index hoặc dùng ghép danh tính. Theo yêu cầu mới: ngừng thu thập CCCD, không masked owner hoặc API ghi/xóa; giữ cột encrypted legacy. Không flash national_id/current_password/avatar và không log plaintext/bindings. Ngày sinh/giới tính/biệt danh/ảnh mặc định riêng, consent riêng theo family; owner không bật thay thành viên.
ProfileData chỉ select trường phục vụ DTO và whitelist, membership hiện tại của người xem được Tools/Space kiểm; join membership của người liên kết. Avatar family route kiểm cả hai membership + consent + linked record, no-store/nosniff; quyền technical admin/family owner không vượt consent. Xóa thành viên qua API xóa consent cũ. GD giải mã/tái mã hóa ảnh giới hạn kích thước, private UUID, không SVG/URL ngoài, dọn file khi thay/xóa/ghi lỗi. Không cấp static public access. Tests IDOR/consent/revoke/role/format/crypto/mask và upload dùng giả; không dùng CCCD hoặc ảnh người thật cho test.

## Chia sẻ hồ sơ bé
Theo yêu cầu mới, hồ sơ có opt-in share một hộ; owner_user_id từ auth bất biến. FK ghép của child_household_shares giữ đúng tác giả/membership, cascade thu hồi khi tác giả rời hộ; người đọc kiểm membership mỗi request. Cùng hộ không tự có quyền sửa/xóa/chia sẻ, kể cả owner. Private/khác tenant 404, read-only ghi 403. Không dùng active space/nút ẩn để cấp quyền. Form nói rõ chia sẻ cả hồ sơ/nhật ký; không share đại gia đình/gia phả. Không tự migrate consent hồ sơ cũ.

## Provision tài khoản theo family
Admin tài khoản là capability trong family hiện tại, không phải quyền toàn hệ thống/chủ hộ. Directory có tên/email/role/membership hộ đã được cho phép; với target quản lý được, có thêm basic profile/avatar/revision cho chức năng admin được yêu cầu. Gán người vào hộ là một ủy quyền truy cập dữ liệu dùng chung, cần chủ hộ phê duyệt và kiểm tra người phê duyệt vẫn owner tại lúc ghi. Luồng tạo mới không ghi đè tài khoản/email/membership. Theo yêu cầu mới, có chức năng sửa/reset riêng theo phân cấp và xác nhận admin (FAMILY_ACCOUNTS.md). Mật khẩu ban đầu do admin biết; bắt người nhận đổi trước API nghiệp vụ, bao gồm nhận lời mời. Không trả/log plaintext, không có public signup. Xem FAMILY_ACCOUNTS.md; UI và hồi quy tự động cho phần mới chưa chạy theo yêu cầu người dùng.

Tên đăng nhập unique lowercase, email nullable không dùng để login; đổi username/email yêu cầu password actor và thu hồi phiên cũ. Liên hệ tự nguyện chỉ self/admin can_manage, không DTO gia phả/URL/storage trình duyệt/log. Xem USER_IDENTITY.md. Không gọi dịch vụ MXH, xác minh số hoặc gửi email; không tự xóa dữ liệu legacy.
