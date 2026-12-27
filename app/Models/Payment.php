<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyValueObjectCast;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;

/**
 * A row of the money ledger. It is added by App\Actions\Payment\CreatePaymentAction and not changed later,
 * a mistake is corrected by a compensation.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $transaction_id Number of the external transaction, or the id of the payment when there is none
 * @property int|null $compensates_payment_id The payment that this one cancels
 * @property string|null $operation_key Repeating an operation with the same key does not add a payment
 * @property MoneyValueObject $amount Always positive, the direction is in the type
 * @property PaymentType $type
 */
class Payment extends Model
{
    /** @use HasFactory<\Database\Factories\PaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'payment_date',
        'amount',
        'type',
        'description',
        'transaction_id',
        'user_id',
        'operation_key',
        'compensates_payment_id',
        'author_id',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Who made the payment in the admin panel.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function compensation(): HasOne
    {
        return $this->hasOne(self::class, 'compensates_payment_id');
    }

    /**
     * The placement that this payment was charged for.
     *
     * @return HasOne<PromoPlacement, $this>
     */
    public function placement(): HasOne
    {
        return $this->hasOne(PromoPlacement::class);
    }

    public function isSameOperation(PaymentData $dto): bool
    {
        return $this->user_id === $dto->userId
            && $this->type === $dto->type
            && $this->amount->toCents() === $dto->amount->toCents()
            && $this->compensates_payment_id === $dto->compensatesPaymentId;
    }

    /**
     * The balance that follows from the payments, in kopecks.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function selectLedgerBalance(Builder $query): void
    {
        $query->selectRaw(
            'COALESCE(SUM(CASE WHEN payments.type = ? THEN payments.amount WHEN payments.type = ? THEN -payments.amount END), 0) AS ledger_balance',
            [PaymentType::INCOMING->value, PaymentType::OUTGOING->value],
        );
    }

    /**
     * Neither cancelled by a compensation nor a compensation itself. The two of them bring no money together.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function standing(Builder $query): void
    {
        $query->whereNull('compensates_payment_id')->whereDoesntHave('compensation');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'payment_date' => 'immutable_datetime',
            'amount' => MoneyValueObjectCast::class,
            'type' => PaymentType::class,
        ];
    }
}
