<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\PromoType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PromoTypeSeeder extends Seeder
{
    /**
     * The application resolves system types by the ids of the enum, so new rows
     * get these ids explicitly. Existing rows keep theirs: promos refer to them.
     */
    public function run(): void
    {
        $types = [
            [
                'id' => PromoTypeEnum::SIMPLE->id(),
                'code' => 'simple',
                'name' => 'Простая акция',
                'description' => 'Обычная скидка на товары или услуги',
                'sort_order' => 1,
                'icon' => 'promo-types/simple.png',
            ],
            [
                'id' => PromoTypeEnum::COUPON->id(),
                'code' => 'coupon',
                'name' => 'Купон',
                'description' => 'Купон на скидку с уникальным кодом',
                'sort_order' => 2,
                'icon' => 'promo-types/coupon.png',
            ],
            [
                'id' => PromoTypeEnum::GIFT->id(),
                'code' => 'gift',
                'name' => 'Подарок',
                'description' => 'Подарок при покупке',
                'sort_order' => 3,
                'icon' => 'promo-types/gift.png',
            ],
            [
                'id' => PromoTypeEnum::ONE_PLUS_ONE->id(),
                'code' => 'one_plus_one',
                'name' => 'Один плюс один',
                'description' => 'При покупке одного товара второй в подарок',
                'sort_order' => 4,
                'icon' => 'promo-types/one_plus_one.png',
            ],
            [
                'id' => PromoTypeEnum::TWO_PLUS_ONE->id(),
                'code' => 'two_plus_one',
                'name' => 'Два плюс один',
                'description' => 'При покупке двух товаров третий в подарок',
                'sort_order' => 5,
                'icon' => 'promo-types/two_plus_one.png',
            ],
            [
                'id' => PromoTypeEnum::CASHBACK->id(),
                'code' => 'cashback',
                'name' => 'Кэшбэк',
                'description' => 'Возврат части стоимости покупки',
                'sort_order' => 6,
                'icon' => 'promo-types/cashback.png',
            ],
            [
                'id' => PromoTypeEnum::KONKURS->id(),
                'code' => 'konkurs',
                'name' => 'Конкурс',
                'description' => 'Конкурсная акция с призами',
                'sort_order' => 7,
                'icon' => 'promo-types/konkurs.png',
            ],
        ];

        foreach ($types as $type) {
            $promoType = PromoType::query()->firstOrNew(['code' => $type['code']]);

            if (! $promoType->exists) {
                $promoType->id = $type['id'];
            }

            $promoType->fill(Arr::except($type, 'id'))->save();
        }

        $this->syncPostgresSequence();
    }

    /**
     * PostgreSQL does not advance the sequence for explicitly inserted ids.
     */
    private function syncPostgresSequence(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('promo_types', 'id'), (SELECT MAX(id) FROM promo_types))");
    }
}
