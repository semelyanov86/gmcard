<?php

declare(strict_types=1);

namespace App\Data\Modals;

use App\Models\Promo;
use Spatie\LaravelData\Data;

final class RejectPromoModalData extends Data
{
    public function __construct(
        public int $promoId,
        public ?int $revision,
    ) {}

    /**
     * @param  int|null  $revision  Version in the list from which the moderator opened the window. The current
     *                              one must not replace it, because the moderator may not have seen that one.
     */
    public static function fromPromo(Promo $promo, ?int $revision): self
    {
        return new self(
            promoId: $promo->id,
            revision: $revision,
        );
    }
}
