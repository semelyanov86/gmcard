<?php

declare(strict_types=1);

namespace App\Actions\VirtualBalance;

use App\Enums\PaymentType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Sets users.virtual_balance to the sum of the operations with points. Points are neither money (users.balance)
 * nor bonuses (users.bonus_balance).
 *
 * @method static void run(int $userId)
 */
final readonly class RecalculateVirtualBalanceAction
{
    use AsAction;

    /**
     * @throws Throwable
     * @throws ValidationException
     */
    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            // The lock comes before the sum, otherwise an operation added in between would be lost.
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $balance = $this->sumOperations($user);

            if ($balance < 0) {
                throw ValidationException::withMessages([
                    'balance' => "Balance cannot be negative. Current calculation: {$balance}. Please check virtual_balances records.",
                ]);
            }

            $user->forceFill(['virtual_balance' => $balance])->save();
        });
    }

    /**
     * The operations are read with a lock too. In a MySQL transaction that has already read something an ordinary
     * query does not see operations committed later, even after the user is locked, and a locking one does.
     * The lock is in a subquery, because PostgreSQL does not allow it together with SUM.
     */
    private function sumOperations(User $user): int
    {
        $sum = DB::query()
            ->fromSub($user->virtualBalances()->toBase()->select(['type', 'amount'])->lockForUpdate(), 'operations')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount WHEN type = ? THEN -amount END), 0) AS balance',
                [PaymentType::INCOMING->value, PaymentType::OUTGOING->value],
            )
            ->value('balance');

        return is_numeric($sum) ? (int) $sum : 0;
    }
}
