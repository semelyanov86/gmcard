<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Fields of a promo that only some of the types have.
 */
enum PromoTypeField: string
{
    case DISCOUNT = 'discount';
    case CASHBACK = 'cashback';
    case PROMO_CODE = 'promo_code';
    case FREE_DELIVERY = 'free_delivery';
    case ACTION_BUTTON = 'action_button';
}
