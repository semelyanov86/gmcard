<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Models\TariffPlan;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\TestCase;

/**
 * MySQL commits the test transaction on a schema change, so RefreshDatabase cannot be used here.
 */
class AddYearlyMonthlyPriceMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const array MIGRATION = [
        '--path' => 'database/migrations/2026_12_25_134039_add_yearly_monthly_price_to_tariff_plans_table.php',
        '--force' => true,
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate:rollback', self::MIGRATION);
    }

    /**
     * Leaves the tested migration alone in the last batch. DatabaseMigrations rolls that batch back,
     * and older migrations of this project cannot be rolled back on SQLite.
     */
    #[Override]
    protected function tearDown(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        parent::tearDown();
    }

    public function test_migration_and_its_rollback_keep_stored_plans(): void
    {
        $this->createPlan(['slug' => 'free', 'price' => 0]);
        $this->createPlan(['slug' => 'pro', 'price' => 20000, 'banner_price' => null, 'cashback_bonus_percent' => 0.5]);
        $before = $this->storedPlans();

        $this->assertSame(0, Artisan::call('migrate', self::MIGRATION));

        $this->assertEquals(
            array_map(static fn (array $row): array => [...$row, 'yearly_monthly_price' => null], $before),
            $this->storedPlans(),
        );

        $this->assertSame(0, Artisan::call('migrate:rollback', self::MIGRATION));

        $this->assertFalse(Schema::hasColumn('tariff_plans', 'yearly_monthly_price'));
        $this->assertEquals($before, $this->storedPlans());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPlan(array $attributes): TariffPlan
    {
        /** @var TariffPlan $plan */
        $plan = TariffPlan::factory()->create($attributes);

        return $plan;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function storedPlans(): array
    {
        return DB::table('tariff_plans')->orderBy('id')->get()->map(static fn (object $row): array => (array) $row)->all();
    }
}
