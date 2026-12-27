<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\ProfileTab;
use App\Enums\Promo\PromoPlacementStatus;
use App\Filament\Resources\Users\UserResource;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\User;
use App\Services\Promo\PlacementBilling;
use App\Services\Promo\PromoTransaction;
use Database\Seeders\PromoTypeSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use stdClass;
use Tests\TestCase;

/**
 * MySQL commits the test transaction on a schema change, so RefreshDatabase cannot be used here.
 */
class PromoPlacementReserveMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const array MIGRATIONS = [
        '--path' => [
            'database/migrations/2026_12_25_163522_add_reserves_to_users_table.php',
            'database/migrations/2026_12_25_163524_create_promo_placements_table.php',
            'database/migrations/2026_12_25_163525_add_placement_id_to_promos_table.php',
            'database/migrations/2026_12_25_163526_create_promo_submissions_table.php',
        ],
        '--force' => true,
    ];

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-03 12:00:00');
        $this->seed(PromoTypeSeeder::class);
        // Puts the tested migrations alone in the last batch. DatabaseMigrations rolls that batch back,
        // and older migrations of this project cannot be rolled back on SQLite.
        Artisan::call('migrate:rollback', self::MIGRATIONS);
        /** @var User $owner */
        $owner = User::factory()->withFunds(10000)->create(['bonus_balance' => 20]);
        $this->owner = $owner;
    }

    #[Override]
    protected function tearDown(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        parent::tearDown();
    }

    public function test_migrations_do_not_change_stored_data_and_can_be_rolled_back(): void
    {
        $this->assertFalse(Schema::hasColumn('promos', 'placement_id'));
        $this->createPromoPaidByThePreviousRelease();
        Promo::factory()->active()->create(['user_id' => $this->owner->id]);
        $before = $this->storedRows();

        $this->assertSame(0, Artisan::call('migrate', self::MIGRATIONS));

        $this->assertEquals([
            'users' => array_map(static fn (array $row): array => [...$row, 'reserved_balance' => 0, 'reserved_bonuses' => 0], $before['users']),
            'promos' => array_map(static fn (array $row): array => [...$row, 'placement_id' => null], $before['promos']),
            'payments' => $before['payments'],
        ], $this->storedRows());
        $this->assertDatabaseEmpty('promo_placements');

        $this->assertSame(0, Artisan::call('migrate:rollback', self::MIGRATIONS));

        $this->assertEquals($before, $this->storedRows());
        $this->assertFalse(Schema::hasTable('promo_placements'));
        $this->assertFalse(Schema::hasTable('promo_submissions'));
    }

    public function test_promo_paid_before_the_migrations_stays_paid(): void
    {
        $promo = $this->createPromoPaidByThePreviousRelease();
        Artisan::call('migrate', self::MIGRATIONS);

        resolve(PromoTransaction::class)->change($promo->id, static fn (Promo $promo) => resolve(PlacementBilling::class)->settle($promo));

        $this->assertTrue($promo->refresh()->hasFixedPlacement());
        $this->assertDatabaseEmpty('promo_placements');
        $this->assertSame(10000, $this->owner->refresh()->balance?->toCents());
    }

    /**
     * The previous release would take the reserved promo for a paid one.
     */
    public function test_rollback_leaves_no_paid_promo_that_was_not_charged(): void
    {
        Artisan::call('migrate', self::MIGRATIONS);
        $reserved = $this->createPromoWithPlacement(PromoPlacementStatus::RESERVED);
        $charged = $this->createPromoWithPlacement(PromoPlacementStatus::SETTLED);

        $this->assertSame(0, Artisan::call('migrate:rollback', self::MIGRATIONS));

        $this->assertDatabaseHas('promos', ['id' => $reserved->id, 'payment_required' => false, 'daily_cost' => 0]);
        $this->assertDatabaseHas('promos', ['id' => $charged->id, 'payment_required' => true, 'daily_cost' => 1000]);
        $this->assertSame(10000, $this->owner->refresh()->balance?->toCents());
    }

    /**
     * The payments outlive the table of the placements, whose ids start from one again.
     */
    public function test_placement_is_charged_after_the_migrations_are_applied_again(): void
    {
        foreach ([1, 2] as $attempt) {
            Artisan::call('migrate', self::MIGRATIONS);
            $promo = $this->createPromoWithPlacement(PromoPlacementStatus::RESERVED);
            resolve(PromoTransaction::class)->change($promo->id, static fn (Promo $promo) => resolve(PlacementBilling::class)->settle($promo));

            $this->assertSame(10000 - $attempt * 1000, $this->owner->refresh()->balance?->toCents());
            Artisan::call('migrate:rollback', self::MIGRATIONS);
        }
    }

    /**
     * A deploy replaces the code some minutes before it migrates the database.
     */
    public function test_pages_open_before_the_migrations(): void
    {
        $promo = $this->createPromoPaidByThePreviousRelease();
        Permission::findOrCreate('moderate promos', 'web');
        $this->owner->assignRole(Role::findOrCreate('super-admin', 'web'))->givePermissionTo('moderate promos');
        $this->actingAs($this->owner);

        foreach ([
            route('main'),
            route('profile'),
            ...array_map(static fn (ProfileTab $tab): string => route('profile', ['tab' => $tab]), ProfileTab::cases()),
            route('promos.create'),
            route('promos.edit', $promo),
            UserResource::getUrl('edit', ['record' => $this->owner]),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function storedRows(): array
    {
        return array_map(
            static fn (string $table): array => DB::table($table)->orderBy('id')->get()->map(static fn (stdClass $row): array => (array) $row)->all(),
            ['users' => 'users', 'promos' => 'promos', 'payments' => 'payments'],
        );
    }

    private function createPromoPaidByThePreviousRelease(): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create([
            'user_id' => $this->owner->id,
            'daily_cost' => 1000,
            'payment_required' => true,
        ]);

        return $promo;
    }

    private function createPromoWithPlacement(PromoPlacementStatus $status): Promo
    {
        $promo = $this->createPromoPaidByThePreviousRelease();
        $placement = PromoPlacement::factory()->create(['promo_id' => $promo->id, 'status' => $status, 'days' => 1, 'money_amount' => 1000]);
        $promo->placement()->associate($placement)->save();
        $this->owner->forceFill(['reserved_balance' => $status === PromoPlacementStatus::RESERVED ? 1000 : 0])->save();

        return $promo;
    }
}
