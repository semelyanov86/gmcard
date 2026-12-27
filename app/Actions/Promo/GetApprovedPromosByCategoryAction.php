<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoCardData;
use App\Data\PromoPageData;
use App\Http\Requests\Promo\PromoFilterRequest;
use App\Models\Category;
use App\Models\Promo;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @phpstan-import-type PromoFilters from PromoFilterRequest
 *
 * @method static PromoPageData run(Category $category, PromoFilters $filters = [], ?string $cursor = null)
 */
final readonly class GetApprovedPromosByCategoryAction
{
    use AsAction;

    /**
     * @param  PromoFilters  $filters
     */
    public function handle(Category $category, array $filters = [], ?string $cursor = null): PromoPageData
    {
        $categoryIds = Category::query()->whereDescendantOrSelf($category)->pluck('id');

        $promos = Promo::query()
            ->select(PromoCardData::COLUMNS)
            ->active()
            ->whereHas('categories', static fn ($query) => $query->whereIn('category_id', $categoryIds))
            ->matching($filters)
            ->inCatalogOrder();

        return PaginatePromosAction::run($promos, $cursor, PromoCardData::fromPromos(...));
    }
}
