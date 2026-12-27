<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * A section of the admin panel where the same people do everything. The models are listed in
 * App\Providers\AuthorizationServiceProvider.
 */
abstract class PanelPolicy
{
    final public function viewAny(User $user): bool
    {
        return $this->manages($user);
    }

    final public function view(User $user): bool
    {
        return $this->manages($user);
    }

    final public function create(User $user): bool
    {
        return $this->manages($user);
    }

    final public function update(User $user): bool
    {
        return $this->manages($user);
    }

    final public function delete(User $user): bool
    {
        return $this->manages($user);
    }

    final public function deleteAny(User $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Drags the records of a list into another order.
     */
    final public function reorder(User $user): bool
    {
        return $this->manages($user);
    }

    abstract protected function manages(User $user): bool;
}
