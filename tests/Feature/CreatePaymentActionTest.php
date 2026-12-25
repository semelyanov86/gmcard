<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\AssertsMoney;
use Tests\TestCase;

class CreatePaymentActionTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function independentOperations(): array
    {
        return [
            'without keys' => [null, null],
            'with different keys' => ['bank-1', 'bank-2'],
        ];
    }

    /**
     * @return array<string, array{string, PaymentType, bool}>
     */
    public static function otherOperations(): array
    {
        return [
            'another amount' => ['100.01', PaymentType::INCOMING, false],
            'another direction' => ['100', PaymentType::OUTGOING, false],
            'another user' => ['100', PaymentType::INCOMING, true],
        ];
    }

    public function test_creates_incoming_payment_and_updates_balance(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString('100.50', 'RUB'),
            type: PaymentType::INCOMING,
            description: 'Test incoming payment',
        );

        $payment = CreatePaymentAction::run($dto);
        $user->refresh();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'user_id' => $user->id,
            'amount' => 10050,
            'type' => 'Поступление',
            'description' => 'Test incoming payment',
        ]);

        $this->assertSame(10050, $user->getRawOriginal('balance'));
    }

    public function test_creates_outgoing_payment_and_updates_balance(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString('50', 'RUB'),
            type: PaymentType::OUTGOING,
            description: 'Test outgoing payment',
        );

        $payment = CreatePaymentAction::run($dto);
        $user->refresh();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'user_id' => $user->id,
            'amount' => 5000,
            'type' => 'Списание',
        ]);

        $this->assertSame(5000, $user->getRawOriginal('balance'));
    }

    public function test_prevents_negative_balance_on_outgoing_payment(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(5000)->create();
        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString('100', 'RUB'),
            type: PaymentType::OUTGOING,
            description: 'Attempt to overdraw',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Недостаточно средств: нельзя списать больше, чем доступно на счёте.');

        CreatePaymentAction::run($dto);
    }

    public function test_keeps_the_old_difference_between_the_balance_and_the_payments(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(9000)->create(['balance' => 10000]);

        CreatePaymentAction::run($this->payment($user, '100', PaymentType::OUTGOING));

        $this->assertMoney($user, balance: 0, ledger: -1000);
    }

    public function test_allows_exact_balance_deduction(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString('100', 'RUB'),
            type: PaymentType::OUTGOING,
            description: 'Exact balance',
        );

        CreatePaymentAction::run($dto);
        $user->refresh();

        $this->assertSame(0, $user->getRawOriginal('balance'));
    }

    public function test_sets_transaction_id_to_payment_id_if_null(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString('100', 'RUB'),
            type: PaymentType::INCOMING,
            description: 'Test',
            transactionId: null,
        );

        $payment = CreatePaymentAction::run($dto);

        $this->assertSame($payment->id, $payment->transaction_id);
    }

    public function test_keeps_custom_transaction_id_if_provided(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString('100', 'RUB'),
            type: PaymentType::INCOMING,
            description: 'Test',
            transactionId: 99999,
        );

        $payment = CreatePaymentAction::run($dto);

        $this->assertSame(99999, $payment->transaction_id);
    }

    public function test_sets_payment_date_automatically_if_not_provided(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString('100', 'RUB'),
            type: PaymentType::INCOMING,
            description: 'Test',
        );

        $payment = CreatePaymentAction::run($dto);

        /** @phpstan-ignore method.alreadyNarrowedType */
        $this->assertNotNull($payment->payment_date);
        /** @phpstan-ignore property.nonObject */
        $this->assertEqualsWithDelta(now()->timestamp, $payment->payment_date->timestamp, 2);
    }

    public function test_money_spent_by_one_payment_is_not_available_to_the_next(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(5000)->create();
        CreatePaymentAction::run($this->payment($user, '30', PaymentType::OUTGOING));

        $this->expectException(InsufficientFundsException::class);

        CreatePaymentAction::run($this->payment($user, '30', PaymentType::OUTGOING));
    }

    public function test_creates_payment_only_for_specific_user(): void
    {
        /** @var User $user1 */
        $user1 = User::factory()->create(['balance' => 10000]);
        Payment::factory()->create([
            'user_id' => $user1->id,
            'amount' => 10000,
            'type' => PaymentType::INCOMING,
        ]);
        /** @var User $user2 */
        $user2 = User::factory()->create(['balance' => 20000]);
        Payment::factory()->create([
            'user_id' => $user2->id,
            'amount' => 20000,
            'type' => PaymentType::INCOMING,
        ]);
        /** @var User $user3 */
        $user3 = User::factory()->create(['balance' => 30000]);
        Payment::factory()->create([
            'user_id' => $user3->id,
            'amount' => 30000,
            'type' => PaymentType::INCOMING,
        ]);
        $dto = new PaymentData(
            userId: $user1->id,
            amount: MoneyValueObject::fromString('50', 'RUB'),
            type: PaymentType::OUTGOING,
            description: 'Payment for user1',
        );

        CreatePaymentAction::run($dto);
        $user1->refresh();
        $user2->refresh();
        $user3->refresh();

        $this->assertSame(5000, $user1->getRawOriginal('balance'));
        $this->assertSame(20000, $user2->getRawOriginal('balance'));
        $this->assertSame(30000, $user3->getRawOriginal('balance'));
    }

    public function test_repeated_operation_key_returns_the_first_payment(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        $first = CreatePaymentAction::run($this->payment($user, '100', key: 'bank-1'));
        $second = CreatePaymentAction::run($this->payment($user, '100', key: 'bank-1'));

        $this->assertSame($first->id, $second->id);
        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    #[DataProvider('independentOperations')]
    public function test_equal_payments_are_independent_operations(?string $firstKey, ?string $secondKey): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        CreatePaymentAction::run($this->payment($user, '100', key: $firstKey));
        CreatePaymentAction::run($this->payment($user, '100', key: $secondKey));

        $this->assertSame(2, $user->payments()->count());
        $this->assertMoney($user, balance: 20000, ledger: 20000);
    }

    #[DataProvider('otherOperations')]
    public function test_operation_key_is_refused_for_another_operation(string $amount, PaymentType $type, bool $otherUser): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        /** @var User $target */
        $target = $otherUser ? User::factory()->create(['balance' => 0]) : $user;
        CreatePaymentAction::run($this->payment($user, '100', key: 'bank-1'));

        try {
            CreatePaymentAction::run($this->payment($target, $amount, $type, 'bank-1'));
            $this->fail('The key was accepted for another operation.');
        } catch (PaymentException $e) {
            $this->assertSame('Операция с этим ключом уже проведена с другими данными.', $e->getMessage());
        }

        $this->assertSame(1, Payment::query()->count());
        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_refuses_a_zero_amount(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        $this->expectExceptionObject(PaymentException::amountIsNotPositive());

        CreatePaymentAction::run($this->payment($user, '0'));
    }

    public function test_reports_the_required_and_the_available_money(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(5000)->create();

        try {
            CreatePaymentAction::run($this->payment($user, '50.01', PaymentType::OUTGOING));
            $this->fail('More money was spent than the user had.');
        } catch (InsufficientFundsException $e) {
            $this->assertSame([5001, 5000], [$e->required->toCents(), $e->available->toCents()]);
        }

        $this->assertMoney($user, balance: 5000, ledger: 5000);
    }

    public function test_exception_after_the_payment_rolls_back_the_payment_and_the_balance(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(5000)->create();
        User::updating(static fn () => throw new LogicException('The balance cannot be saved.'));

        try {
            CreatePaymentAction::run($this->payment($user, '10', PaymentType::OUTGOING));
            $this->fail('The balance was saved.');
        } catch (LogicException $e) {
            $this->assertSame('The balance cannot be saved.', $e->getMessage());
        }

        $this->assertMoney($user, balance: 5000, ledger: 5000);
    }

    private function payment(User $user, string $amount, PaymentType $type = PaymentType::INCOMING, ?string $key = null): PaymentData
    {
        return new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString($amount),
            type: $type,
            description: 'Синтетический платёж',
            operationKey: $key,
        );
    }
}
