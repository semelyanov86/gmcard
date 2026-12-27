<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Actions\Promo\CompletePromoAction;
use App\Data\ApprovePromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\PromoType as PromoTypeEnum;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Promo;
use App\Models\User;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

class PromoAdminTermTest extends PromoDatabaseTestCase
{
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

        Livewire::test(ListPromos::class)->assertTableColumnStateSet('moderation_status', 'Ждёт начала', $promo);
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
            $list->assertTableColumnStateSet('moderation_status', $label, $promos[$index]);
        }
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
