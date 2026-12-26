<?php

declare(strict_types=1);

namespace App\Actions\Tariff;

use App\Data\TariffComparisonRowData;
use App\Enums\PlanFeatureCategory;
use App\Models\PlanFeature;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static list<TariffComparisonRowData> run()
 */
final readonly class GetTariffComparisonRowsAction
{
    use AsAction;

    /**
     * Titles of the comparison table. They belong to the whole table and not to one of the plans. The features go
     * first, then the rows that show a column of the plan.
     *
     * @return list<TariffComparisonRowData>
     */
    public function handle(): array
    {
        $features = PlanFeature::query()
            ->where('category', PlanFeatureCategory::DETAILED)
            ->orderBy('id')
            ->get()
            ->sortBy(static fn (PlanFeature $feature): int => (int) array_search($feature->system_name, ['', ...PlanFeature::PLAN_COLUMN_ROWS], true));

        return array_values($features->map(static fn (PlanFeature $feature): TariffComparisonRowData => new TariffComparisonRowData(
            system_name: $feature->system_name,
            title: $feature->display_name,
            description: $feature->description,
        ))->all());
    }
}
