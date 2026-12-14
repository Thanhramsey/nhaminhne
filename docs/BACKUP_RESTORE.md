# Khôi phục
Trước migration và mỗi ngày khi vận hành, dùng mysqldump --single-transaction --result-file=<tệp mới> -u <user> -p <db> hoặc export phpMyAdmin. Sao lưu riêng storage và khóa, mã hóa ngoài host, giữ 7 ngày và 4 tuần. Nhập vào schema mới qua phpMyAdmin, đối chiếu số dòng, FK, quyền, file và đăng nhập trước khi đổi DB_DATABASE. Không ghi đè schema cũ. Chưa diễn tập.
