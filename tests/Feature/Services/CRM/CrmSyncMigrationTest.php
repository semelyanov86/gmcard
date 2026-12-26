<?php

declare(strict_types=1);

namespace Tests\Feature\Services\CRM;

use App\Contracts\VtigerCrmInterface;
use App\Jobs\SendUserToVtigerJob;
use App\Models\CrmSync;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use ReflectionProperty;
use Tests\Mocks\FakeVtigerCrm;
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

    private FakeVtigerCrm $crm;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Puts the tested migration alone in the last batch. DatabaseMigrations rolls that batch back,
        // and older migrations of this project cannot be rolled back on SQLite.
        Artisan::call('migrate:rollback', self::MIGRATION);
        // The other tests of this process have already seen the new table.
        new ReflectionProperty(CrmSync::class, 'isTableReady')->setValue(null, false);
        $this->crm = new FakeVtigerCrm();
        $this->app->instance(VtigerCrmInterface::class, $this->crm);
        config(['queue.default' => 'database']);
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

    /**
     * A deploy replaces the code before it migrates the database.
     */
    public function test_user_registered_before_the_migration_is_sent_after_it(): void
    {
        $this->post(route('register'), [
            'name' => 'Иван Петров',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'code' => '',
        ])->assertRedirect(route('register'));

        // Longer than the attempts of one job would last.
        for ($minute = 0; $minute < 10; $minute++) {
            $this->work();
            $this->travel(1)->minutes();
        }

        $this->assertSame([], $this->crm->calls);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertSame([0], DB::table('jobs')->pluck('attempts')->all());

        Artisan::call('migrate', self::MIGRATION);
        $this->work();

        $this->assertCount(1, $this->crm->deals);
        $this->assertDatabaseHas('crm_syncs', ['user_id' => User::query()->sole()->id, 'status' => 'completed']);
    }

    public function test_command_and_a_failed_job_work_before_the_migration(): void
    {
        $user = User::factory()->createOne();

        new SendUserToVtigerJob($user->id)->failed(null);

        $this->assertSame(0, Artisan::call('user:sync-crm', ['--stale' => true]));
        $this->assertStringContainsString('Таблицы crm_syncs ещё нет', Artisan::output());
    }

    public function test_job_inside_a_request_does_not_repeat_itself_before_the_migration(): void
    {
        config(['queue.default' => 'sync']);
        $user = User::factory()->createOne();

        dispatch(new SendUserToVtigerJob($user->id));

        $this->assertSame([], $this->crm->calls);
        $this->assertDatabaseCount('jobs', 0);
    }

    private function work(): void
    {
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0]);
    }
}
