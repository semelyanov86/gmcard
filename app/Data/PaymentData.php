<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PaymentType;
use App\Models\Payment;
use App\ValueObjects\MoneyValueObject;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
final class PaymentData extends Data
{
    /**
     * @param  string|null  $operationKey  Identifies the operation for repeated calls. Without a key every call is a new payment
     * @param  int|null  $authorId  The administrator who makes the payment by hand
     */
    public function __construct(
        public int $userId,
        public MoneyValueObject $amount,
        public PaymentType $type,
        public string $description,
        public ?int $transactionId = null,
        public ?CarbonImmutable $paymentDate = null,
        public ?string $operationKey = null,
        public ?int $compensatesPaymentId = null,
        public ?int $authorId = null,
    ) {}

    public static function forCompensation(Payment $payment, string $reason, int $authorId): self
    {
        return new self(
            userId: $payment->user_id,
            amount: $payment->amount,
            type: $payment->type->opposite(),
            description: "Компенсация платежа №{$payment->id}: {$reason}",
            compensatesPaymentId: $payment->id,
            authorId: $authorId,
        );
    }

    public static function forPromoPlacement(
        int $userId,
        MoneyValueObject $amount,
        int $durationDays,
        string $title
    ): self {
        return new self(
            userId: $userId,
            amount: $amount,
            type: PaymentType::OUTGOING,
            description: "Оплата размещения акции '{$title}' на {$durationDays} дней",
            transactionId: null,
            paymentDate: null,
        );
    }
}
