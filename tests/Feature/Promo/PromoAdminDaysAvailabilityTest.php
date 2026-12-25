<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Promo;
use App\Models\User;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

class PromoAdminDaysAvailabilityTest extends PromoDatabaseTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    /**
     * @return array<string, array{list<string>|null, list<string>}>
     */
    public static function storedDays(): array
    {
        return [
            'codes' => [['md', 'tu'], ['md', 'tu']],
            'legacy labels' => [['пн', 'вс'], ['md', 'sn']],
            'not set' => [null, []],
        ];
    }

    /**
     * @param  list<string>|null  $storedDays
     * @param  list<string>  $expectedDays
     */
    #[DataProvider('storedDays')]
    public function test_promo_can_be_saved_with_stored_days(?array $storedDays, array $expectedDays): void
    {
        $promo = $this->createPromo($storedDays);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->assertFormSet(['days_availability' => $expectedDays])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($expectedDays, $promo->refresh()->days_availability);
    }

    public function test_days_can_be_changed(): void
    {
        $promo = $this->createPromo(['md', 'tu']);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['days_availability' => ['su', 'sn']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['su', 'sn'], $promo->refresh()->days_availability);
    }

    public function test_unknown_day_is_rejected(): void
    {
        $promo = $this->createPromo(['md']);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['days_availability' => ['holiday']])
            ->call('save')
            ->assertHasFormErrors(['days_availability.0']);

        $this->assertSame(['md'], $promo->refresh()->days_availability);
    }

    public function test_table_shows_day_labels(): void
    {
        $this->createPromo(['md', 'sn']);

        Livewire::test(ListPromos::class)
            ->assertSeeText('пн, вс');
    }

    /**
     * @param  list<string>|null  $days
     */
    private function createPromo(?array $days): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create([
            'days_availability' => $days,
            'smm_links' => null,
            'amount' => 100,
            'sales_order_from' => 0,
            'free_delivery_from' => 0,
        ]);

        return $promo;
    }
}
