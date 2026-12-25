<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Sets users.balance to the sum of the payments. This changes the money a user can spend, so it runs only
 * on purpose (user:recalc-balances --apply) and never as a part of a payment.
 *
 * Call it outside of other transactions: a MySQL transaction that has already read something
 * does not see payments committed later.
 *
 * @method static int run(int $userId)
 */
final readonly class RecalculateUserBalanceAction
{
    use AsAction;

    /**
     * @throws Throwable
     */
    public function handle(int $userId): int
    {
        return DB::transaction(static function () use ($userId): int {
            // The lock comes before the sum, otherwise a payment added in between would be lost.
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $sum = $user->payments()->selectLedgerBalance()->toBase()->value('ledger_balance');
            $ledgerBalance = is_numeric($sum) ? (int) $sum : 0;

            if (($user->balance?->toCents() ?? 0) !== $ledgerBalance) {
                $user->forceFill(['balance' => $ledgerBalance])->save();
            }

            return $ledgerBalance;
        });
    }
}
