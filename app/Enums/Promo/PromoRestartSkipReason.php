<?php

declare(strict_types=1);

namespace App\Enums\Promo;

/**
 * Why a completed promo does not start again by itself.
 */
enum PromoRestartSkipReason: string
{
    case COMPLETED_BY_HAND = 'completed_by_hand';
    case NOT_IN_PLAN = 'not_in_plan';
    case NO_FREE_PLACE = 'no_free_place';

    public function message(): string
    {
        return trans()->string("promo.restart_skipped.{$this->value}");
    }
}
