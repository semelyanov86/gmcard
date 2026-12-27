<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoCardData;
use App\Models\Promo;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The home page shows a selection and not the whole catalog, so it has a limit instead of pages. What a visitor looks
 * for is found by SearchApprovedPromosAction among all promos.
 *
 * @method static list<PromoCardData> run()
 */
final readonly class GetApprovedPromosForHomeAction
{
    use AsAction;

    public const int LIMIT = 24;

    /**
     * @return list<PromoCardData>
     */
    public function handle(): array
    {
        $promos = Promo::query()
            ->select(PromoCardData::COLUMNS)
            ->active()
            ->where('show_on_home', true)
            ->inCatalogOrder()
            ->take(self::LIMIT)
            ->get();

        return PromoCardData::fromPromos($promos);
    }
}
