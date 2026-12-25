<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\PromoType;
use Database\Seeders\PromoTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoTypeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_every_system_type(): void
    {
        $this->seed(PromoTypeSeeder::class);

        $this->assertSame(
            array_column(PromoTypeEnum::cases(), 'value'),
            PromoType::query()->orderBy('sort_order')->pluck('code')->all(),
        );
    }

    public function test_repeated_seeding_restores_the_reference_data_and_keeps_existing_ids(): void
    {
        $coupon = PromoType::factory()->createOne(['code' => 'coupon', 'name' => 'Старое название']);
        $customType = PromoType::factory()->createOne();

        $this->seed(PromoTypeSeeder::class);
        $ids = PromoType::query()->orderBy('id')->pluck('code', 'id')->all();
        $this->seed(PromoTypeSeeder::class);

        $this->assertSame($ids, PromoType::query()->orderBy('id')->pluck('code', 'id')->all());
        $this->assertDatabaseCount('promo_types', 8);
        $this->assertDatabaseHas('promo_types', ['id' => $coupon->id, 'code' => 'coupon', 'name' => 'Купон']);
        $this->assertDatabaseHas('promo_types', ['id' => $customType->id, 'name' => $customType->name]);
    }
}
