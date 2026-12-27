<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Database\Seeders\PromoTypeSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\TestCase;

/**
 * MySQL commits the test transaction on a schema change, so RefreshDatabase cannot be used here.
 */
class TariffRequestMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const array MIGRATIONS = [
        '--path' => [
            'database/migrations/2026_12_26_105723_add_premium_option_results_to_promos_table.php',
            'database/migrations/2026_12_26_105724_create_tariff_promo_codes_table.php',
            'database/migrations/2026_12_26_105725_create_tariff_requests_table.php',
        ],
        '--force' => true,
    ];

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PromoTypeSeeder::class);
        // Puts the tested migrations alone in the last batch. DatabaseMigrations rolls that batch back,
        // and older migrations of this project cannot be rolled back on SQLite.
        Artisan::call('migrate:rollback', self::MIGRATIONS);
        $plan = TariffPlan::factory()->createOne(['slug' => 'free', 'price' => 0]);
        $this->owner = User::factory()->createOne(['tariff_plan_id' => $plan->id]);
    }

    #[Override]
    protected function tearDown(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        parent::tearDown();
    }

    public function test_migrations_do_not_change_stored_data_and_can_be_rolled_back(): void
    {
        Promo::factory()->completed()->create(['user_id' => $this->owner->id, 'restart_after_finish_days' => 7]);
        $before = $this->storedRows();

        Artisan::call('migrate', self::MIGRATIONS);
        $this->assertDatabaseHas('promos', ['raised_at' => null, 'restart_skip_reason' => null]);
        $this->assertDatabaseCount('tariff_requests', 0);

        Artisan::call('migrate:rollback', self::MIGRATIONS);
        $this->assertEquals($before, $this->storedRows());
        $this->assertFalse(Schema::hasTable('tariff_promo_codes'));
    }

    /**
     * @return array<string, mixed>
     */
    private function storedRows(): array
    {
        return ['promos' => DB::table('promos')->get()->all(), 'plans' => DB::table('tariff_plans')->get()->all()];
    }
}
