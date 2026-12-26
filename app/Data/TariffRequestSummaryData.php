<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TariffPeriod;
use App\Enums\TariffRequestStatus;
use App\Models\TariffRequest;
use App\ValueObjects\MoneyValueObject;
use Spatie\LaravelData\Data;

/**
 * A request for a tariff plan as its user sees it.
 */
final class TariffRequestSummaryData extends Data
{
    /**
     * @param  string|null  $total  For the whole period, null when the plan is free or has no price
     */
    public function __construct(
        public int $id,
        public ?int $plan_id,
        public string $plan_name,
        public ?TariffPeriod $period,
        public ?string $total,
        public ?string $promo_code,
        public TariffRequestStatus $status,
        public ?string $rejection_reason,
    ) {}

    public static function fromModel(TariffRequest $request): self
    {
        return new self(
            id: $request->id,
            plan_id: $request->tariff_plan_id,
            plan_name: $request->plan_name,
            period: $request->period,
            total: $request->period === null || $request->total === null ? null : MoneyValueObject::fromCents($request->total)->toDisplayValue(),
            promo_code: $request->promo_code,
            status: $request->status,
            rejection_reason: $request->rejection_reason,
        );
    }

    public function isPending(): bool
    {
        return $this->status === TariffRequestStatus::PENDING;
    }
}
