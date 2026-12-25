<?php

declare(strict_types=1);

namespace App\Actions\BonusBalance;

use App\Exceptions\BonusBalanceException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Replaces the number of bonuses with the one an administrator entered. Everything else adds or spends
 * bonuses, because a replacement would lose the operations made in between.
 *
 * @method static void run(int $userId, int $bonuses, int $expected)
 */
final readonly class SetBonusBalanceAction
{
    use AsAction;

    /**
     * @param  int  $expected  The bonuses that the administrator saw. Another number is not replaced
     *
     * @throws BonusBalanceException
     * @throws Throwable
     */
    public function handle(int $userId, int $bonuses, int $expected): void
    {
        if ($bonuses < 0) {
            throw BonusBalanceException::balanceIsNegative();
        }

        DB::transaction(static function () use ($userId, $bonuses, $expected): void {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $current = $user->bonus_balance ?? 0;

            if ($current !== $expected) {
                throw BonusBalanceException::changedMeanwhile($current);
            }

            if ($bonuses < $user->reservedBonuses()) {
                throw BonusBalanceException::isReserved($user->reservedBonuses(), $current);
            }

            $user->forceFill(['bonus_balance' => $bonuses])->save();
        });
    }
}
