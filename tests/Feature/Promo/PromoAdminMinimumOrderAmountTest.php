<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Models\Promo;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

class PromoAdminMinimumOrderAmountTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{int|null}>
     */
    public static function storedKopecks(): array
    {
        return [
            '500 roubles' => [50000],
            'zero' => [0],
            'not set' => [null],
        ];
    }

    #[DataProvider('storedKopecks')]
    public function test_saving_a_promo_in_the_admin_panel_keeps_the_amount(?int $kopecks): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        /** @var Promo $promo */
        $promo = Promo::factory()->create([
            'days_availability' => ['md'],
            'sales_order_from' => $kopecks === null ? null : MoneyValueObject::fromCents($kopecks),
        ]);

        Livewire::actingAs($admin)
            ->test(EditPromo::class, ['record' => $promo->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'sales_order_from' => $kopecks]);
    }
}
