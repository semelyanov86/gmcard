<?php

declare(strict_types=1);

namespace Database\Seeders\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Promo as PromoModel;
use App\Models\PromoType;
use Illuminate\Database\Seeder;

class PromoSeeder extends Seeder
{
    public function run(): void
    {
        $promos = [
            ['name' => 'Летний обед', 'type' => PromoTypeEnum::SIMPLE, 'code' => 'PROMO-1001', 'img' => 'promos/product1.png', 'amount' => 15, 'description' => 'Скидка на бизнес-ланч по будням.', 'extra_conditions' => 'Минимальный заказ: 500 ₽; Ограничения: только будни', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => ['vk' => 'https://vk.com/food_club', 'inst' => 'https://inst.com/food_club'], 'days_availability' => ['md', 'tu', 'wd', 'th', 'fr'], 'availabe_from' => '2025-01-10', 'show_on_home' => true, 'raise_on_top_hours' => 12, 'restart_after_finish_days' => 7, 'sales_order_from' => 500, 'free_delivery_from' => 1000, 'free_delivery' => false, 'approving_notes' => 'Ок', 'moderation_status' => 'approved', 'crmid' => '2001', 'adv_campaign_id' => 1, 'organisation_id' => 1, 'discount' => '10', 'user_id' => 1],
            ['name' => 'Кэшбэк выходного дня', 'type' => PromoTypeEnum::CASHBACK, 'code' => 'PROMO-1002', 'img' => 'promos/product2.png', 'amount' => 5, 'description' => 'Кэшбэк за покупки по выходным.', 'extra_conditions' => 'Ограничения: сб-вс', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => ['vk' => 'https://vk.com/weekend_cashback'], 'days_availability' => ['su', 'sn'], 'availabe_from' => '2025-01-15', 'show_on_home' => true, 'raise_on_top_hours' => 24, 'restart_after_finish_days' => 0, 'sales_order_from' => 0, 'free_delivery_from' => 0, 'free_delivery' => false, 'approving_notes' => 'Ок', 'moderation_status' => 'approved', 'crmid' => '2002', 'adv_campaign_id' => 2, 'organisation_id' => 2, 'discount' => '0', 'user_id' => 2],
            ['name' => 'Подарок к заказу', 'type' => PromoTypeEnum::GIFT, 'code' => 'PROMO-1003', 'img' => 'promos/product3.png', 'amount' => 1, 'description' => 'Подарок при покупке от 2000 ₽.', 'extra_conditions' => 'Минимальный заказ: 2000 ₽', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['md', 'tu', 'wd', 'th', 'fr', 'su', 'sn'], 'availabe_from' => '2025-02-01', 'show_on_home' => false, 'raise_on_top_hours' => 0, 'restart_after_finish_days' => 7, 'sales_order_from' => 2000, 'free_delivery_from' => 3000, 'free_delivery' => true, 'approving_notes' => null, 'moderation_status' => 'approved', 'crmid' => '2003', 'adv_campaign_id' => 3, 'organisation_id' => 3, 'discount' => '0', 'user_id' => 3],
            ['name' => 'Утренний кофе', 'type' => PromoTypeEnum::SIMPLE, 'code' => 'PROMO-1004', 'img' => 'promos/product4.png', 'amount' => 10, 'description' => 'Скидка на кофе до 12:00.', 'extra_conditions' => 'Ограничения: только до 12:00', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['md', 'tu', 'wd', 'th', 'fr'], 'availabe_from' => '2025-01-05', 'show_on_home' => true, 'raise_on_top_hours' => 8, 'restart_after_finish_days' => 0, 'sales_order_from' => 0, 'free_delivery_from' => 2, 'free_delivery' => false, 'approving_notes' => null, 'moderation_status' => 'approved', 'crmid' => '2004', 'adv_campaign_id' => 4, 'organisation_id' => 4, 'discount' => '10', 'user_id' => 4],
            ['name' => 'Бесплатная доставка', 'type' => PromoTypeEnum::SIMPLE, 'code' => 'PROMO-1005', 'img' => 'promos/product5.png', 'amount' => 0, 'description' => 'Бесплатная доставка от 1500 ₽.', 'extra_conditions' => 'Минимальный заказ: 1500 ₽', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['md', 'tu', 'wd', 'th', 'fr', 'su', 'sn'], 'availabe_from' => '2025-01-20', 'show_on_home' => true, 'raise_on_top_hours' => 7, 'restart_after_finish_days' => 0, 'sales_order_from' => 5, 'free_delivery_from' => 1500, 'free_delivery' => true, 'approving_notes' => null, 'moderation_status' => 'approved', 'crmid' => '2005', 'adv_campaign_id' => 5, 'organisation_id' => 5, 'discount' => '0', 'user_id' => 5],
            ['name' => '-20% на электронику', 'type' => PromoTypeEnum::SIMPLE, 'code' => 'PROMO-1006', 'img' => 'promos/product6.png', 'amount' => 20, 'description' => 'Скидка на выбранные категории.', 'extra_conditions' => 'Категории: Электроника', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['md', 'tu', 'wd', 'th', 'fr', 'su', 'sn'], 'availabe_from' => '2025-02-10', 'show_on_home' => false, 'raise_on_top_hours' => 8, 'restart_after_finish_days' => 0, 'sales_order_from' => 0, 'free_delivery_from' => 0, 'free_delivery' => false, 'approving_notes' => null, 'moderation_status' => 'draft', 'crmid' => '2006', 'adv_campaign_id' => 6, 'organisation_id' => 6, 'discount' => '20', 'user_id' => 6],
            ['name' => 'Пицца 1+1', 'type' => PromoTypeEnum::GIFT, 'code' => 'PROMO-1007', 'img' => 'promos/product7.png', 'amount' => 1, 'description' => 'Вторая пицца в подарок.', 'extra_conditions' => 'Ограничения: по промокоду', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['fr', 'su', 'sn'], 'availabe_from' => '2025-02-14', 'show_on_home' => true, 'raise_on_top_hours' => 2, 'restart_after_finish_days' => 4, 'sales_order_from' => 1000, 'free_delivery_from' => 2000, 'free_delivery' => true, 'approving_notes' => null, 'moderation_status' => 'draft', 'crmid' => '2007', 'adv_campaign_id' => 7, 'organisation_id' => 7, 'discount' => '0', 'user_id' => 7],
            ['name' => '-10% на одежду', 'type' => PromoTypeEnum::SIMPLE, 'code' => 'PROMO-1008', 'img' => 'promos/product8.png', 'amount' => 10, 'description' => 'Скидка на новую коллекцию.', 'extra_conditions' => 'Категории: Одежда', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['su', 'sn'], 'availabe_from' => '2025-02-20', 'show_on_home' => false, 'raise_on_top_hours' => 5, 'restart_after_finish_days' => 1, 'sales_order_from' => 0, 'free_delivery_from' => 0, 'free_delivery' => false, 'approving_notes' => null, 'moderation_status' => 'draft', 'crmid' => '2008', 'adv_campaign_id' => 8, 'organisation_id' => 8, 'discount' => '10', 'user_id' => 8],
            ['name' => 'Тур выходного дня', 'type' => PromoTypeEnum::CASHBACK, 'code' => 'PROMO-1009', 'img' => 'promos/product9.png', 'amount' => 7, 'description' => 'Кэшбэк на путешествия по РФ.', 'extra_conditions' => 'Ограничения: по России', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['fr', 'su', 'sn'], 'availabe_from' => '2025-03-01', 'show_on_home' => true, 'raise_on_top_hours' => 6, 'restart_after_finish_days' => 5, 'sales_order_from' => 5000, 'free_delivery_from' => 0, 'free_delivery' => false, 'approving_notes' => null, 'moderation_status' => 'draft', 'crmid' => '2009', 'adv_campaign_id' => 9, 'organisation_id' => 9, 'discount' => '0', 'user_id' => 9],
            ['name' => 'Аптека — скидка 5%', 'type' => PromoTypeEnum::SIMPLE, 'code' => 'PROMO-1010', 'img' => 'promos/product10.png', 'amount' => 5, 'description' => 'Скидка на все товары аптеки.', 'extra_conditions' => 'Исключения: рецептурные', 'video_link' => 'https://youtube.com/watch?v=', 'smm_links' => null, 'days_availability' => ['md', 'tu', 'wd', 'th', 'fr', 'su'], 'availabe_from' => '2025-03-05', 'show_on_home' => false, 'raise_on_top_hours' => 2, 'restart_after_finish_days' => 0, 'sales_order_from' => 0, 'free_delivery_from' => 1000, 'free_delivery' => true, 'approving_notes' => null, 'moderation_status' => 'draft', 'crmid' => '2010', 'adv_campaign_id' => 10, 'organisation_id' => 10, 'discount' => '5', 'user_id' => 10],
        ];

        $typeIds = PromoType::query()->pluck('id', 'code');
        $categoryIds = range(1, 10);
        $cityIds = range(1, 10);
        $addressIds = range(1, 10);

        foreach ($promos as $i => $data) {
            $startedAt = $data['moderation_status'] === 'approved' ? now()->subDay() : null;

            $promo = PromoModel::query()->create([
                ...$data,
                'promo_type_id' => $typeIds[$data['type']->value],
                'approved_at' => $startedAt,
                'started_at' => $startedAt,
                'available_till' => ($startedAt ?? now())->addDays(PromoModel::MAX_PLACEMENT_DAYS),
                'placement_days' => PromoModel::MAX_PLACEMENT_DAYS,
            ]);

            $promo->categories()->sync(array_slice($categoryIds, $i % 7, 3));
            $promo->cities()->sync(array_slice($cityIds, $i % 8, 2));
            $promo->addresses()->sync(array_slice($addressIds, $i % 6, 2));
        }
    }
}
