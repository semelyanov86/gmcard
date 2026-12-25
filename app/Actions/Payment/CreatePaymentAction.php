<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * The only way to change users.balance in daily work: the payment and the balance are saved together.
 * An older difference between them stays as it is, see App\Actions\User\RecalculateUserBalanceAction.
 *
 * @method static Payment run(PaymentData $dto)
 */
final readonly class CreatePaymentAction
{
    use AsAction;

    /**
     * Returns the stored payment when the operation key was already used for the same operation.
     *
     * @throws PaymentException
     * @throws Throwable
     */
    public function handle(PaymentData $dto): Payment
    {
        if (! $dto->amount->getMoney()->isPositive()) {
            throw PaymentException::amountIsNotPositive();
        }

        return DB::transaction(function () use ($dto): Payment {
            // Everything else is read after the lock, so a parallel operation cannot change it.
            $user = User::query()->lockForUpdate()->findOrFail($dto->userId);

            $repeated = $this->findRepeated($dto);

            if ($repeated !== null) {
                return $repeated;
            }

            $balance = $this->calculateBalance($user, $dto);
            $payment = $this->createPayment($dto);

            $user->forceFill(['balance' => $balance])->save();

            return $payment;
        });
    }

    private function findRepeated(PaymentData $dto): ?Payment
    {
        if ($dto->operationKey === null) {
            return null;
        }

        $payment = Payment::query()->where('operation_key', $dto->operationKey)->first();

        if ($payment !== null && ! $payment->isSameOperation($dto)) {
            throw PaymentException::operationKeyIsTaken();
        }

        return $payment;
    }

    private function calculateBalance(User $user, PaymentData $dto): MoneyValueObject
    {
        $balance = $user->balance ?? MoneyValueObject::fromCents(0);
        $amount = $dto->amount->getMoney();

        if ($dto->type === PaymentType::INCOMING) {
            return new MoneyValueObject($balance->getMoney()->add($amount));
        }

        // The reserve of a placement is spent only by this placement, which releases it first.
        if ($amount->greaterThan($user->availableBalance()->getMoney())) {
            throw new InsufficientFundsException(required: $dto->amount, available: $user->availableBalance());
        }

        return new MoneyValueObject($balance->getMoney()->subtract($amount));
    }

    private function createPayment(PaymentData $dto): Payment
    {
        // Empty fields are left out: the code is replaced a few minutes before the migration adds the new columns.
        $attributes = array_filter($dto->toArray(), static fn (mixed $value): bool => $value !== null);

        $payment = Payment::create(['payment_date' => now(), ...$attributes]);

        if ($dto->transactionId === null) {
            $payment->update(['transaction_id' => $payment->id]);
        }

        return $payment;
    }
}
