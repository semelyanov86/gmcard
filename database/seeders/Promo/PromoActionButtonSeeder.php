<?php

declare(strict_types=1);

namespace Database\Seeders\Promo;

use App\Models\PromoActionButton;
use Illuminate\Database\Seeder;

class PromoActionButtonSeeder extends Seeder
{
    public function run(): void
    {
        $buttons = [
            ['title' => 'Получить промокод', 'sort_order' => 10],
            ['title' => 'Перейти на сайт', 'sort_order' => 20],
            ['title' => 'Записаться', 'sort_order' => 30],
        ];

        // An upsert would need a unique index on the title, and the administrators may repeat a title.
        foreach ($buttons as $button) {
            PromoActionButton::query()->updateOrCreate(['title' => $button['title']], [...$button, 'is_active' => true]);
        }
    }
}
