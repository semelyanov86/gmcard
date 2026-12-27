<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Data\ApprovePromoData;
use App\Models\Promo;
use Database\Seeders\PromoTypeSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use stdClass;
use Tests\TestCase;

/**
 * MySQL commits the test transaction on a schema change, so RefreshDatabase cannot be used here.
 */
class PromoPlacementMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const array MIGRATIONS = [
        '--path' => [
            'database/migrations/2026_12_25_155556_add_placement_and_revision_to_promos_table.php',
            'database/migrations/2026_12_25_155557_create_promo_moderation_decisions_table.php',
        ],
        '--force' => true,
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-03 12:00:00');
        $this->seed(PromoTypeSeeder::class);
        // Puts the tested migrations alone in the last batch. DatabaseMigrations rolls that batch back,
        // and older migrations of this project cannot be rolled back on SQLite.
        Artisan::call('migrate:rollback', self::MIGRATIONS);
    }

    #[Override]
    protected function tearDown(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        parent::tearDown();
    }

    public function test_migrations_do_not_change_stored_promos_and_can_be_rolled_back(): void
    {
        $this->assertFalse(Schema::hasColumns('promos', ['placement_days']));
        $this->createPromoOfThePreviousRelease(isPending: true);
        $this->createPromoOfThePreviousRelease(isPending: false);
        $before = $this->storedPromos();

        $this->assertSame(0, Artisan::call('migrate', self::MIGRATIONS));

        $newColumns = ['placement_days' => null, 'moderation_revision' => 0];
        $this->assertEquals(array_map(static fn (array $row): array => [...$row, ...$newColumns], $before), $this->storedPromos());
        $this->assertTrue(Schema::hasTable('promo_moderation_decisions'));

        $this->assertSame(0, Artisan::call('migrate:rollback', self::MIGRATIONS));

        $this->assertEquals($before, $this->storedPromos());
        $this->assertFalse(Schema::hasTable('promo_moderation_decisions'));
    }

    public function test_request_of_the_previous_release_gets_its_whole_term_after_the_approval(): void
    {
        $promo = $this->createPromoOfThePreviousRelease(isPending: true);
        Artisan::call('migrate', self::MIGRATIONS);

        ApprovePromoAction::run(new ApprovePromoData($promo->id, $promo->user_id, revision: $promo->refresh()->moderationRevision()));

        $promo->refresh();
        $this->assertSame('2027-01-03 12:00:00', $promo->started_at?->toDateTimeString());
        $this->assertSame('2027-01-10 12:00:00', $promo->available_till?->toDateTimeString());
        $this->assertSame(7, $promo->placement_days);
    }

    /**
     * A deploy replaces the code some minutes before it migrates the database.
     */
    public function test_pages_open_before_the_migrations(): void
    {
        $published = $this->createPromoOfThePreviousRelease(isPending: false);

        $this->assertSame([$published->id], array_column((array) $this->get(route('main'))->assertOk()->inertiaProps('promos'), 'id'));
        $this->get(route('promo.show', $published))->assertOk();
        $this->actingAs($published->user()->sole())->get(route('profile', ['tab' => 'active']))->assertOk();
        $this->get(route('promos.edit', $published))->assertOk();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function storedPromos(): array
    {
        return DB::table('promos')->orderBy('id')->get()->map(static fn (stdClass $row): array => (array) $row)->all();
    }

    private function createPromoOfThePreviousRelease(bool $isPending): Promo
    {
        $factory = $isPending ? Promo::factory()->pending() : Promo::factory()->active();
        /** @var array<string, mixed> $attributes */
        $attributes = $factory->raw(['show_on_home' => true, ...($isPending ? [
            'created_at' => '2027-01-01 12:00:00',
            'updated_at' => '2027-01-01 12:00:00',
            'available_till' => '2027-01-08 12:00:00',
        ] : [])]);
        unset($attributes['placement_days'], $attributes['moderation_revision']);

        return Promo::query()->forceCreate($attributes);
    }
}
