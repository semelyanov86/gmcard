<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\User\RecalculateUserBalanceAction;
use App\Models\Payment;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Compares users.balance with the sum of the payments. The payments are the source of truth.
 *
 * Changes nothing without --apply, which works only for the users that are named explicitly.
 */
final class UserRecalculateBalances extends Command
{
    protected $signature = 'user:recalc-balances
        {--user=* : Проверить только этих пользователей (ID)}
        {--apply : Записать сумму платежей в баланс пользователей, указанных в --user}
        {--chunk=500}';

    protected $description = 'List users whose balance differs from the sum of their payments';

    public function handle(): int
    {
        /** @var list<string> $named */
        $named = (array) $this->option('user');
        /** @var list<int> $userIds */
        $userIds = User::query()->whereKey(array_filter($named, ctype_digit(...)))->pluck('id')->all();
        $unknown = array_diff($named, array_map(strval(...), $userIds));
        $apply = (bool) $this->option('apply');

        if ($unknown !== []) {
            $this->error('Нет таких пользователей: ' . implode(', ', $unknown));

            return self::FAILURE;
        }

        if ($apply && $userIds === []) {
            $this->error('С --apply укажите пользователей: --user=ID.');

            return self::FAILURE;
        }

        $rows = $this->findDiscrepancies($userIds);

        if ($rows === []) {
            $this->info('Расхождений нет.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Баланс', 'Сумма платежей', 'Разница'], array_map($this->formatRow(...), $rows));

        if (! $apply) {
            $this->info('Расхождений: ' . count($rows) . '. Ничего не изменено.');

            return self::SUCCESS;
        }

        foreach ($rows as [$userId]) {
            $balance = MoneyValueObject::fromCents(RecalculateUserBalanceAction::run($userId));
            $this->info("Пользователь {$userId}: баланс {$balance->toDisplayValue()}");
        }

        return self::SUCCESS;
    }

    /**
     * One query reads the balance and the payments of a user, so a payment made meanwhile is not a discrepancy.
     *
     * @param  array<int, int>  $userIds
     * @return list<array{int, int, int}> User id, balance and sum of the payments
     */
    private function findDiscrepancies(array $userIds): array
    {
        $rows = [];

        User::query()
            ->select(['id', 'balance'])
            ->selectSub(Payment::query()->selectLedgerBalance()->whereColumn('payments.user_id', 'users.id'), 'ledger_balance')
            ->when($userIds !== [], static fn ($query) => $query->whereKey($userIds))
            ->toBase()
            ->chunkById(max(1, (int) $this->option('chunk')), static function (Collection $users) use (&$rows): void {
                /** @var stdClass&object{id: int, balance: int|null, ledger_balance: int|numeric-string} $user */
                foreach ($users as $user) {
                    $balance = (int) $user->balance;
                    $ledgerBalance = (int) $user->ledger_balance;

                    if ($balance !== $ledgerBalance) {
                        $rows[] = [$user->id, $balance, $ledgerBalance];
                    }
                }
            });

        return $rows;
    }

    /**
     * @param  array{int, int, int}  $row
     * @return array{int, string, string, string}
     */
    private function formatRow(array $row): array
    {
        [$userId, $balance, $ledgerBalance] = $row;

        return [
            $userId,
            MoneyValueObject::fromCents($balance)->toDisplayValue(),
            MoneyValueObject::fromCents($ledgerBalance)->toDisplayValue(),
            MoneyValueObject::fromCents($ledgerBalance - $balance)->toDisplayValue(),
        ];
    }
}
