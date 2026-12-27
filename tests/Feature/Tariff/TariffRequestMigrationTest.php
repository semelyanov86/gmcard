<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Actions\User\DeleteUserAction;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\TariffRequest;
use App\Models\User;
use Database\Seeders\PromoTypeSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use ReflectionProperty;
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
        $this->forgetWhatExists();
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
     * A deploy replaces the code before it migrates the database.
     */
    public function test_pages_and_promos_work_before_the_migrations(): void
    {
        // The lists read these columns, which the previous release has already added.
        Artisan::call('migrate', ['--path' => self::MIGRATIONS['--path'][0], '--force' => true]);
        $promo = Promo::factory()->active()->createOne(['user_id' => $this->owner->id, 'show_on_home' => true, 'restart_after_finish_days' => 7]);

        $this->get(route('main'))->assertOk();
        $this->actingAs($this->owner)->get(route('tarif.plans'))->assertOk()->assertInertia(
            static fn ($page) => $page->where('viewer', ['has_plan' => true, 'request' => null])
        );
        $this->get(route('profile', ['tab' => 'active']))->assertOk();
        $this->post(route('promos.complete', $promo))->assertSessionHas('success');

        $this->assertFalse($promo->refresh()->available_till?->isFuture());
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->moderation_status);
    }

    public function test_requests_wait_for_the_migrations_without_a_failure(): void
    {
        $plan = TariffPlan::factory()->createOne(['price' => 20000]);
        $this->actingAs($this->owner);

        $this->get(route('tariff.requests.create', $plan))->assertOk();
        $this->getJson(route('tariff.requests.quote', [$plan, 'period' => 'month', 'promo_code' => 'SALE']))
            ->assertJsonValidationErrors(['promo_code' => 'Сайт обновляется']);
        $this->post(route('tariff.requests.store', $plan), ['period' => 'month', 'expected_total' => 20000])
            ->assertSessionHasErrors(['plan' => 'Сайт обновляется, заявки пока не принимаются. Попробуйте ещё раз через минуту.']);
    }

    public function test_user_can_be_deleted_before_the_migrations(): void
    {
        DeleteUserAction::run($this->owner->id);

        $this->assertModelMissing($this->owner);
    }

    /**
     * @return array<string, mixed>
     */
    private function storedRows(): array
    {
        return ['promos' => DB::table('promos')->get()->all(), 'plans' => DB::table('tariff_plans')->get()->all()];
    }

    /**
     * The other tests of this process have already seen the new table.
     */
    private function forgetWhatExists(): void
    {
        new ReflectionProperty(TariffRequest::class, 'isTableReady')->setValue(null, false);
    }
}
