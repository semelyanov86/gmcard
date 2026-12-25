<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Filament\Resources\TariffPlans\Pages\CreateTariffPlan;
use App\Filament\Resources\TariffPlans\Pages\EditTariffPlan;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Override;
use Spatie\Permission\Models\Role;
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
     * A deploy replaces the code some minutes before it migrates the database.
     */
    public function test_plans_page_opens_before_the_migration(): void
    {
        $this->createPlan(['slug' => 'pro', 'price' => 20000]);

        $offers = $this->get(route('tarif.plans'))->assertOk()->inertiaProps('tariffPlans.0.subscription.offers');

        $this->assertSame([['period' => 'month', 'monthly_price' => 200, 'discount_percent' => null]], $offers);
    }

    public function test_admin_saves_plans_without_a_yearly_price_before_the_migration(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
        $plan = $this->createPlan(['slug' => 'pro']);

        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->fillForm(['price' => '200'])
            ->call('save')
            ->assertHasNoFormErrors();
        Livewire::test(CreateTariffPlan::class)
            ->fillForm([
                'name' => 'Новый',
                'slug' => 'new',
                'price' => '300',
                'extra_ad_price' => '1',
                'banner_price' => '10',
                'banner_slots_total' => 5,
                'own_banner_slots_total' => 1,
                'cashback_bonus_percent' => 0,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tariff_plans', ['slug' => 'pro', 'price' => 20000]);
        $this->assertDatabaseHas('tariff_plans', ['slug' => 'new', 'price' => 30000]);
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
