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
     * Titles of the comparison table. They belong to the whole table and not to one of the plans.
     *
     * @return list<TariffComparisonRowData>
     */
    public function handle(): array
    {
        $features = PlanFeature::query()
            ->where('category', PlanFeatureCategory::DETAILED)
            ->orderBy('id')
            ->get();

        return array_values($features->map(static fn (PlanFeature $feature): TariffComparisonRowData => new TariffComparisonRowData(
            system_name: $feature->system_name,
            title: $feature->display_name,
            description: $feature->description,
        ))->all());
    }
}
