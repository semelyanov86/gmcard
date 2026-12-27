<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\RoleType;
use App\Models\User;

/**
 * Accounts in the admin panel. Their owners change them in the settings of the profile.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    /**
     * The panel has no page for reading an account, so its search offers only the accounts that can be opened.
     */
    public function view(User $user, User $account): bool
    {
        return $this->manages($user, $account);
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, User $account): bool
    {
        return $this->manages($user, $account);
    }

    public function delete(User $user, User $account): bool
    {
        return $this->manages($user, $account);
    }

    /**
     * Shows the bulk action, which then asks about every chosen account.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    /**
     * One role above the ordinary ones is enough to keep an account away from an admin.
     */
    private function manages(User $user, User $account): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $roles = $account->getRoleNames();

        return $user->isAdministrator()
            && $roles->isNotEmpty()
            && $roles->diff(RoleType::adminAssignable())->isEmpty();
    }
}
