<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TariffPeriod;
use App\Enums\TariffRequestStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TariffPromoCodeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * A discount for a tariff plan. App\Services\Tariff\TariffPricing decides whether it is accepted.
 *
 * @property int $id
 * @property string $code Upper case
 * @property int $discount_percent Of the price of the whole period
 * @property bool $is_active
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int|null $max_uses By all users together, null without a limit
 * @property bool $once_per_user
 * @property TariffPeriod|null $period Null for any period
 */
class TariffPromoCode extends Model
{
    /** @use HasFactory<TariffPromoCodeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_percent',
        'is_active',
        'starts_at',
        'ends_at',
        'max_uses',
        'once_per_user',
        'period',
    ];

    /**
     * The only plans that the code works for.
     *
     * @return BelongsToMany<TariffPlan, $this>
     */
    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(TariffPlan::class);
    }

    /**
     * @return HasMany<TariffRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(TariffRequest::class);
    }

    /**
     * Requests that spend the limits of the code.
     *
     * @return HasMany<TariffRequest, $this>
     */
    public function uses(): HasMany
    {
        return $this->requests()->whereIn('status', TariffRequestStatus::usingPromoCode());
    }

    public function isValidNow(): bool
    {
        return $this->is_active
            && ! $this->starts_at?->isFuture()
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    public function worksFor(TariffPlan $plan, TariffPeriod $period): bool
    {
        return ($this->period === null || $this->period === $period)
            && $this->plans()->whereKey($plan->id)->exists();
    }

    /**
     * The request that waits for a decision is replaced by the next one, so it does not count for its user.
     */
    public function isUsedBy(User $user): bool
    {
        return $this->uses()
            ->where('user_id', $user->id)
            ->where('status', TariffRequestStatus::CONNECTED)
            ->exists();
    }

    public function hasUsesLeftFor(User $user): bool
    {
        return $this->max_uses === null || $this->max_uses > $this->uses()
            ->whereNot(static fn (Builder $query): Builder => $query
                ->where('user_id', $user->id)
                ->where('status', TariffRequestStatus::PENDING))
            ->count();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'max_uses' => 'integer',
            'once_per_user' => 'boolean',
            'period' => TariffPeriod::class,
        ];
    }
}
