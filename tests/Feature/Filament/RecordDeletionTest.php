<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Exceptions\RecordDeletionException;
use App\Filament\Resources\Addresses\Pages\EditAddress;
use App\Filament\Resources\Addresses\Pages\ListAddresses;
use App\Filament\Resources\AdvCampaigns\Pages\EditAdvCampaign;
use App\Filament\Resources\AdvCampaigns\Pages\ListAdvCampaigns;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Cities\Pages\EditCity;
use App\Filament\Resources\Organisations\Pages\EditOrganisation;
use App\Filament\Resources\Organisations\Pages\ListOrganisations;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\TariffPlans\Pages\EditTariffPlan;
use App\Models\Address;
use App\Models\AdvCampaign;
use App\Models\Category;
use App\Models\City;
use App\Models\Organisation;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;
use Tests\ReadsPanelNotifications;
use Closure;
use Throwable;

class RecordDeletionTest extends PromoDatabaseTestCase
{
    use CreatesActors;
    use ReadsPanelNotifications;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->createActor('a super admin'));
    }

    /**
     * @return array<string, array{class-string<Model>, class-string<EditRecord>, class-string<ListRecords>, string}>
     */
    public static function recordsInUse(): array
    {
        return [
            'an organisation with promos' => [Organisation::class, EditOrganisation::class, ListOrganisations::class, 'акции: 1'],
            'an address of an organisation' => [Address::class, EditAddress::class, ListAddresses::class, 'организации: 1'],
            'a campaign with promos' => [AdvCampaign::class, EditAdvCampaign::class, ListAdvCampaigns::class, 'акции: 1'],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  class-string<EditRecord>  $editPage
     * @param  class-string<ListRecords>  $listPage
     */
    #[DataProvider('recordsInUse')]
    public function test_record_in_use_stays_and_the_reason_is_shown(string $model, string $editPage, string $listPage, string $reason): void
    {
        $used = $this->createUsed($model);
        $free = Factory::factoryForModel($model)->createOne();

        Livewire::test($editPage, ['record' => $used->getKey()])
            ->callAction(DeleteAction::class)
            ->assertNotified('Запись не удалена');
        $this->assertModelExists($used);

        Livewire::test($listPage)
            ->selectTableRecords([$used->getKey(), $free->getKey()])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());
        $this->assertNotificationSays("Запись используется ({$reason})");
        $this->assertModelExists($used);
        $this->assertModelMissing($free);
    }

    public function test_plan_with_users_and_the_base_plan_stay(): void
    {
        $used = TariffPlan::factory()->createOne(['slug' => 'synthetic']);
        $user = User::factory()->createOne(['tariff_plan_id' => $used->id]);
        $base = TariffPlan::factory()->createOne(['slug' => TariffPlan::FREE_SLUG]);

        foreach ([$used, $base] as $plan) {
            Livewire::test(EditTariffPlan::class, ['record' => $plan->id])
                ->callAction(DeleteAction::class)
                ->assertNotified('Запись не удалена');
            $this->assertModelExists($plan);
        }

        $this->assertSame($used->id, $user->refresh()->tariff_plan_id);
    }

    public function test_deletion_tells_beforehand_what_it_takes_away_from_promos(): void
    {
        $parent = Category::query()->create(['name' => 'Еда']);
        $child = Category::query()->create(['name' => 'Пицца', 'parent_id' => $parent->id]);
        /** @var City $city */
        $city = City::factory()->create();
        /** @var Promo $promo */
        $promo = Promo::factory()->create();
        $promo->categories()->attach($child);
        $promo->cities()->attach($city);

        Livewire::test(EditCategory::class, ['record' => $parent->id])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee(['Удалятся и подкатегории: 1.', 'Категория исчезнет из акций: 1.']);
        Livewire::test(EditCity::class, ['record' => $city->id])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee('Город исчезнет из акций: 1.')
            ->callMountedAction();

        $this->assertModelMissing($city);
        $this->assertModelExists($promo);
    }

    public function test_system_role_keeps_its_name_and_cannot_be_deleted(): void
    {
        $role = Role::findByName('moderator');

        Livewire::test(EditRole::class, ['record' => $role->id])
            ->assertActionHidden(DeleteAction::class)
            ->fillForm(['name' => 'renamed'])
            ->call('save')
            ->assertHasNoFormErrors();
        Livewire::test(ListRoles::class)
            ->selectTableRecords([$role->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertSame('moderator', $role->fresh()?->name);
    }

    public function test_code_cannot_rename_or_delete_system_roles_and_permissions(): void
    {
        foreach ([Role::query()->where('name', 'admin')->sole(), Permission::query()->where('name', 'access admin')->sole()] as $record) {
            $this->assertRefused(LogicException::class, static fn (): bool => $record->update(['name' => 'renamed']));
            $this->assertRefused(RecordDeletionException::class, static fn (): ?bool => $record->refresh()->delete());
            $this->assertModelExists($record);
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function createUsed(string $model): Model
    {
        $record = Factory::factoryForModel($model)->createOne();

        match ($model) {
            Address::class => Organisation::factory()->create(['address_id' => $record->getKey()]),
            Organisation::class => Promo::factory()->create(['organisation_id' => $record->getKey()]),
            default => Promo::factory()->create(['adv_campaign_id' => $record->getKey()]),
        };

        return $record;
    }

    /**
     * @param  class-string<Throwable>  $exception
     * @param  Closure(): ?bool  $change
     */
    private function assertRefused(string $exception, Closure $change): void
    {
        try {
            $change();
            $this->fail('The change is accepted.');
        } catch (Throwable $e) {
            $this->assertInstanceOf($exception, $e);
        }
    }
}
