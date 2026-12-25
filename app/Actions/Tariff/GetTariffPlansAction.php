<?php

declare(strict_types=1);

namespace App\Actions\Tariff;

use App\Data\TariffPlanData;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static list<TariffPlanData> run(?User $user)
 */
final readonly class GetTariffPlansAction
{
    use AsAction;

    /**
     * Plans go in the order they were created: the plans page takes them by position. A guest and a user without
     * a plan see the free one as their current.
     *
     * @return list<TariffPlanData>
     */
    public function handle(?User $user): array
    {
        $currentSlug = $user?->effectiveTariffPlan()->slug ?? TariffPlan::FREE_SLUG;
        $plans = TariffPlan::query()
            ->with(['features' => static fn (BelongsToMany $features) => $features->orderBy('plan_features.id')])
            ->orderBy('id')
            ->get();

        return array_values($plans
            ->map(static fn (TariffPlan $plan): TariffPlanData => TariffPlanData::fromModel($plan, isCurrent: $plan->slug === $currentSlug))
            ->all());
    }
}
