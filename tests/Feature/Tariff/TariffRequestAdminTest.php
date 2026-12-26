<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Enums\TariffRequestStatus;
use App\Filament\Resources\TariffPromoCodes\Pages\CreateTariffPromoCode;
use App\Filament\Resources\TariffRequests\Pages\ListTariffRequests;
use App\Filament\Resources\TariffRequests\TariffRequestResource;
use App\Models\TariffPlan;
use App\Models\TariffPromoCode;
use App\Models\TariffRequest;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TariffRequestAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private TariffRequest $request;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        /** @var User $admin */
        $admin = User::factory()->create();
        $this->admin = $admin->assignRole('admin');
        $this->request = TariffRequest::factory()->createOne();
        $this->actingAs($this->admin);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidCodes(): array
    {
        return [
            'lower case' => [['code' => 'sale'], 'code'],
            'taken' => [['code' => 'TAKEN'], 'code'],
            'no discount' => [['discount_percent' => 0], 'discount_percent'],
            'more than the price' => [['discount_percent' => 101], 'discount_percent'],
            'ends before it starts' => [['starts_at' => '2027-02-01 00:00:00', 'ends_at' => '2027-01-31 00:00:00'], 'ends_at'],
            'no plans' => [['plans' => []], 'plans'],
            'no uses' => [['max_uses' => 0], 'max_uses'],
        ];
    }

    public function test_connection_gives_the_plan_and_keeps_who_did_it(): void
    {
        Livewire::test(ListTariffRequests::class)
            ->callAction(TestAction::make('connect')->table($this->request))
            ->assertNotified('Тариф подключён');

        $this->assertSame($this->request->tariff_plan_id, $this->request->user()->sole()->tariff_plan_id);
        $this->assertDatabaseHas('tariff_requests', [
            'id' => $this->request->id,
            'status' => 'connected',
            'processed_by' => $this->admin->id,
            'processed_at' => '2027-01-03 12:00:00',
        ]);
    }

    public function test_rejection_needs_a_reason_and_returns_the_code(): void
    {
        $code = TariffPromoCode::factory()->createOne(['max_uses' => 1]);
        $this->request->update(['tariff_promo_code_id' => $code->id]);
        $reject = TestAction::make('reject')->table($this->request);

        Livewire::test(ListTariffRequests::class)
            ->callAction($reject, ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);
        Livewire::test(ListTariffRequests::class)
            ->callAction($reject, ['reason' => 'Оплата не поступила'])
            ->assertNotified('Заявка отклонена');

        $this->assertNull($this->request->user()->sole()->tariff_plan_id);
        $this->assertSame('Оплата не поступила', $this->request->refresh()->rejection_reason);
        $this->assertSame(0, $code->uses()->count());
    }

    /**
     * The list was opened before the user withdrew the request.
     */
    public function test_request_processed_meanwhile_is_not_connected(): void
    {
        $page = Livewire::test(ListTariffRequests::class)->mountAction(TestAction::make('connect')->table($this->request));
        $this->request->update(['status' => TariffRequestStatus::CANCELLED]);

        $page->callMountedAction();

        $this->assertNull($this->request->user()->sole()->tariff_plan_id);
        $this->assertSame(TariffRequestStatus::CANCELLED, $this->request->refresh()->status);
    }

    public function test_request_for_a_deleted_plan_can_only_be_rejected(): void
    {
        TariffPlan::query()->whereKey($this->request->tariff_plan_id)->sole()->delete();

        Livewire::test(ListTariffRequests::class)
            ->callAction(TestAction::make('connect')->table($this->request))
            ->assertNotified('Тариф не подключён');

        $this->assertTrue($this->request->refresh()->isPending());
    }

    public function test_menu_counts_the_requests_that_wait(): void
    {
        TariffRequest::factory()->create(['status' => TariffRequestStatus::CONNECTED]);
        $this->assertSame('1', TariffRequestResource::getNavigationBadge());

        $this->request->update(['status' => TariffRequestStatus::REJECTED]);
        $this->assertNull(TariffRequestResource::getNavigationBadge());
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidCodes')]
    public function test_code_with_impossible_terms_is_not_saved(array $input, string $field): void
    {
        TariffPromoCode::factory()->create(['code' => 'TAKEN']);

        Livewire::test(CreateTariffPromoCode::class)
            ->fillForm(['code' => 'SALE', 'discount_percent' => 20, 'plans' => [$this->request->tariff_plan_id], ...$input])
            ->call('create')
            ->assertHasFormErrors([$field]);

        $this->assertDatabaseCount('tariff_promo_codes', 1);
    }
}
