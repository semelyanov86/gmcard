<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Override;

/**
 * Roles and permissions: whoever changes them can give any right to anybody.
 */
final class AccessControlPolicy extends PanelPolicy
{
    #[Override]
    protected function manages(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
