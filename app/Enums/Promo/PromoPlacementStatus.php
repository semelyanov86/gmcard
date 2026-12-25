<?php

declare(strict_types=1);

namespace App\Enums\Promo;

enum PromoPlacementStatus: string
{
    /** Waits for the moderation: the place is held, the money and the bonuses are reserved. */
    case RESERVED = 'reserved';

    /** Published: the place is held until the end of the term, the money and the bonuses are charged. */
    case SETTLED = 'settled';

    /** Rejected, withdrawn or replaced before the publication, nothing was charged. */
    case RELEASED = 'released';

    /** Published, but an administrator has cancelled the payment later. */
    case REFUNDED = 'refunded';
}
