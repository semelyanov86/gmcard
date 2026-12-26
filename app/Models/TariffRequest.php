<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\TariffQuoteData;
use App\Enums\TariffPeriod;
use App\Enums\TariffRequestStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TariffRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Override;

/**
 * A request of a user to change the tariff plan. Changed only by App\Services\Tariff\TariffRequestLifecycle. The
 * price stays as it was at the submission, whatever happens to the plan and to the promo code.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $tariff_plan_id Empty when the plan is deleted
 * @property string $plan_name
 * @property TariffPeriod|null $period Empty when the plan is free or has no price
 * @property int|null $full_total Kopecks for the whole period without the promo code
 * @property int|null $total Kopecks for the whole period, null when the plan has no price
 * @property int|null $tariff_promo_code_id
 * @property string|null $promo_code
 * @property int|null $discount_percent Given by the promo code
 * @property TariffRequestStatus $status
 * @property int|null $processed_by
 * @property CarbonImmutable|null $processed_at
 * @property string|null $rejection_reason
 * @property CarbonImmutable $created_at
 */
class TariffRequest extends Model
{
    /** @use HasFactory<TariffRequestFactory> */
    use HasFactory;

    private static bool $isTableReady = false;

    protected $fillable = [
        'user_id',
        'tariff_plan_id',
        'plan_name',
        'period',
        'full_total',
        'total',
        'tariff_promo_code_id',
        'promo_code',
        'discount_percent',
        'status',
        'processed_by',
        'processed_at',
        'rejection_reason',
    ];

    /**
     * A deploy replaces the code before it migrates the database, and the site must not fail for these minutes. The
     * table of the promo codes is created before this one. The check can be removed in the next release.
     */
    public static function isTableReady(): bool
    {
        return self::$isTableReady = self::$isTableReady || Schema::hasTable('tariff_requests');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<TariffPlan, $this>
     */
    public function tariffPlan(): BelongsTo
    {
        return $this->belongsTo(TariffPlan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isPending(): bool
    {
        return $this->status === TariffRequestStatus::PENDING;
    }

    /**
     * Whether the user asks for the same plan at the same price once more.
     */
    public function hasSameTerms(TariffPlan $plan, TariffQuoteData $quote): bool
    {
        return $this->tariff_plan_id === $plan->id
            && $this->period === $quote->period
            && $this->total === $quote->total
            && $this->tariff_promo_code_id === $quote->promoCode?->id;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'period' => TariffPeriod::class,
            'full_total' => 'integer',
            'total' => 'integer',
            'discount_percent' => 'integer',
            'status' => TariffRequestStatus::class,
            'processed_at' => 'immutable_datetime',
        ];
    }
}
