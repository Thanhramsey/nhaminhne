<?php

namespace App\Finance;

final class Categories
{
    public const ITEMS = ['expense' => ['Ăn uống', 'Đi lại', 'Sinh hoạt', 'Sức khỏe', 'Chi khác', 'Thực phẩm', 'Nhà ở', 'Điện nước', 'Internet', 'Giáo dục', 'Con cái', 'Mua sắm', 'Giải trí', 'Du lịch', 'Quà tặng', 'Hiếu hỉ', 'Bảo hiểm', 'Sửa chữa'], 'income' => ['Lương', 'Thưởng', 'Thu khác', 'Kinh doanh', 'Lãi tiết kiệm', 'Quà nhận', 'Hoàn tiền']];

    public static function add(Book $book): void
    {
        foreach (self::ITEMS as $kind => $names) {
            foreach ($names as $name) {
                if (! $book->rows('expense_categories')->where(compact('kind', 'name'))->exists()) {
                    $book->insert('expense_categories', compact('kind', 'name'));
                }
            }
        }
    }
}
