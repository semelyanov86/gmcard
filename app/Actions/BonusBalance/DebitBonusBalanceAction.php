<?php

declare(strict_types=1);

namespace App\Actions\BonusBalance;

use App\Exceptions\BonusBalanceException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Spends bonuses. Run it in the transaction of what is paid for, so a failure returns the bonuses.
 *
 * @method static int run(int $userId, int $bonuses)
 */
final readonly class DebitBonusBalanceAction
{
    use AsAction;

    /**
     * @return int The bonuses of the user after the operation
     *
     * @throws BonusBalanceException
     * @throws Throwable
     */
    public function handle(int $userId, int $bonuses): int
    {
        if ($bonuses < 1) {
            throw BonusBalanceException::amountIsNotPositive();
        }

        return DB::transaction(static function () use ($userId, $bonuses): int {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            // The reserve of a placement is spent only by this placement, which releases it first.
            $available = $user->availableBonuses();

            if ($bonuses > $available) {
                throw BonusBalanceException::notEnough($bonuses, $available);
            }

            $balance = ($user->bonus_balance ?? 0) - $bonuses;
            $user->forceFill(['bonus_balance' => $balance])->save();

            return $balance;
        });
    }
}
