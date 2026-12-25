<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Promo\PromoState;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * On the site only the owner works with a promo, whatever roles other people have. The staff works with promos of
 * other people in the admin panel, which asks for "manage". Whether the state of the promo allows an operation is
 * decided under the lock, see App\Services\Promo\PromoLifecycle.
 */
final class PromoPolicy
{
    /**
     * The public page. A promo that is not published looks like a missing one, even for its owner.
     */
    public function view(?User $user, Promo $promo): Response
    {
        return in_array($promo->state(), [PromoState::ACTIVE, PromoState::COMPLETED], true)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * The form of the promo: its content, the submission to moderation and the withdrawal to drafts.
     */
    public function update(User $user, Promo $promo): bool
    {
        return $this->owns($user, $promo);
    }

    public function duplicate(User $user, Promo $promo): bool
    {
        return $this->owns($user, $promo);
    }

    public function complete(User $user, Promo $promo): bool
    {
        return $this->owns($user, $promo);
    }

    public function delete(User $user, Promo $promo): bool
    {
        return $this->owns($user, $promo);
    }

    public function moderate(User $user): bool
    {
        return $user->canModeratePromos();
    }

    /**
     * Any operation in the admin panel.
     */
    public function manage(User $user): bool
    {
        return $user->isAdministrator() || $user->canModeratePromos();
    }

    private function owns(User $user, Promo $promo): bool
    {
        return $promo->user_id === $user->id;
    }
}
