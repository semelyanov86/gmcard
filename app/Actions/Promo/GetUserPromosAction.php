<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoListItemData;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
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
            'moderationPromos' => PromoListItemData::fromPromos($user->moderationPromos()->get()),
            'rejectedPromos' => PromoListItemData::fromPromos($user->rejectedPromos()->get()),
        ];
    }
}
