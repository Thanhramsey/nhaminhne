<?php

namespace App\Activities;

use Illuminate\Validation\ValidationException;

final class Split
{
    // Amount <= 10^12, non-fixed units <= 10^6. Integer products fit signed BIGINT.
    public static function amounts(int $amount, string $method, array $weights): array
    {
        if ($amount < 1 || $amount > 999999999999 || ! $weights || count($weights) > 100) {
            self::invalid();
        }
        ksort($weights, SORT_NUMERIC);
        if ($method === 'equal') {
            $weights = array_fill_keys(array_keys($weights), 1);
        }
        foreach ($weights as $value) {
            if (! is_int($value) || $value < 1 || $value > ($method === 'fixed' ? 999999999999 : 1000000)) {
                self::invalid();
            }
        }
        $sum = array_sum($weights);
        if ($method === 'fixed') {
            if ($sum !== $amount) {
                self::invalid();
            }

            return $weights;
        }
        if ($method === 'percent' && $sum !== 10000) {
            self::invalid();
        }
        if (! in_array($method, ['equal', 'percent', 'weight'], true)) {
            self::invalid();
        }
        $shares = [];
        $remainders = [];
        foreach ($weights as $id => $units) {
            $shares[$id] = intdiv($amount * $units, $sum);
            $remainders[$id] = ($amount * $units) % $sum;
        }
        // Stable sort keeps the lower user ID first for equal fractions.
        arsort($remainders, SORT_NUMERIC);
        $left = $amount - array_sum($shares);
        foreach (array_keys($remainders) as $id) {
            if (! $left) {
                break;
            }
            $shares[$id]++;
            $left--;
        }
        if (array_sum($shares) !== $amount) {
            self::invalid();
        }

        return $shares;
    }

    private static function invalid(): never
    {
        throw ValidationException::withMessages(['shares' => 'Tổng tỷ lệ phải bằng 100% hoặc tổng phần tiền phải bằng khoản chi.']);
    }

    public static function suggest(array $balances): array
    {
        ksort($balances, SORT_NUMERIC);
        $result = [];
        foreach ($balances as $sender => $value) {
            if ($value >= 0) {
                continue;
            }
            foreach ($balances as $recipient => $credit) {
                if ($credit <= 0) {
                    continue;
                }
                $amount = min(-$balances[$sender], $credit);
                $result[] = ['sender_id' => $sender, 'recipient_id' => $recipient, 'amount' => $amount];
                $balances[$sender] += $amount;
                $balances[$recipient] -= $amount;
                if (! $balances[$sender]) {
                    break;
                }
            }
        }

        return $result;
    }
}
