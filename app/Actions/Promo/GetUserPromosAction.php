<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoListItemData;
use App\Data\PromoPageData;
use App\Enums\ProfileTab;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The promos of one user in a tab of the personal account. The requests of all users that wait for a moderator
 * are in GetPendingPromosAction.
 *
 * @method static PromoPageData run(User $user, ProfileTab $tab, ?string $cursor = null)
 */
final readonly class GetUserPromosAction
{
    use AsAction;

    /**
     * @param  ProfileTab  $tab  One of ProfileTab::OWN_PROMOS
     */
    public function handle(User $user, ProfileTab $tab, ?string $cursor = null): PromoPageData
    {
        $promos = $user->promosOfTab($tab)->newestFirst();

        return PaginatePromosAction::run($promos, $cursor, PromoListItemData::fromPromos(...));
    }
}
