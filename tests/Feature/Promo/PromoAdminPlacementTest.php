<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\Promo\PromoPlacementStatus;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

/**
 * An administrator cannot leave a reserve without its promo or change what it was made for.
 */
class PromoAdminPlacementTest extends PromoDatabaseTestCase
{
    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        /** @var User $owner */
        $owner = User::factory()->withFunds(10000)->create(['bonus_balance' => 20]);
        $this->owner = $owner;
        $this->actingAs($this->createOwner()->assignRole(Role::findOrCreate('super-admin', 'web')));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function changesOfReservedTerms(): array
    {
        return [
            'days' => [['placement_days' => 30]],
            'start' => [['started_at' => '2027-01-01 12:00:00']],
            'banner' => [['show_on_home' => true]],
        ];
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function waysToDelete(): array
    {
        return ['on the page of the promo' => [false], 'in the list' => [true]];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('changesOfReservedTerms')]
    public function test_reserved_terms_cannot_be_changed(array $changes): void
    {
        $promo = $this->createReservedPromo();

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm($changes)
            ->call('save')
            ->assertHasFormErrors([array_key_first($changes)]);

        $this->assertSame(
            [7, null, false],
            [$promo->refresh()->placement_days, $promo->started_at, $promo->show_on_home],
        );
    }

    public function test_reserved_promo_cannot_get_another_owner(): void
    {
        $promo = $this->createReservedPromo();

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['user_id' => $this->createOwner()->id])
            ->call('save')
            ->assertHasFormErrors(['user_id']);

        $this->assertSame($this->owner->id, $promo->refresh()->user_id);
    }

    public function test_other_fields_of_a_reserved_promo_can_be_changed(): void
    {
        $promo = $this->createReservedPromo();

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['name' => 'Исправленное название'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Исправленное название', $promo->refresh()->name);
        $this->assertSame(7000, $this->owner->refresh()->reservedBalance()->toCents());
    }

    /**
     * Without the start, the owner would pay for the same term once more.
     */
    #[TestWith(['draft'])]
    #[TestWith(['rejected'])]
    #[TestWith(['pending'])]
    public function test_start_of_a_paid_placement_cannot_be_cleared(string $status): void
    {
        $promo = $this->createReservedPromo();
        PromoPlacement::query()->whereBelongsTo($promo)->update(['status' => PromoPlacementStatus::SETTLED]);
        $promo->forceFill([
            'moderation_status' => $status,
            'started_at' => '2027-01-01 12:00:00',
            'available_till' => '2027-01-08 12:00:00',
        ])->save();

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['started_at' => null])
            ->call('save')
            ->assertHasFormErrors(['started_at' => 'required']);

        $this->assertTrue($promo->refresh()->hasFixedPlacement());
    }

    #[DataProvider('waysToDelete')]
    public function test_deletion_gives_the_reserve_back(bool $inBulk): void
    {
        $promo = $this->createReservedPromo();

        if ($inBulk) {
            Livewire::test(ListPromos::class)
                ->selectTableRecords([$promo->id])
                ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());
        } else {
            Livewire::test(EditPromo::class, ['record' => $promo->id])->callAction(DeleteAction::class);
        }

        $this->assertNull($promo->fresh());
        $this->owner->refresh();
        $this->assertSame([0, 0], [$this->owner->reservedBalance()->toCents(), $this->owner->reservedBonuses()]);
        $this->assertSame(PromoPlacementStatus::RELEASED, PromoPlacement::query()->sole()->status);
    }

    public function test_reserve_is_shown_with_the_balance(): void
    {
        $this->createReservedPromo();

        Livewire::test(EditUser::class, ['record' => $this->owner->id])
            ->assertSee("70,00\u{A0}₽ и 5 бонусов");
    }

    public function test_bonuses_cannot_be_set_below_the_reserve(): void
    {
        $this->createReservedPromo();

        Livewire::test(EditUser::class, ['record' => $this->owner->id])
            ->fillForm(['bonus_balance' => 4])
            ->call('save')
            ->assertHasFormErrors(['bonus_balance'])
            ->assertSee('Нельзя оставить меньше бонусов, чем зарезервировано за размещение акций: 5.');

        $this->assertSame(20, $this->owner->refresh()->bonus_balance);
    }

    public function test_compensation_tells_about_the_bonuses(): void
    {
        $promo = $this->createReservedPromo();
        $payment = Payment::query()->whereBelongsTo($this->owner)->sole();
        PromoPlacement::query()->whereBelongsTo($promo)->update(['status' => PromoPlacementStatus::SETTLED, 'payment_id' => $payment->id]);

        Livewire::test(ListPayments::class)
            ->mountAction(TestAction::make('compensate')->table($payment))
            ->assertMountedActionModalSee('Вместе с деньгами вернутся бонусы, потраченные на это размещение: 5.');
    }

    private function createReservedPromo(): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create(['user_id' => $this->owner->id, 'daily_cost' => 1000, 'payment_required' => true]);
        $placement = PromoPlacement::factory()->createOne(['promo_id' => $promo->id, 'bonus_amount' => 5]);
        $promo->placement()->associate($placement)->save();
        $this->owner->forceFill(['reserved_balance' => 7000, 'reserved_bonuses' => 5])->save();

        return $promo;
    }
}
