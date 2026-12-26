<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TariffRequest;
use App\Models\User;

/**
 * Users send requests on the site and withdraw their own ones. Administrators decide about them in the panel, and the
 * decisions stay as history.
 */
final class TariffRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function process(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function cancel(User $user, TariffRequest $request): bool
    {
        return $request->user_id === $user->id;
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
