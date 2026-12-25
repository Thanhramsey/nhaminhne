<?php

namespace App\Finance;

use Carbon\CarbonImmutable as Day;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Entries
{
    public const AMOUNT = ['required', 'integer', 'min:1', 'max:999999999999', 'regex:/\A[1-9][0-9]{0,11}\z/'];

    public static function today(): string
    {
        return now('Asia/Ho_Chi_Minh')->toDateString();
    }

    private static function next(string $day, int $anchor): string
    {
        $next = Day::parse($day)->startOfMonth()->addMonth();

        return $next->day(min($next->daysInMonth, $anchor))->toDateString();
    }

    public static function sync(Book $book): bool
    {
        // A rule belongs to the book. Stop it when its author loses write access.
        $rules = $book->rows('recurring_transactions')->where('next_on', '<=', self::today())->orderBy('next_on')->limit(51)->get();
        $home = DB::table('finance_books')->where('id', $book->id)->value('household_id');
        $writers = $home ? DB::table('household_members')->where('household_id', $home)->whereIn('role', ['owner', 'member'])->pluck('user_id') : null;
        $remaining = 100;
        foreach ($rules->take(50) as $rule) {
            $day = $rule->next_on;
            if ($writers && ! $writers->contains($rule->created_by)) {
                $day = null;
            }
            while ($day && $day <= self::today() && $remaining > 0) {
                $id = $book->insert('transactions', ['rule_id' => $rule->id, 'occurred_on' => $day] + array_intersect_key((array) $rule, array_flip(['wallet_id', 'category_id', 'created_by', 'kind', 'amount', 'note'])));
                $book->audit('monthly', $id);
                $day = self::next($day, (int) substr($rule->starts_on, 8));
                $remaining--;
            }
            $book->rows('recurring_transactions')->where('id', $rule->id)->update(['next_on' => $day, 'updated_at' => now()]);
            if (! $remaining) {
                break;
            }
        }

        return $book->rows('recurring_transactions')->where('next_on', '<=', self::today())->exists();
    }

    public static function save(Book $book, Request $request, ?int $id, array &$createdPhotos = [], array &$removedPhotos = []): void
    {
        $book->write();
        $creator = auth()->id();
        $old = null;
        if ($id !== null) {
            $old = $book->rows('transactions')->where('id', $id)->where('kind', '!=', 'received')->first();
            abort_unless($old, 404);
            $book->write($old->created_by);
            $creator = $old->created_by;
            $version = $request->validate(['version' => 'required|integer|min:1'])['version'];
            abort_unless((int) $version === $old->version, 409);
            if ($old->transfer_group_id) {
                $book->rows('transactions')->where('transfer_group_id', $old->transfer_group_id)->where('kind', 'received')->delete();
            }
            if ($request->isMethod('delete')) {
                TransactionPhotos::deleting($book, (int) $id, $removedPhotos);
                $book->rows('transactions')->where('id', $id)->delete();
                $book->audit('delete', $id);

                return;
            }
        }
        $data = $request->validate([
            'wallet_id' => 'required|integer|min:1', 'amount' => self::AMOUNT,
            'occurred_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.self::today(),
            'kind' => 'required|in:income,expense,transfer', 'note' => 'nullable|string|max:240',
            'category_id' => 'nullable|required_unless:kind,transfer|integer|min:1',
            'to_wallet_id' => 'nullable|required_if:kind,transfer|integer|min:1',
            'monthly' => 'sometimes|boolean', 'request_id' => $id ? 'sometimes|uuid' : 'required|uuid',
        ]);
        $transfer = $data['kind'] === 'transfer';
        $wallet = (int) $data['wallet_id'];
        abort_unless($book->rows('wallets')->whereNull('deleted_at')->where('id', $wallet)->exists(), 404);
        if ($transfer) {
            $target = (int) $data['to_wallet_id'];
            if ($wallet === $target || ! empty($data['monthly'])) {
                throw ValidationException::withMessages(['to_wallet_id' => 'Chọn hai ví khác nhau, chuyển một lần.']);
            }
            abort_unless($book->rows('wallets')->whereNull('deleted_at')->where('id', $target)->exists(), 404);
        } else {
            abort_unless($book->rows('expense_categories')->whereNull('deleted_at')->where('kind', $data['kind'])->where('id', $data['category_id'])->exists(), 404);
        }
        $fields = ['wallet_id' => $wallet, 'category_id' => $transfer ? null : $data['category_id'], 'amount' => (int) $data['amount'], 'kind' => $data['kind'], 'created_by' => $creator, 'note' => $data['note'] ?? null];
        $day = $data['occurred_on'];
        if (! $id) {
            abort_if($book->rows('transactions')->where('request_id', $data['request_id'])->exists(), 409);
            if (! empty($data['monthly'])) {
                $rule = $book->insert('recurring_transactions', $fields + ['starts_on' => $day, 'next_on' => self::next($day, (int) substr($day, 8))]);
                $fields['rule_id'] = $rule;
            }
        }
        $fields['occurred_on'] = $day;
        $fields['transfer_group_id'] = $transfer ? (string) Str::uuid() : null;
        if ($old) {
            $book->rows('transactions')->where('id', $id)->update($fields + ['version' => $old->version + 1, 'updated_at' => now()]);
        } else {
            $id = $book->insert('transactions', $fields + ['request_id' => $data['request_id']]);
        }
        if ($transfer) {
            $book->insert('transactions', ['kind' => 'received', 'wallet_id' => $target] + $fields);
        }
        if ($request->exists('photos') || $request->hasFile('photos') || $request->exists('remove_photo_ids') || $request->exists('video_uploads')) {
            TransactionPhotos::apply($book, $request, (int) $id, $createdPhotos, $removedPhotos);
        }
        $book->audit($old ? 'edit' : 'create', $id);
    }
}
