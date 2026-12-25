<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Promo\PromoCostType;
use App\Models\PromoPlacement;
use Spatie\LaravelData\Data;

final class PromoCostData extends Data
{
    /**
     * @param  int  $dailyCost  In kopecks
     * @param  int  $totalCost  In kopecks
     * @param  int|null  $tariffPlanId  The plan whose terms are used
     */
    public function __construct(
        public int $dailyCost,
        public bool $isFree,
        public PromoCostType $type,
        public int $durationDays,
        public int $totalCost,
        public ?int $tariffPlanId = null,
    ) {}

    public static function forDays(PromoCostType $type, int $dailyCost, int $days, ?int $tariffPlanId): self
    {
        return new self(
            dailyCost: $dailyCost,
            isFree: $dailyCost === 0,
            type: $type,
            durationDays: $days,
            totalCost: $dailyCost * $days,
            tariffPlanId: $tariffPlanId,
        );
    }

    public static function fromPlacement(PromoPlacement $placement): self
    {
        return self::forDays($placement->cost_type, $placement->daily_cost, $placement->days, $placement->tariff_plan_id);
    }
}
