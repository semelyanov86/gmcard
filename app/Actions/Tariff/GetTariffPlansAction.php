<?php

declare(strict_types=1);

namespace App\Actions\Tariff;

use App\Data\TariffPlanData;
use App\Models\TariffPlan;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static list<TariffPlanData> run()
 */
final readonly class GetTariffPlansAction
{
    use AsAction;

    /**
     * Plans go in the order they were created: the plans page takes them by position.
     *
     * @return list<TariffPlanData>
     */
    public function handle(): array
    {
        $plans = TariffPlan::query()
            ->with(['features' => static fn (BelongsToMany $features) => $features->orderBy('plan_features.id')])
            ->orderBy('id')
            ->get();

        return array_values($plans->map(TariffPlanData::fromModel(...))->all());
    }
}
