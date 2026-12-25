<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoListItemData;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The promos of one user by the tabs of the personal account. The requests of all users that wait for a moderator
 * are in GetPendingPromosAction.
 *
 * @method static array<string, PromoListItemData[]> run(User $user)
 */
final readonly class GetUserPromosAction
{
    use AsAction;

    /**
     * @return array<string, PromoListItemData[]>
     */
    public function handle(User $user): array
    {
        return [
            'activePromos' => PromoListItemData::fromPromos($user->placedPromos()->get()),
            'completedPromos' => PromoListItemData::fromPromos($user->completedPromos()->get()),
            'draftPromos' => PromoListItemData::fromPromos($user->draftPromos()->get()),
            'pendingPromos' => PromoListItemData::fromPromos($user->pendingPromos()->get()),
            'rejectedPromos' => PromoListItemData::fromPromos($user->rejectedPromos()->get()),
        ];
    }
}
