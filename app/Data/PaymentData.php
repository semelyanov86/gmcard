<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\PromoPlacement;
use App\ValueObjects\MoneyValueObject;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
final class PaymentData extends Data
{
    /** An administrator can give a promo a longer name than the description has room for. */
    private const int TITLE_MAX_LENGTH = 150;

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

    /**
     * The key keeps one placement from being charged twice.
     */
    public static function forPromoPlacement(PromoPlacement $placement, string $title): self
    {
        return new self(
            userId: $placement->user_id,
            amount: MoneyValueObject::fromCents($placement->money_amount),
            type: PaymentType::OUTGOING,
            description: "Оплата размещения акции '" . Str::limit($title, self::TITLE_MAX_LENGTH) . "' на {$placement->days} дней",
            operationKey: "promo-placement:{$placement->ulid}",
        );
    }
}
