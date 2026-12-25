<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Data\PaymentData;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Cancels a payment with an opposite one, the original stays unchanged.
 *
 * @method static Payment run(Payment $payment, string $reason, int $authorId)
 */
final readonly class CompensatePaymentAction
{
    use AsAction;

    /** The reason is stored in the description together with the number of the payment. */
    public const int REASON_MAX_LENGTH = 200;

    /**
     * @throws PaymentException
     * @throws Throwable
     */
    public function handle(Payment $payment, string $reason, int $authorId): Payment
    {
        if ($payment->compensates_payment_id !== null) {
            throw PaymentException::compensationCannotBeCompensated();
        }

        return DB::transaction(static function () use ($payment, $reason, $authorId): Payment {
            // The same lock as for any payment, so a parallel compensation is already visible to the check.
            User::query()->lockForUpdate()->findOrFail($payment->user_id);

            if ($payment->compensation()->exists()) {
                throw PaymentException::alreadyCompensated($payment->id);
            }

            return CreatePaymentAction::run(PaymentData::forCompensation($payment, $reason, $authorId));
        });
    }
}
