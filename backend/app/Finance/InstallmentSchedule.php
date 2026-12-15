<?php

namespace App\Finance;

use Carbon\CarbonImmutable;

final class InstallmentSchedule
{
    public static function make(int $total, int $terms, string $first, ?int $monthly = null): array
    {
        abort_if($terms < 1 || $terms > 120 || $total < $terms || $total > 999999999999, 422, 'Kiểm tra tổng tiền và 1–120 kỳ.');
        $base = $monthly ?? intdiv($total, $terms);
        $last = $total - $base * ($terms - 1);
        abort_if($base < 1 || $last < 1 || ($terms === 1 && $monthly !== null && $monthly !== $total), 422, 'Tiền tháng không khớp tổng hợp đồng.');
        $anchor = CarbonImmutable::parse($first, 'Asia/Ho_Chi_Minh')->startOfDay();
        $rows = [];
        for ($i = 0; $i < $terms; $i++) {
            $due = $anchor->addMonthsNoOverflow($i)->toDateString();
            abort_if($due > '2099-12-31', 422, 'Lịch vượt năm 2099.');
            $rows[] = ['sequence' => $i + 1, 'due_on' => $due, 'amount' => $i === $terms - 1 ? $last : $base];
        }

        return $rows;
    }
}
