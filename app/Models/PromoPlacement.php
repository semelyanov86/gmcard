<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\PlacementOrderData;
use App\Enums\Promo\PromoCostType;
use App\Enums\Promo\PromoPlacementStatus;
use Database\Factories\PromoPlacementFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * Terms and payment of one placement of a promo. Changed only by App\Services\Promo\PlacementBilling and by the
 * compensation of its payment. The price stays as it was at the submission, whatever happens to the tariff plan.
 *
 * @property int $id
 * @property string $ulid Names the payment of this placement
 * @property int|null $promo_id
 * @property int $user_id Whose money and bonuses are used
 * @property int|null $tariff_plan_id The plan whose terms were used
 * @property int $moderation_revision Version of the promo that the placement was last submitted with
 * @property PromoPlacementStatus $status
 * @property PromoCostType $cost_type
 * @property int $days
 * @property bool $in_banner
 * @property bool $uses_bonuses The owner chose to spend bonuses, even if there were none
 * @property int $daily_cost In kopecks
 * @property int $money_amount In kopecks
 * @property int $bonus_amount Whole bonuses
 * @property int|null $payment_id Empty when no money was charged
 */
class PromoPlacement extends Model
{
    /** @use HasFactory<PromoPlacementFactory> */
    use HasFactory;

    use HasUlids;

    protected $fillable = [
        'promo_id',
        'user_id',
        'tariff_plan_id',
        'moderation_revision',
        'status',
        'cost_type',
        'days',
        'in_banner',
        'uses_bonuses',
        'daily_cost',
        'money_amount',
        'bonus_amount',
        'payment_id',
    ];

    /**
     * @return list<string>
     */
    #[Override]
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    /**
     * @return BelongsTo<Promo, $this>
     */
    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isReserved(): bool
    {
        return $this->status === PromoPlacementStatus::RESERVED;
    }

    /**
     * Whether everything that the price depends on is the same.
     */
    public function hasSameTerms(PlacementOrderData $order): bool
    {
        return $this->days === $order->days
            && $this->in_banner === $order->inBanner
            && $this->uses_bonuses === $order->useBonuses;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'moderation_revision' => 'integer',
            'status' => PromoPlacementStatus::class,
            'cost_type' => PromoCostType::class,
            'days' => 'integer',
            'in_banner' => 'boolean',
            'uses_bonuses' => 'boolean',
            'daily_cost' => 'integer',
            'money_amount' => 'integer',
            'bonus_amount' => 'integer',
        ];
    }
}
