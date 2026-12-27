<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoCardData;
use App\Http\Requests\Promo\PromoFilterRequest;
use App\Models\Promo;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The home page shows a selection and not the whole catalog, so it has a limit instead of pages.
 *
 * @phpstan-import-type PromoFilters from PromoFilterRequest
 *
 * @method static list<PromoCardData> run(PromoFilters $filters = [])
 */
final readonly class GetApprovedPromosForHomeAction
{
    use AsAction;

    public const int LIMIT = 24;

    /**
     * @param  PromoFilters  $filters
     * @return list<PromoCardData>
     */
    public function handle(array $filters = []): array
    {
        $promos = Promo::query()
            ->select(PromoCardData::COLUMNS)
            ->active()
            ->where('show_on_home', true)
            ->matching($filters)
            ->inCatalogOrder()
            ->take(self::LIMIT)
            ->get();

        return PromoCardData::fromPromos($promos);
    }
}
