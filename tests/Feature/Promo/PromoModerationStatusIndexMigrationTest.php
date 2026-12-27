<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\Promo;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\TestCase;

/**
 * MySQL commits the test transaction on a schema change, so RefreshDatabase cannot be used here.
 */
class PromoModerationStatusIndexMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const array MIGRATION = ['--path' => 'database/migrations/2026_12_27_073410_add_moderation_status_index_to_promos_table.php', '--force' => true];

    private const array COLUMNS = ['moderation_status', 'available_till'];

    /**
     * Leaves the tested migration alone in the last batch. DatabaseMigrations rolls that batch back,
     * and older migrations of this project cannot be rolled back on SQLite.
     */
    #[Override]
    protected function tearDown(): void
    {
        Artisan::call('migrate:rollback', self::MIGRATION);
        Artisan::call('migrate', ['--force' => true]);
        parent::tearDown();
    }

    public function test_migration_and_its_rollback_change_only_the_index(): void
    {
        $promo = Promo::factory()->active()->createOne(['show_on_home' => true]);
        $stored = DB::table('promos')->get()->all();
        $this->assertTrue(Schema::hasIndex('promos', self::COLUMNS));

        $this->assertSame(0, Artisan::call('migrate:rollback', self::MIGRATION));

        $this->assertFalse(Schema::hasIndex('promos', self::COLUMNS));
        $this->assertEquals($stored, DB::table('promos')->get()->all());
        // The index makes the page faster and is not needed to open it.
        $this->assertSame($promo->id, $this->get(route('main'))->assertOk()->inertiaProps('promos.0.id'));

        $this->assertSame(0, Artisan::call('migrate', self::MIGRATION));

        $this->assertTrue(Schema::hasIndex('promos', self::COLUMNS));
        $this->assertEquals($stored, DB::table('promos')->get()->all());
    }
}
