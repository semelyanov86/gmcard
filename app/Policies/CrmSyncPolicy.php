<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * The site itself records the syncs with the CRM. Administrators see them in the panel and repeat the failed ones.
 */
final class CrmSyncPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function repeat(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }
}
