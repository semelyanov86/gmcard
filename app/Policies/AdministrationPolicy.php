<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Override;

/**
 * Tariffs, bonuses, subscriptions and other sections that are closed for moderators.
 */
final class AdministrationPolicy extends PanelPolicy
{
    #[Override]
    protected function manages(User $user): bool
    {
        return $user->isAdministrator();
    }
}
