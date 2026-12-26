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
     * Plans go in the order they were created. The current one is the plan whose terms apply to the user, so
     * without an own plan it is the free one. A guest has none.
     *
     * @return list<TariffPlanData>
     */
    public function handle(?User $user): array
    {
        $currentId = $user?->effectiveTariffPlan()?->id;
        $plans = TariffPlan::query()
            ->with(['features' => static fn (BelongsToMany $features) => $features->orderBy('plan_features.id')])
            ->orderBy('id')
            ->get();

        return array_values($plans
            ->map(static fn (TariffPlan $plan): TariffPlanData => TariffPlanData::fromModel($plan, isCurrent: $plan->id === $currentId))
            ->all());
    }
}
