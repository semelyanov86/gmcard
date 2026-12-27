<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Payment\CompensatePaymentAction;
use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Enums\Promo\PromoPlacementStatus;
use App\Models\Payment;
use App\Models\PromoPlacement;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AssertsMoney;
use Tests\RunsCompetingProcesses;
use Tests\TestCase;

class PaymentConcurrencyTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;
    use RunsCompetingProcesses;

    /**
     * @return array<string, array{list<string>, list<int>, int, int}>
     */
    public static function competingPayments(): array
    {
        return [
            'two charges when the money is enough for one' => [['60', 'outgoing'], [0, 1], 4000, 2],
            'one operation sent twice' => [['60', 'incoming', '--key=bank-1'], [0, 0], 16000, 2],
        ];
    }

    /**
     * @param  list<string>  $arguments
     * @param  list<int>  $exitCodes
     */
    #[DataProvider('competingPayments')]
    public function test_simultaneous_payments_do_not_spend_or_add_money_twice(array $arguments, array $exitCodes, int $balance, int $payments): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        [$amount, $type] = $arguments;
        $command = ['user:add-payment', (string) $user->id, $amount, $type, 'Синтетический платёж', ...array_slice($arguments, 2)];

        $codes = $this->compete(
            static fn (): User => User::query()->lockForUpdate()->findOrFail($user->id),
            fn (): array => [$this->startArtisan($command), $this->startArtisan($command)],
        );

        $this->assertSame($exitCodes, $codes);
        $this->assertSame($payments, $user->payments()->count());
        $this->assertMoney($user, balance: $balance, ledger: $balance);
    }

    public function test_simultaneous_compensations_of_one_payment_return_the_money_once(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create(['bonus_balance' => 0]);
        $charge = CreatePaymentAction::run(new PaymentData($user->id, MoneyValueObject::fromCents(6000), PaymentType::OUTGOING, 'Синтетический платёж'));
        PromoPlacement::factory()->create(['user_id' => $user->id, 'status' => PromoPlacementStatus::SETTLED, 'payment_id' => $charge->id, 'bonus_amount' => 5]);
        $compensation = static fn (): Payment => CompensatePaymentAction::run($charge, 'Ошибка', $user->id);

        $this->compete(
            static fn (): User => User::query()->lockForUpdate()->findOrFail($user->id),
            fn (): array => [$this->startClosure($compensation), $this->startClosure($compensation)],
        );

        $this->assertSame(1, $user->payments()->where('compensates_payment_id', $charge->id)->count());
        $this->assertMoney($user, balance: 10000, ledger: 10000);
        $this->assertSame(5, $user->bonus_balance);
    }

    public function test_recalculation_does_not_lose_a_simultaneous_deposit(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create(['balance' => 0]);

        $codes = $this->compete(
            static fn () => CreatePaymentAction::run(new PaymentData($user->id, MoneyValueObject::fromCents(2500), PaymentType::INCOMING, 'Синтетический платёж')),
            fn (): array => [$this->startArtisan(['user:recalc-balances', '--apply', "--user={$user->id}"])],
        );

        $this->assertSame([0], $codes);
        $this->assertMoney($user, balance: 12500, ledger: 12500);
    }
}
