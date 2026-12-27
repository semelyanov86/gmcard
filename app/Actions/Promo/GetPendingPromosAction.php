<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoListItemData;
use App\Data\PromoPageData;
use App\Models\Promo;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The queue of the moderators: requests of all users, including the moderators themselves.
 *
 * @method static PromoPageData run(?string $cursor = null)
 */
final readonly class GetPendingPromosAction
{
    use AsAction;

    public function handle(?string $cursor = null): PromoPageData
    {
        $promos = Promo::query()->pending()->newestFirst();

        return PaginatePromosAction::run($promos, $cursor, PromoListItemData::fromPromos(...));
    }
}
