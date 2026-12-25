<?php

declare(strict_types=1);

namespace App\Enums\Promo;

enum PromoCostType: string
{
    case FIRST_FREE = 'first_free';
    case WITHIN_LIMIT = 'within_limit';
    case BANNER = 'banner';
    case EXTRA = 'extra';

    /**
     * A free place covers any number of days and the banner.
     */
    public function isFreePlace(): bool
    {
        return $this === self::FIRST_FREE || $this === self::WITHIN_LIMIT;
    }
}
