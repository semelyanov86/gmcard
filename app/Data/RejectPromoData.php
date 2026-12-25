<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class RejectPromoData extends Data
{
    /**
     * @param  int|null  $revision  Version that the moderator saw
     */
    public function __construct(
        public int $promoId,
        public int $moderatorId,
        public ?int $revision,
        public string $rejectionReason,
        public ?string $message = null,
    ) {}
}
