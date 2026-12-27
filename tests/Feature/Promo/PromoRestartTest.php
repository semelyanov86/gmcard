<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Actions\Promo\SavePromoInPanelAction;
use App\Data\ApprovePromoData;
use App\Enums\Promo\PromoCostType;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoPlacementStatus;
use App\Enums\Promo\PromoRestartSkipReason;
use App\Enums\Promo\PromoState;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Exceptions;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;

/**
 * The owner has 100 ₽ and a plan with one free place and one place in the banner. The promo ends at 12:00 and has to
 * start again for five days.
 */
class PromoRestartTest extends PromoDatabaseTestCase
{
    use AssertsMoney;

    private TariffPlan $plan;

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        $this->plan = TariffPlan::factory()->createOne([
            'ads_count' => 1,
            'own_banner_slots_total' => 1,
            'extra_ad_price' => 100,
            'banner_price' => 1000,
            'auto_restart_enabled' => true,
        ]);
        $this->owner = User::factory()->withFunds(10000)->createOne(['tariff_plan_id' => $this->plan->id]);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function promosThatStayCompleted(): array
    {
        return [
            'the option is off' => [['restart_after_finish_days' => 0]],
            'finished before the window' => [['available_till' => '2026-12-31 12:00:00']],
            'still active' => [['available_till' => '2027-01-03 12:00:01']],
            'waits for a moderator' => [['moderation_status' => PromoModerationStatus::PENDING]],
            'taken back to drafts' => [['moderation_status' => PromoModerationStatus::DRAFT]],
            'rejected' => [['moderation_status' => PromoModerationStatus::REJECTED]],
        ];
    }

    public function test_completed_promo_gets_a_new_free_term_without_a_moderator(): void
    {
        $promo = $this->createCompletedPromo(['show_on_home' => true, 'payment_required' => true, 'daily_cost' => 1000]);
        $this->travelTo('2027-01-03 12:03:00');

        $this->assertRunRestarts(1);

        $promo->refresh();
        $this->assertSame(PromoState::ACTIVE, $promo->state());
        $this->assertSame('2027-01-03 12:03:00', $promo->started_at?->toDateTimeString());
        $this->assertSame('2027-01-08 12:03:00', $promo->available_till?->toDateTimeString());
        $this->assertSame([5, true, 1], [$promo->placement_days, $promo->show_on_home, $promo->moderation_revision]);
        $this->assertFalse($promo->payment_required);
        $placement = $promo->placement()->sole();
        $this->assertSame([PromoPlacementStatus::SETTLED, PromoCostType::FIRST_FREE, 5, 0], [$placement->status, $placement->cost_type, $placement->days, $placement->money_amount]);
        $this->assertMoney($this->owner, balance: 10000, ledger: 10000);
        $this->assertContains($promo->id, array_column((array) $this->get(route('main'))->inertiaProps('promos'), 'id'));
    }

    public function test_repeated_run_at_the_same_moment_starts_nothing_twice(): void
    {
        $promo = $this->createCompletedPromo();

        $this->assertRunRestarts(1);
        $this->assertRunRestarts(0);

        $this->assertSame(1, PromoPlacement::query()->where('promo_id', $promo->id)->count());
        $this->assertSame('2027-01-08 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
    }

    public function test_promo_starts_again_after_every_term(): void
    {
        $promo = $this->createCompletedPromo();
        $this->assertRunRestarts(1);

        $this->travelTo('2027-01-08 12:00:00');
        $this->assertRunRestarts(1);

        $this->assertSame('2027-01-13 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
        $this->assertSame(2, PromoPlacement::query()->where('promo_id', $promo->id)->count());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('promosThatStayCompleted')]
    public function test_other_promos_do_not_start(array $attributes): void
    {
        $promo = $this->createCompletedPromo($attributes);

        $this->assertRunRestarts(0);

        $this->assertDatabaseCount('promo_placements', 0);
        $this->assertNull($promo->refresh()->restart_skip_reason);
    }

    /**
     * Nobody confirmed a price, so a paid placement is never made.
     */
    public function test_promo_without_a_free_place_stays_completed_and_tells_why(): void
    {
        $promo = $this->createCompletedPromo();
        $other = Promo::factory()->active()->createOne(['user_id' => $this->owner->id, 'show_on_home' => false, 'restart_after_finish_days' => 0]);

        $this->assertRunRestarts(0);

        $this->assertSkipped($promo, PromoRestartSkipReason::NO_FREE_PLACE);
        $this->assertMoney($this->owner, balance: 10000, ledger: 10000);
        /** @var list<array{id: int, restartNote: string|null}> $completed */
        $completed = $this->actingAs($this->owner)->get(route('profile', ['tab' => 'completed']))->assertOk()->inertiaProps('promos');
        $this->assertSame(
            [$promo->id => 'Автоперезапуска не было: по тарифу не нашлось бесплатного места для акции или её показа в баннере. Акцию можно запустить самостоятельно.'],
            array_column($completed, 'restartNote', 'id'),
        );

        // The place is free again, but the owner has already been told that the promo does not start by itself.
        $other->delete();
        $this->assertRunRestarts(0);
    }

    public function test_promo_does_not_leave_the_banner_to_start_again(): void
    {
        $this->plan->update(['ads_count' => 5]);
        $promo = $this->createCompletedPromo(['show_on_home' => true]);
        Promo::factory()->active()->create(['user_id' => $this->owner->id, 'show_on_home' => true, 'restart_after_finish_days' => 0]);

        $this->assertRunRestarts(0);

        $this->assertSkipped($promo, PromoRestartSkipReason::NO_FREE_PLACE);
    }

    public function test_one_free_place_goes_to_the_promo_that_finished_first(): void
    {
        $later = $this->createCompletedPromo();
        $earlier = $this->createCompletedPromo(['available_till' => '2027-01-03 11:00:00']);

        $this->assertRunRestarts(1);

        $this->assertSame(PromoState::ACTIVE, $earlier->refresh()->state());
        $this->assertSkipped($later, PromoRestartSkipReason::NO_FREE_PLACE);
    }

    public function test_plan_that_lost_the_option_does_not_restart(): void
    {
        $promo = $this->createCompletedPromo();
        $this->plan->update(['auto_restart_enabled' => false]);

        $this->assertRunRestarts(0);

        $this->assertSkipped($promo, PromoRestartSkipReason::NOT_IN_PLAN);
    }

    public function test_promo_completed_by_its_owner_does_not_come_back(): void
    {
        $promo = $this->createCompletedPromo(['available_till' => '2027-01-05 12:00:00']);

        $this->actingAs($this->owner)->post(route('promos.complete', $promo))->assertSessionHasNoErrors();
        $this->assertRunRestarts(0);

        $this->assertSkipped($promo, PromoRestartSkipReason::COMPLETED_BY_HAND);
    }

    public function test_end_set_in_the_admin_panel_decides_about_the_restart(): void
    {
        $promo = $this->createCompletedPromo(['available_till' => '2027-01-05 12:00:00']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->createOne()->assignRole('admin'));
        $setEnd = static fn (string $end) => Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['available_till' => $end])
            ->call('save')
            ->assertHasNoFormErrors();

        // The panel works in the time of Moscow, three hours ahead of the database.
        $setEnd('2027-01-03 14:00:00');
        $this->assertRunRestarts(0);
        $this->assertSkipped($promo, PromoRestartSkipReason::COMPLETED_BY_HAND);

        $setEnd('2027-01-03 16:00:00');
        $this->travelTo('2027-01-03 13:00:00');
        $this->assertRunRestarts(1);
    }

    /**
     * The option and the approval may come after the end that somebody has set by hand.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    #[TestWith([['restart_after_finish_days' => 0], ['restart_after_finish_days' => 5]])]
    #[TestWith([['moderation_status' => PromoModerationStatus::PENDING], ['moderation_status' => PromoModerationStatus::APPROVED]])]
    public function test_promo_ended_by_hand_does_not_come_back_after_a_later_change(array $before, array $after): void
    {
        $promo = $this->createCompletedPromo(['available_till' => '2027-01-05 12:00:00', ...$before])->refresh();

        SavePromoInPanelAction::run($promo, ['available_till' => '2027-01-03 12:00:00']);
        $this->assertNull($promo->restartSkipReason());
        $promo->forceFill($after)->save();
        $this->assertRunRestarts(0);

        $this->assertSkipped($promo, PromoRestartSkipReason::COMPLETED_BY_HAND);
        $this->assertSame(PromoRestartSkipReason::COMPLETED_BY_HAND, $promo->restartSkipReason());
    }

    /**
     * The owner launches the promo again, and the new placement may restart by itself.
     */
    public function test_new_placement_forgets_why_the_old_one_was_not_restarted(): void
    {
        $promo = $this->createCompletedPromo(['restart_skip_reason' => PromoRestartSkipReason::NOT_IN_PLAN]);

        $this->actingAs($this->owner)
            ->put(route('promos.update', $promo), [...$this->validInput(), 'duration_days' => 2, 'is_draft' => false])
            ->assertSessionHasNoErrors();
        ApprovePromoAction::run(new ApprovePromoData($promo->id, $this->createOwner()->id, revision: 2));
        $this->travelTo('2027-01-05 12:00:00');

        $this->assertRunRestarts(1);
        $this->assertNull($promo->refresh()->restart_skip_reason);
    }

    public function test_copy_has_neither_the_options_nor_their_results(): void
    {
        $promo = $this->createCompletedPromo([
            'raise_on_top_hours' => 6,
            'raised_at' => '2027-01-02 12:00:00',
            'restart_skip_reason' => PromoRestartSkipReason::NO_FREE_PLACE,
        ]);

        $this->actingAs($this->owner)->post(route('promos.duplicate', $promo))->assertSessionHasNoErrors();

        $copy = $this->owner->draftPromos()->sole();
        $this->assertSame([0, null, 0, null], [$copy->raise_on_top_hours, $copy->raised_at, $copy->restart_after_finish_days, $copy->restart_skip_reason]);
    }

    public function test_failure_of_one_promo_is_reported_and_does_not_stop_the_others(): void
    {
        Exceptions::fake();
        $broken = $this->createCompletedPromo(['available_till' => '2027-01-03 11:00:00']);
        $promo = $this->createCompletedPromo();
        PromoPlacement::creating(static fn (PromoPlacement $placement) => $placement->promo_id === $broken->id
            ? throw new RuntimeException('Synthetic failure')
            : true);

        $this->assertRunRestarts(1);

        Exceptions::assertReported(RuntimeException::class);
        $this->assertSame(PromoState::ACTIVE, $promo->refresh()->state());
        $this->assertSame(PromoState::COMPLETED, $broken->refresh()->state());
        $this->assertDatabaseCount('promo_placements', 1);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createCompletedPromo(array $attributes = []): Promo
    {
        return Promo::factory()->completed()->createOne([
            'user_id' => $this->owner->id,
            'started_at' => '2026-12-27 12:00:00',
            'available_till' => '2027-01-03 12:00:00',
            'placement_days' => 7,
            'restart_after_finish_days' => 5,
            ...$attributes,
        ]);
    }

    private function assertRunRestarts(int $promos): void
    {
        $this->assertSame(0, Artisan::call('promo:restart'));
        $this->assertSame("Перезапущено акций: {$promos}", mb_trim(Artisan::output()));
    }

    private function assertSkipped(Promo $promo, PromoRestartSkipReason $reason): void
    {
        $promo->refresh();
        $this->assertSame($reason, $promo->restart_skip_reason);
        $this->assertSame(PromoState::COMPLETED, $promo->state());
        $this->assertNull($promo->placement_id);
    }
}
