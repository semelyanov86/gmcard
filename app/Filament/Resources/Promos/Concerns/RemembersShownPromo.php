<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Concerns;

use App\Models\Promo;
use Livewire\Attributes\Locked;

/**
 * A moderator decides about the version that is on the screen. Its number is taken when the content is shown and not
 * when the decision is sent, otherwise a change made meanwhile by the owner would be approved unseen.
 */
trait RemembersShownPromo
{
    #[Locked]
    public ?int $shownRevision = null;

    #[Locked]
    public ?int $shownPromoId = null;

    public function rememberShownPromo(Promo $promo): void
    {
        $this->shownPromoId = $promo->id;
        $this->shownRevision = $promo->moderationRevision();
    }

    public function isPromoShown(Promo $promo): bool
    {
        return $this->mountedActions !== [] && $this->shownPromoId === $promo->id;
    }
}
