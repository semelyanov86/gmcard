<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoCardData;
use App\Data\PromoPageData;
use App\Http\Requests\Promo\PromoFilterRequest;
use App\Models\Promo;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Looks through all published promos, whether or not their place on the home page is paid.
 *
 * @phpstan-import-type PromoFilters from PromoFilterRequest
 *
 * @method static PromoPageData run(PromoFilters $filters, ?string $cursor = null)
 */
final readonly class SearchApprovedPromosAction
{
    use AsAction;

    /**
     * @param  PromoFilters  $filters
     */
    public function handle(array $filters, ?string $cursor = null): PromoPageData
    {
        $promos = Promo::query()
            ->select(PromoCardData::COLUMNS)
            ->active()
            ->matching($filters)
            ->inCatalogOrder();

        return PaginatePromosAction::run($promos, $cursor, PromoCardData::fromPromos(...));
    }
}
