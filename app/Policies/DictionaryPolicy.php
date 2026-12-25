<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Promo;
use App\Models\User;
use Override;

/**
 * What promos and pages of the site are made of. Moderators keep it in order together with the promos.
 */
final class DictionaryPolicy extends PanelPolicy
{
    #[Override]
    protected function manages(User $user): bool
    {
        return $user->can('manage', Promo::class);
    }
}
