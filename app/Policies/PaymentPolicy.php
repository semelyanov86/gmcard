<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Payments are history: nobody changes or deletes them, a mistake is corrected by a compensation.
 */
final class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function compensate(User $user): bool
    {
        return $user->isAdministrator();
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
