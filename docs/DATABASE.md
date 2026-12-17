# ERD
Xem [sơ đồ Mermaid và ràng buộc](../DATABASE_DESIGN.md). Nguồn thực thi nằm trong backend/database/migrations.

## Migration trả góp
000024 thêm installment_contracts, installment_periods và installment_payments; local 27 migration. FK ghép theo sổ/hợp đồng/kỳ, UUID theo sổ, void giữ lịch sử; không di chuyển hoặc ghi đè bảng thu chi. ERD và quyền xem tại ../DATABASE_DESIGN.md, quy trình tại INSTALLMENTS.md.

Migration000031 mở rộng users cho username unique/email nullable và liên hệ riêng; không quan hệ mới. Xem DATABASE_DESIGN.md và USER_IDENTITY.md.
