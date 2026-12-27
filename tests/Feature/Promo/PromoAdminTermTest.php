<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Actions\Promo\CompletePromoAction;
use App\Data\ApprovePromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoPlacementStatus;
use App\Enums\PromoType as PromoTypeEnum;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\User;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;

class PromoAdminTermTest extends PromoDatabaseTestCase
{
    use AssertsMoney;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    public function test_administrator_gives_the_days_that_an_old_request_lacks(): void
    {
        $promo = $this->createPromo('pending', ['placement_days' => null, 'available_till' => '2027-01-20 23:59:59']);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->assertFormSet(['placement_days' => null])
            ->fillForm(['placement_days' => 14])
            ->call('save')
            ->assertHasNoFormErrors();

        ApprovePromoAction::run(new ApprovePromoData($promo->id, $promo->user_id, revision: 1));
        $this->assertSame('2027-01-17 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
    }

    #[TestWith([14])]
    #[TestWith([null])]
    public function test_administrator_creates_a_promo_with_or_without_days(?int $days): void
    {
        Livewire::test(CreatePromo::class)
            ->fillForm([
                'name' => 'Скидка',
                'user_id' => $this->createOwner()->id,
                'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
                'description' => 'Описание',
                'extra_conditions' => 'Условия',
                'available_till' => '2027-01-31 12:00:00',
                'placement_days' => $days,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($days, Promo::query()->sole()->placement_days);
    }

    /**
     * The admin panel of the previous release let an administrator clear the start of an approved promo.
     */
    public function test_approved_promo_without_a_start_waits_for_it(): void
    {
        $promo = $this->createPromo('active', ['started_at' => null]);

        Livewire::test(ListPromos::class)->assertTableColumnStateSet('state', 'Ждёт начала', $promo);
        $this->get(route('promo.show', $promo))->assertNotFound();
        $this->assertSame([0, 0, 0], [Promo::query()->active()->count(), Promo::query()->placed()->count(), Promo::query()->completed()->count()]);
    }

    /**
     * Saving moves "updated_at", from which the days of an old request are counted.
     */
    public function test_saving_other_fields_keeps_the_days_of_an_old_request(): void
    {
        $promo = $this->createPromo('pending', [
            'placement_days' => null,
            'created_at' => '2026-12-31 08:30:00',
            'updated_at' => '2027-01-01 12:00:00',
            'available_till' => '2027-01-08 12:00:00',
        ]);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->assertFormSet(['placement_days' => 7])
            ->fillForm(['name' => 'Новое название'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Новое название', $promo->refresh()->name);
        $this->assertSame(7, $promo->placementDays());
    }

    public function test_form_opened_before_an_approval_does_not_bring_back_the_old_term(): void
    {
        $promo = $this->createPromo('pending', ['available_till' => '2027-01-05 12:00:00']);
        $page = Livewire::test(EditPromo::class, ['record' => $promo->getKey()]);
        ApprovePromoAction::run(new ApprovePromoData($promo->id, $promo->user_id, revision: 1));

        $page->fillForm(['name' => 'Новое название'])->call('save')->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertSame('Новое название', $promo->name);
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->moderation_status);
        $this->assertSame('2027-01-03 12:00:00', $promo->started_at?->toDateTimeString());
        $this->assertSame('2027-01-10 12:00:00', $promo->available_till?->toDateTimeString());
        $this->assertNotNull($promo->approved_at);
    }

    public function test_term_changed_by_someone_else_has_to_be_checked_before_the_next_change(): void
    {
        $promo = $this->createPromo('active', ['available_till' => '2027-01-09 12:00:00']);
        $page = Livewire::test(EditPromo::class, ['record' => $promo->getKey()]);
        CompletePromoAction::run($promo);

        $page->fillForm(['name' => 'Новое название', 'available_till' => '2027-01-20 12:00:00'])
            ->call('save')
            ->assertHasFormErrors(['available_till'])
            ->assertFormSet(['available_till' => '2027-01-03 12:00:00']);
        $this->assertSame('2027-01-03 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
        $this->assertNotSame('Новое название', $promo->name);

        // The form is in the time of Moscow, the database is in UTC.
        $page->fillForm(['available_till' => '2027-01-20 15:00:00'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('2027-01-20 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
    }

    public function test_same_page_can_change_the_term_twice(): void
    {
        $promo = $this->createPromo('active');
        $page = Livewire::test(EditPromo::class, ['record' => $promo->getKey()]);

        foreach (['2027-01-15', '2027-01-16'] as $day) {
            $page->fillForm(['available_till' => "{$day} 15:00:00"])->call('save')->assertHasNoFormErrors();
            $this->assertSame("{$day} 12:00:00", $promo->refresh()->available_till?->toDateTimeString());
        }
    }

    public function test_saving_without_changes_keeps_the_term_and_the_hours(): void
    {
        $promo = $this->createPromo('active', ['daily_start_time' => '09:30', 'daily_end_time' => '18:45']);
        $before = [$promo->started_at?->toDateTimeString(), $promo->available_till?->toDateTimeString()];
        $page = Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->assertSchemaStateSet(['daily_start_time' => '09:30', 'daily_end_time' => '18:45'])
            ->assertSet('data.started_at', $promo->started_at?->setTimezone('Europe/Moscow')->toDateTimeString());

        foreach ([1, 2] as $_) {
            $page->call('save')->assertHasNoFormErrors();
            $promo->refresh();
            $this->assertSame($before, [$promo->started_at?->toDateTimeString(), $promo->available_till?->toDateTimeString()]);
            $this->assertTrue($promo->schedule()->hasSameHours('09:30', '18:45'));
        }
    }

    public function test_other_days_of_a_running_promo_move_its_end_from_the_start(): void
    {
        $promo = $this->createPromo('active', ['started_at' => '2027-01-01 08:30:00', 'available_till' => '2027-01-08 08:30:00', 'placement_days' => 7]);
        $page = Livewire::test(EditPromo::class, ['record' => $promo->getKey()]);

        $page->fillForm(['placement_days' => 10])->call('save')
            ->assertHasNoFormErrors()
            ->assertFormSet(['available_till' => '2027-01-11 08:30:00']);

        $this->assertTerm($promo, 10, '2027-01-01 08:30:00', '2027-01-11 08:30:00');

        $page->fillForm(['placement_days' => 3])->call('save')->assertHasNoFormErrors();

        $this->assertTerm($promo, 3, '2027-01-01 08:30:00', '2027-01-04 08:30:00');
    }

    public function test_end_set_together_with_the_days_is_kept(): void
    {
        $promo = $this->createPromo('active', ['started_at' => '2027-01-01 08:30:00', 'available_till' => '2027-01-08 08:30:00', 'placement_days' => 7]);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            // The form is in the time of Moscow, the database is in UTC.
            ->fillForm(['placement_days' => 10, 'available_till' => '2027-01-20 13:00:00'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTerm($promo, 10, '2027-01-01 08:30:00', '2027-01-20 10:00:00');
    }

    public function test_days_are_counted_from_the_start_set_together_with_them(): void
    {
        $promo = $this->createPromo('scheduled');

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            // The form is in the time of Moscow, the database is in UTC.
            ->fillForm(['placement_days' => 5, 'started_at' => '2027-01-06 12:00:00'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTerm($promo, 5, '2027-01-06 09:00:00', '2027-01-11 09:00:00');
    }

    public function test_days_that_put_the_end_in_the_past_are_refused(): void
    {
        $promo = $this->createPromo('active', ['started_at' => '2027-01-01 12:00:00', 'available_till' => '2027-01-08 12:00:00', 'placement_days' => 7]);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['name' => 'Новое название', 'placement_days' => 2])
            ->call('save')
            // The field is on another tab, the page opens it by this event.
            ->assertDispatched('form-validation-error')
            ->assertHasFormErrors(['placement_days' => 'С таким сроком акция закончилась бы 03.01.2027. Укажите больше дней или измените дату «Доступно до».']);

        $this->assertTerm($promo, 7, '2027-01-01 12:00:00', '2027-01-08 12:00:00');
        $this->assertNotSame('Новое название', $promo->name);
    }

    /**
     * It does not come back to the site because of the days, only a new end brings it back.
     */
    #[TestWith([3])]
    #[TestWith([20])]
    public function test_other_days_of_a_completed_promo_keep_its_end(int $days): void
    {
        $promo = $this->createPromo('active', ['started_at' => '2026-12-28 12:00:00', 'available_till' => '2026-12-31 12:00:00', 'placement_days' => 7]);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['placement_days' => $days])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTerm($promo, $days, '2026-12-28 12:00:00', '2026-12-31 12:00:00');
    }

    public function test_days_are_not_counted_from_a_start_removed_together_with_them(): void
    {
        $promo = $this->createPromo('pending', ['started_at' => '2027-01-01 12:00:00', 'available_till' => '2027-01-08 12:00:00', 'placement_days' => 7]);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['placement_days' => 10, 'started_at' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertNull($promo->started_at);
        $this->assertSame([10, '2027-01-08 12:00:00'], [$promo->placement_days, $promo->available_till?->toDateTimeString()]);
    }

    public function test_other_days_of_a_paid_running_promo_move_no_money(): void
    {
        $owner = User::factory()->withFunds(10000)->createOne();
        $placement = PromoPlacement::factory()->createOne(['user_id' => $owner->id, 'status' => PromoPlacementStatus::SETTLED, 'money_amount' => 2100, 'days' => 7]);
        $promo = $this->createPromo('active', ['user_id' => $owner->id, 'placement_id' => $placement->id, 'started_at' => '2027-01-01 12:00:00', 'available_till' => '2027-01-08 12:00:00', 'placement_days' => 7]);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['placement_days' => 14])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTerm($promo, 14, '2027-01-01 12:00:00', '2027-01-15 12:00:00');
        $this->assertMoney($owner, balance: 10000, ledger: 10000);
        $this->assertSame(0, $owner->reservedBalance()->toCents());
        $this->assertSame([2100, 7], [$placement->refresh()->money_amount, $placement->days]);
    }

    public function test_approved_promo_needs_a_start_before_its_end(): void
    {
        $promo = $this->createPromo('active');

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['started_at' => null])
            ->call('save')
            ->assertHasFormErrors(['started_at' => 'required'])
            ->fillForm(['started_at' => '2027-01-10 12:00:00', 'available_till' => '2027-01-09 12:00:00'])
            ->call('save')
            ->assertHasFormErrors(['available_till']);
    }

    public function test_list_shows_what_the_promo_is_now(): void
    {
        $promos = array_map($this->createPromo(...), ['pending', 'scheduled', 'active', 'completed']);

        $list = Livewire::test(ListPromos::class);

        foreach (['На модерации', 'Ждёт начала', 'Действует', 'Завершена'] as $index => $label) {
            $list->assertTableColumnStateSet('state', $label, $promos[$index]);
        }
    }

    private function assertTerm(Promo $promo, int $days, string $start, string $end): void
    {
        $promo->refresh();

        $this->assertSame(
            ['days' => $days, 'start' => $start, 'end' => $end],
            ['days' => $promo->placement_days, 'start' => $promo->started_at?->toDateTimeString(), 'end' => $promo->available_till?->toDateTimeString()],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPromo(string $state, array $attributes = []): Promo
    {
        /** @var Promo */
        return Promo::factory()->{$state}()->create(['promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id, ...$attributes]);
    }
}
