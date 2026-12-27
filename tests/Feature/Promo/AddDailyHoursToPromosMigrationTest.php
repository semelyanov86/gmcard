<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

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
class AddDailyHoursToPromosMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const array MIGRATION = ['--path' => 'database/migrations/2026_12_25_122941_add_daily_hours_to_promos_table.php', '--force' => true];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PromoTypeSeeder::class);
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

    public function test_migration_does_not_change_stored_promos(): void
    {
        Artisan::call('migrate:rollback', self::MIGRATION);
        $lostStart = $this->createPromoOfThePreviousRelease('18:45:00');
        $defaultHours = $this->createPromoOfThePreviousRelease('23:59:00');
        $before = $this->storedPromos();

        $this->assertSame(0, Artisan::call('migrate', self::MIGRATION));

        $newColumns = ['daily_start_time' => null, 'daily_end_time' => null];
        $this->assertEquals(array_map(static fn (array $row): array => [...$row, ...$newColumns], $before), $this->storedPromos());
        $this->assertSame('пн, до 18:45', $lostStart->refresh()->schedule()->toDisplayValue());
        $this->assertSame('пн', $defaultHours->refresh()->schedule()->toDisplayValue());
    }

    public function test_rollback_keeps_the_end_of_the_hours(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create([
            'days_availability' => ['md'],
            'daily_start_time' => '09:30',
            'daily_end_time' => '18:45',
        ]);

        $this->assertSame(0, Artisan::call('migrate:rollback', self::MIGRATION));

        $this->assertFalse(Schema::hasColumn('promos', 'daily_start_time'));
        $this->assertFalse(Schema::hasColumn('promos', 'daily_end_time'));
        $this->assertSame('18:45', $promo->refresh()->available_to?->format('H:i'));

        $this->assertSame(0, Artisan::call('migrate', self::MIGRATION));

        $this->assertSame('пн, до 18:45', $promo->refresh()->schedule()->toDisplayValue());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function storedPromos(): array
    {
        return DB::table('promos')->orderBy('id')->get()->map(static fn (stdClass $row): array => (array) $row)->all();
    }

    private function createPromoOfThePreviousRelease(string $end): Promo
    {
        /** @var array<string, mixed> $attributes */
        $attributes = Promo::factory()->active()->raw([
            'days_availability' => ['md'],
            'availabe_from' => '2026-12-20',
            'available_to' => $end,
        ]);
        unset($attributes['daily_start_time'], $attributes['daily_end_time']);

        return Promo::query()->forceCreate($attributes);
    }
}
