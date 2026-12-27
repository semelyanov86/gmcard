<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoCardData;
use App\Data\PromoListItemData;
use App\Data\PromoPageData;
use App\Models\Promo;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Takes the next portion of a list after the last shown promo and not after a number of rows. The schedule raises and
 * finishes promos all the time, and a counted page would then repeat some of them and skip others.
 *
 * @method static PromoPageData run(Builder<Promo>|HasMany<Promo, User> $promos, ?string $cursor, Closure $toCards)
 */
final readonly class PaginatePromosAction
{
    use AsAction;

    public const int PER_PAGE = 12;

    /**
     * @param  Builder<Promo>|HasMany<Promo, User>  $promos  In the order of Promo::inCatalogOrder() or Promo::newestFirst()
     * @param  string|null  $cursor  Checked by HasPromoCursor::cursorRules()
     * @param  Closure(Collection<int, Promo>): (list<PromoCardData>|list<PromoListItemData>)  $toCards
     */
    public function handle(Builder|HasMany $promos, ?string $cursor, Closure $toCards): PromoPageData
    {
        $page = $promos->cursorPaginate(self::PER_PAGE, cursor: $cursor);

        return new PromoPageData(
            promos: $toCards(new Collection($page->items())),
            nextCursor: $page->nextCursor()?->encode(),
            continues: $cursor !== null,
        );
    }
}
