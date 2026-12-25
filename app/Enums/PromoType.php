<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * System types of promos. The value is the code of the type in the promo_types table.
 */
enum PromoType: string
{
    case SIMPLE = 'simple';
    case COUPON = 'coupon';
    case GIFT = 'gift';
    case ONE_PLUS_ONE = 'one_plus_one';
    case TWO_PLUS_ONE = 'two_plus_one';
    case CASHBACK = 'cashback';
    case KONKURS = 'konkurs';

    public static function tryFromLabel(string $label): ?self
    {
        return array_find(self::cases(), static fn (self $type): bool => $type->label() === $label);
    }

    /**
     * The text that promos.type stores for the type, so it must not change while that column
     * is in use. Users see the name from the promo_types table.
     */
    public function label(): string
    {
        return match ($this) {
            self::SIMPLE => 'Простая акция',
            self::COUPON => 'Купон',
            self::GIFT => 'Подарок',
            self::ONE_PLUS_ONE => 'Один плюс один',
            self::TWO_PLUS_ONE => 'Два плюс один',
            self::CASHBACK => 'Кэшбэк',
            self::KONKURS => 'Конкурс',
        };
    }

    /**
     * @return list<PromoTypeField>
     */
    public function fields(): array
    {
        return match ($this) {
            self::SIMPLE => [
                PromoTypeField::DISCOUNT,
                PromoTypeField::ACTION_BUTTON,
                PromoTypeField::PROMO_CODE,
                PromoTypeField::FREE_DELIVERY,
            ],
            self::COUPON => [PromoTypeField::DISCOUNT, PromoTypeField::PROMO_CODE, PromoTypeField::FREE_DELIVERY],
            self::GIFT => [PromoTypeField::DISCOUNT, PromoTypeField::FREE_DELIVERY],
            self::ONE_PLUS_ONE, self::TWO_PLUS_ONE => [],
            self::CASHBACK => [PromoTypeField::CASHBACK],
            self::KONKURS => [PromoTypeField::CASHBACK, PromoTypeField::FREE_DELIVERY],
        };
    }

    public function hasField(PromoTypeField $field): bool
    {
        return in_array($field, $this->fields(), true);
    }

    public function size(): PromoTypeSizeEnum
    {
        return match ($this) {
            self::SIMPLE, self::COUPON, self::GIFT => PromoTypeSizeEnum::LARGE,
            default => PromoTypeSizeEnum::SMALL,
        };
    }
}
