<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\PromoType;
use Illuminate\Database\Seeder;

class PromoTypeSeeder extends Seeder
{
    /**
     * The code identifies a system type. Its id may be any and stays as it is: promos refer to it.
     */
    public function run(): void
    {
        $types = [
            [
                'code' => PromoTypeEnum::SIMPLE->value,
                'name' => 'Простая акция',
                'description' => 'Обычная скидка на товары или услуги',
                'sort_order' => 1,
                'icon' => 'promo-types/simple.png',
            ],
            [
                'code' => PromoTypeEnum::COUPON->value,
                'name' => 'Купон',
                'description' => 'Купон на скидку с уникальным кодом',
                'sort_order' => 2,
                'icon' => 'promo-types/coupon.png',
            ],
            [
                'code' => PromoTypeEnum::GIFT->value,
                'name' => 'Подарок',
                'description' => 'Подарок при покупке',
                'sort_order' => 3,
                'icon' => 'promo-types/gift.png',
            ],
            [
                'code' => PromoTypeEnum::ONE_PLUS_ONE->value,
                'name' => 'Один плюс один',
                'description' => 'При покупке одного товара второй в подарок',
                'sort_order' => 4,
                'icon' => 'promo-types/one_plus_one.png',
            ],
            [
                'code' => PromoTypeEnum::TWO_PLUS_ONE->value,
                'name' => 'Два плюс один',
                'description' => 'При покупке двух товаров третий в подарок',
                'sort_order' => 5,
                'icon' => 'promo-types/two_plus_one.png',
            ],
            [
                'code' => PromoTypeEnum::CASHBACK->value,
                'name' => 'Кэшбэк',
                'description' => 'Возврат части стоимости покупки',
                'sort_order' => 6,
                'icon' => 'promo-types/cashback.png',
            ],
            [
                'code' => PromoTypeEnum::KONKURS->value,
                'name' => 'Конкурс',
                'description' => 'Конкурсная акция с призами',
                'sort_order' => 7,
                'icon' => 'promo-types/konkurs.png',
            ],
        ];

        foreach ($types as $type) {
            PromoType::query()->updateOrCreate(['code' => $type['code']], $type);
        }
    }
}
