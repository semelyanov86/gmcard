<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\PromoActionButton;
use Database\Seeders\Promo\PromoActionButtonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoActionButtonSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_seeding_adds_no_duplicates_and_keeps_other_texts(): void
    {
        $known = PromoActionButton::factory()->createOne(['title' => 'Записаться', 'is_active' => false, 'sort_order' => 5]);
        $other = PromoActionButton::factory()->createOne(['title' => 'Позвонить', 'sort_order' => 40]);

        $this->seed(PromoActionButtonSeeder::class);
        $this->seed(PromoActionButtonSeeder::class);

        $this->assertSame(
            ['Получить промокод' => 10, 'Перейти на сайт' => 20, 'Записаться' => 30, 'Позвонить' => 40],
            PromoActionButton::query()->orderBy('sort_order')->pluck('sort_order', 'title')->all(),
        );
        $this->assertSame([true, 30], [$known->refresh()->is_active, $known->sort_order]);
        $this->assertModelExists($other);
    }
}
