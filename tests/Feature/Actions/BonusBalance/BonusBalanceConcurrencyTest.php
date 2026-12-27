<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\BonusBalance;

use App\Actions\BonusBalance\CreditBonusBalanceAction;
use App\Actions\BonusBalance\DebitBonusBalanceAction;
use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\RunsCompetingProcesses;
use Tests\TestCase;

class BonusBalanceConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use RunsCompetingProcesses;

    public function test_simultaneous_credits_are_all_counted(): void
    {
        $userId = $this->createUserWithBonuses(100);

        $this->competeForTheUser(
            $userId,
            static fn (): int => CreditBonusBalanceAction::run($userId, 20),
            static fn (): int => CreditBonusBalanceAction::run($userId, 30),
        );

        $this->assertBonuses($userId, 150);
    }

    public function test_simultaneous_credit_and_debit_are_both_counted(): void
    {
        $userId = $this->createUserWithBonuses(100);

        $this->competeForTheUser(
            $userId,
            static fn (): int => CreditBonusBalanceAction::run($userId, 25),
            static fn (): int => DebitBonusBalanceAction::run($userId, 60),
        );

        $this->assertBonuses($userId, 65);
    }

    public function test_simultaneous_debits_do_not_spend_the_same_bonuses(): void
    {
        $userId = $this->createUserWithBonuses(100);
        $purchase = static fn (): Payment => DB::transaction(static function () use ($userId): Payment {
            DebitBonusBalanceAction::run($userId, 60);

            return CreatePaymentAction::run(new PaymentData($userId, MoneyValueObject::fromCents(6000), PaymentType::INCOMING, 'Обмен бонусов'));
        });

        $this->competeForTheUser($userId, $purchase, $purchase);

        $this->assertBonuses($userId, 40);
        $this->assertSame(1, Payment::query()->where('user_id', $userId)->count());
    }

    private function createUserWithBonuses(int $bonuses): int
    {
        return User::factory()->createOne(['bonus_balance' => $bonuses])->id;
    }

    /**
     * @param  Closure(): mixed  ...$operations
     */
    private function competeForTheUser(int $userId, Closure ...$operations): void
    {
        $this->compete(
            static fn (): User => User::query()->lockForUpdate()->findOrFail($userId),
            fn (): array => array_map($this->startClosure(...), array_values($operations)),
        );
    }

    private function assertBonuses(int $userId, int $bonuses): void
    {
        $this->assertSame($bonuses, User::query()->findOrFail($userId)->bonus_balance);
    }
}
