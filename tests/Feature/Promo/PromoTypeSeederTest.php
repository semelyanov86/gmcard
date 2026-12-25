<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\PromoType;
use Database\Seeders\PromoTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PromoTypeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_enum_ids_when_the_auto_increment_has_already_advanced(): void
    {
        PromoType::factory()->create()->delete();

        $this->seed(PromoTypeSeeder::class);

        $expected = collect(PromoTypeEnum::cases())
            ->mapWithKeys(fn (PromoTypeEnum $type): array => [$type->id() => $type->value])
            ->all();
        $this->assertSame($expected, PromoType::query()->orderBy('id')->pluck('name', 'id')->all());
    }

    public function test_repeated_seeding_restores_the_reference_data_and_keeps_existing_ids(): void
    {
        $coupon = PromoType::factory()->create(['id' => 50, 'code' => 'coupon', 'name' => 'Старое название']);

        $this->seed(PromoTypeSeeder::class);
        $this->seed(PromoTypeSeeder::class);

        $this->assertDatabaseCount('promo_types', 7);
        $this->assertDatabaseHas('promo_types', ['id' => $coupon->id, 'code' => 'coupon', 'name' => 'Купон']);
    }

    public function test_custom_type_gets_a_free_id_after_seeding(): void
    {
        $this->resetPostgresSequence();
        $this->seed(PromoTypeSeeder::class);

        $customType = PromoType::factory()->create();

        $this->assertGreaterThan(PromoTypeEnum::KONKURS->id(), $customType->id);
    }

    /**
     * Earlier tests advance the PostgreSQL sequence and the rollback keeps it, so
     * without this reset a seeder that leaves the sequence behind goes unnoticed.
     */
    private function resetPostgresSequence(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('promo_types', 'id'), 1, false)");
        }
    }
}
