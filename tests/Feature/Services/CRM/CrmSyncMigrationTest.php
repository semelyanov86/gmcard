<?php

declare(strict_types=1);

namespace Tests\Feature\Services\CRM;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\TestCase;

/**
 * MySQL commits the test transaction on a schema change, so RefreshDatabase cannot be used here.
 */
class CrmSyncMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const array MIGRATION = [
        '--path' => 'database/migrations/2026_12_26_123435_create_crm_syncs_table.php',
        '--force' => true,
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Puts the tested migration alone in the last batch. DatabaseMigrations rolls that batch back,
        // and older migrations of this project cannot be rolled back on SQLite.
        Artisan::call('migrate:rollback', self::MIGRATION);
    }

    #[Override]
    protected function tearDown(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        parent::tearDown();
    }

    public function test_migration_records_no_old_users_and_can_be_rolled_back(): void
    {
        User::factory()->create();
        User::factory()->createOne()->forceFill(['crmid' => '12x50'])->save();
        $before = DB::table('users')->orderBy('id')->get()->all();

        Artisan::call('migrate', self::MIGRATION);
        $this->assertDatabaseCount('crm_syncs', 0);

        Artisan::call('migrate:rollback', self::MIGRATION);
        $this->assertEquals($before, DB::table('users')->orderBy('id')->get()->all());
        $this->assertFalse(Schema::hasTable('crm_syncs'));
    }
}
