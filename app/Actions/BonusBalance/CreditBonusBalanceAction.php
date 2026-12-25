<?php

declare(strict_types=1);

namespace App\Actions\BonusBalance;

use App\Exceptions\BonusBalanceException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Adds bonuses to those the user already has. One bonus is one rouble, users.bonus_balance holds whole bonuses:
 * neither kopecks as users.balance nor points as users.virtual_balance.
 *
 * The rule for a later cancellation: spent bonuses are returned with this action, the same number of bonuses
 * and never as money. Money is never returned as bonuses.
 *
 * @method static int run(int $userId, int $bonuses)
 */
final readonly class CreditBonusBalanceAction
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
            // The same lock as for payments and points, taken before anything else is read.
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $balance = ($user->bonus_balance ?? 0) + $bonuses;

            $user->forceFill(['bonus_balance' => $balance])->save();

            return $balance;
        });
    }
}
