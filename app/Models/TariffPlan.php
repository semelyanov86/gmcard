<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyValueObjectCast;
use App\Enums\TariffPeriod;
use App\ValueObjects\MoneyValueObject;
use Database\Factories\TariffPlanFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * @property MoneyValueObject $price Subscription for a month
 * @property MoneyValueObject|null $yearly_monthly_price Read it through yearlyMonthlyPrice()
 * @property MoneyValueObject $extra_ad_price One day of a promo above the free limit
 * @property MoneyValueObject|null $banner_price One day of a promo in the banner
 */
class TariffPlan extends Model
{
    /** @use HasFactory<TariffPlanFactory> */
    use HasFactory;

    /** The base plan of the site. Zero in the price of any other plan means that the price is not set. */
    public const string FREE_SLUG = 'free';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'price',
        'yearly_monthly_price',
        'ads_count',
        'banner_price',
        'extra_ad_price',
        'banner_slots_total',
        'own_banner_slots_total',
        'cashback_bonus_percent',
        'auto_schedule_enabled',
        'auto_restart_enabled',
        'auto_bump_enabled',
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return BelongsToMany<PlanFeature, $this>
     */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(PlanFeature::class)
            ->withPivot(['is_included'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<TariffRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(TariffRequest::class);
    }

    public function isFree(): bool
    {
        return $this->slug === self::FREE_SLUG && (int) $this->price->getMoney()->getAmount() === 0;
    }

    /**
     * Price of one month when the plan is paid for a year, null without yearly payment.
     *
     * A deploy replaces the code before it migrates the database, so the column may be
     * missing for some minutes and strict attribute access would fail.
     */
    public function yearlyMonthlyPrice(): ?MoneyValueObject
    {
        return isset($this->getAttributes()['yearly_monthly_price']) ? $this->yearly_monthly_price : null;
    }

    /**
     * Price of one month in kopecks, null when the plan is free or is not sold for this period.
     */
    public function monthlyPriceFor(TariffPeriod $period): ?int
    {
        $price = $period === TariffPeriod::YEAR ? $this->yearlyMonthlyPrice() : $this->price;

        return $this->isFree() || $price === null || $price->toCents() <= 0 ? null : $price->toCents();
    }

    /**
     * @return list<TariffPeriod>
     */
    public function soldPeriods(): array
    {
        return array_values(array_filter(
            TariffPeriod::cases(),
            fn (TariffPeriod $period): bool => $this->monthlyPriceFor($period) !== null,
        ));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'price' => MoneyValueObjectCast::class,
            'yearly_monthly_price' => MoneyValueObjectCast::class,
            'banner_price' => MoneyValueObjectCast::class,
            'extra_ad_price' => MoneyValueObjectCast::class,
            'cashback_bonus_percent' => 'decimal:1',
            'auto_schedule_enabled' => 'bool',
            'auto_restart_enabled' => 'bool',
            'auto_bump_enabled' => 'bool',
        ];
    }
}
