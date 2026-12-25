<?php

namespace App\Finance;

use Carbon\CarbonImmutable;

final class InstallmentCycle
{
    // User's convention: period M, statement 21/(M+1), payment deadline 15/(M+2).
    // Derive display dates only; never rewrite the stored schedule or payment history.
    public static function dates(string $periodOn): array
    {
        $month = CarbonImmutable::parse($periodOn, 'Asia/Ho_Chi_Minh')->startOfMonth();
        return ['period_month' => $month->format('Y-m'),
            'statement_on' => $month->addMonth()->day(21)->toDateString(),
            'payment_due_on' => $month->addMonths(2)->day(15)->toDateString()];
    }
}
