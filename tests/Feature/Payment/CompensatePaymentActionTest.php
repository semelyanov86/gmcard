<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Payment\CompensatePaymentAction;
use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AssertsMoney;
use Tests\TestCase;

class CompensatePaymentActionTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;

    /**
     * @return array<string, array{PaymentType, PaymentType, int}>
     */
    public static function directions(): array
    {
        return [
            'a deposit' => [PaymentType::INCOMING, PaymentType::OUTGOING, 13000],
            'a charge' => [PaymentType::OUTGOING, PaymentType::INCOMING, 7000],
        ];
    }

    #[DataProvider('directions')]
    public function test_opposite_payment_restores_the_balance(PaymentType $type, PaymentType $opposite, int $balanceBefore): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        /** @var User $author */
        $author = User::factory()->create();
        $payment = CreatePaymentAction::run(new PaymentData($user->id, MoneyValueObject::fromCents(3000), $type, 'Ошибка', transactionId: 777));
        $this->assertMoney($user, balance: $balanceBefore, ledger: $balanceBefore);
        $original = $payment->refresh()->getAttributes();

        $compensation = CompensatePaymentAction::run($payment, 'Двойное пополнение', $author->id);

        $this->assertDatabaseHas('payments', [
            'id' => $compensation->id,
            'user_id' => $user->id,
            'amount' => 3000,
            'type' => $opposite->value,
            'description' => "Компенсация платежа №{$payment->id}: Двойное пополнение",
            'transaction_id' => $compensation->id,
            'compensates_payment_id' => $payment->id,
            'author_id' => $author->id,
        ]);
        $this->assertSame($original, $payment->refresh()->getAttributes());
        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_payment_is_compensated_only_once(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $payment = $this->onlyPayment($user);
        CreatePaymentAction::run(new PaymentData($user->id, MoneyValueObject::fromCents(10000), PaymentType::INCOMING, 'Другой платёж'));
        CompensatePaymentAction::run($payment, 'Ошибка', $user->id);

        try {
            CompensatePaymentAction::run($payment, 'Ещё раз', $user->id);
            $this->fail('The payment was compensated twice.');
        } catch (PaymentException $e) {
            $this->assertSame("Платёж №{$payment->id} уже компенсирован.", $e->getMessage());
        }

        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_database_refuses_a_second_compensation(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $payment = $this->onlyPayment($user);
        Payment::factory()->for($user)->create(['compensates_payment_id' => $payment->id]);

        $this->expectException(UniqueConstraintViolationException::class);

        Payment::factory()->for($user)->create(['compensates_payment_id' => $payment->id]);
    }

    public function test_compensation_is_not_compensated(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $compensation = CompensatePaymentAction::run($this->onlyPayment($user), 'Ошибка', $user->id);

        try {
            CompensatePaymentAction::run($compensation, 'Вернуть', $user->id);
            $this->fail('A compensation was compensated.');
        } catch (PaymentException $e) {
            $this->assertSame('Компенсацию нельзя компенсировать. Проведите новый платёж.', $e->getMessage());
        }

        $this->assertMoney($user, balance: 0, ledger: 0);
    }

    public function test_spent_deposit_is_not_compensated(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $deposit = $this->onlyPayment($user);
        CreatePaymentAction::run(new PaymentData($user->id, MoneyValueObject::fromCents(1), PaymentType::OUTGOING, 'Расход'));

        try {
            CompensatePaymentAction::run($deposit, 'Ошибка', $user->id);
            $this->fail('The balance became negative.');
        } catch (InsufficientFundsException) {
            $this->assertNull($deposit->compensation()->first());
        }

        $this->assertMoney($user, balance: 9999, ledger: 9999);
    }

    public function test_longest_reason_fits_into_the_description(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $reason = str_repeat('я', CompensatePaymentAction::REASON_MAX_LENGTH);

        $compensation = CompensatePaymentAction::run($this->onlyPayment($user), $reason, $user->id);

        $this->assertStringEndsWith($reason, (string) $compensation->refresh()->description);
    }

    private function onlyPayment(User $user): Payment
    {
        return $user->payments()->sole();
    }
}
