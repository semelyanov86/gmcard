<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Models\Menu;
use App\Enums\MenuType;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\CreateAction;
use App\Enums\PromoType;
use App\Filament\Resources\Addresses\AddressResource;
use App\Filament\Resources\AdvCampaigns\AdvCampaignResource;
use App\Filament\Resources\Bonuses\BonusResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Cities\CityResource;
use App\Filament\Resources\Cities\Pages\ListCities;
use App\Filament\Resources\CrmSyncs\CrmSyncResource;
use App\Filament\Resources\DiscountFilterOptions\DiscountFilterOptionResource;
use App\Filament\Resources\HelpPosts\HelpPostResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Organisations\OrganisationResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\PlanFeatures\PlanFeatureResource;
use App\Filament\Resources\PromoActionButtons\PromoActionButtonResource;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\PromoTypes\PromoTypeResource;
use App\Filament\Resources\PromoUsages\PromoUsageResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Filament\Resources\TariffPlans\TariffPlanResource;
use App\Filament\Resources\TariffPromoCodes\TariffPromoCodeResource;
use App\Filament\Resources\TariffRequests\TariffRequestResource;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\AdvCampaign;
use App\Models\City;
use App\Models\Organisation;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\TariffPromoCode;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

/**
 * Who opens which section of the admin panel. A new section has to be added here on purpose.
 */
class PanelAccessTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    /** @var array<class-string<resource>, list<string>> */
    private const array SECTIONS = [
        AddressResource::class => self::PANEL_MODERATORS,
        CategoryResource::class => self::PANEL_MODERATORS,
        CityResource::class => self::PANEL_MODERATORS,
        HelpPostResource::class => self::PANEL_MODERATORS,
        MenuResource::class => self::PANEL_MODERATORS,
        OrganisationResource::class => self::PANEL_MODERATORS,
        PromoActionButtonResource::class => self::PANEL_MODERATORS,
        PromoResource::class => self::PANEL_MODERATORS,
        PromoTypeResource::class => self::PANEL_MODERATORS,
        AdvCampaignResource::class => self::ADMINISTRATORS,
        BonusResource::class => self::ADMINISTRATORS,
        CrmSyncResource::class => self::ADMINISTRATORS,
        DiscountFilterOptionResource::class => self::ADMINISTRATORS,
        PaymentResource::class => self::ADMINISTRATORS,
        PlanFeatureResource::class => self::ADMINISTRATORS,
        PromoUsageResource::class => self::ADMINISTRATORS,
        SubscriptionResource::class => self::ADMINISTRATORS,
        TariffPlanResource::class => self::ADMINISTRATORS,
        TariffPromoCodeResource::class => self::ADMINISTRATORS,
        TariffRequestResource::class => self::ADMINISTRATORS,
        UserResource::class => self::ADMINISTRATORS,
        PermissionResource::class => self::SUPER_ADMINS,
        RoleResource::class => self::SUPER_ADMINS,
    ];

    /**
     * @return array<string, array{class-string<resource>, string, string|int}>
     */
    public static function editedFields(): array
    {
        return [
            'addresses' => [AddressResource::class, 'name', 'Новое значение'],
            'categories' => [CategoryResource::class, 'name', 'Новое значение'],
            'cities' => [CityResource::class, 'name', 'Новое значение'],
            'help' => [HelpPostResource::class, 'title', 'Новое значение'],
            'menus' => [MenuResource::class, 'label', 'Новое значение'],
            'organisations' => [OrganisationResource::class, 'name', 'Новое значение'],
            'promo buttons' => [PromoActionButtonResource::class, 'title', 'Новое значение'],
            'promos' => [PromoResource::class, 'name', 'Новое значение'],
            'promo types' => [PromoTypeResource::class, 'name', 'Новое значение'],
            'campaigns' => [AdvCampaignResource::class, 'name', 'Новое значение'],
            'bonuses' => [BonusResource::class, 'code', 4321],
            'discount thresholds' => [DiscountFilterOptionResource::class, 'min_percent', 77],
            'plan features' => [PlanFeatureResource::class, 'display_name', 'Новое значение'],
            'used promos' => [PromoUsageResource::class, 'ip', '203.0.113.7'],
            'subscriptions' => [SubscriptionResource::class, 'periodicity', 'Новое значение'],
            'tariffs' => [TariffPlanResource::class, 'name', 'Новое значение'],
            'promo codes of tariffs' => [TariffPromoCodeResource::class, 'code', 'NEW-CODE'],
            'users' => [UserResource::class, 'name', 'Новое значение'],
            'permissions' => [PermissionResource::class, 'name', 'new permission'],
            'roles' => [RoleResource::class, 'name', 'new role'],
        ];
    }

    public function test_every_section_has_its_audience(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(self::SECTIONS), array_values(Filament::getPanel('admin')?->getResources() ?? []));
    }

    #[DataProvider('everyActor')]
    public function test_actor_opens_only_the_allowed_sections(string $actor): void
    {
        $user = $this->createActor($actor);
        $mayEnter = ! in_array($actor, ['a user', 'a user without roles', 'a user who may moderate only on the site'], true);
        $this->actingAs($user)->get('/admin')->assertStatus($mayEnter ? 200 : 403);

        foreach (self::SECTIONS as $resource => $audience) {
            $record = $this->createRecord($resource);
            $isAllowed = in_array($actor, $audience, true);

            foreach (array_keys($resource::getPages()) as $page) {
                $url = $resource::getUrl($page, $page === 'edit' ? ['record' => $record] : []);
                $this->get($url)->assertStatus($isAllowed ? 200 : 403);
            }

            if (! $mayEnter) {
                continue;
            }

            $mayDelete = $isAllowed && ! in_array($resource, [CrmSyncResource::class, PaymentResource::class, TariffRequestResource::class], true);
            $this->assertSame($mayDelete, $resource::canDelete($record), "{$resource} delete");
            $this->assertSame($mayDelete, $resource::canDeleteAny(), "{$resource} bulk delete");
        }
    }

    /**
     * A field that a model does not accept is an error, so a form that asks for a system field breaks here. Payments
     * are only created, see Tests\Feature\Payment\PaymentAdminTest, and requests for tariffs come from the site.
     *
     * @param  class-string<resource>  $resource
     */
    #[DataProvider('editedFields')]
    public function test_forms_of_the_section_save_what_was_entered(string $resource, string $field, string|int $value): void
    {
        $this->actingAs($this->createActor('a super admin'));
        $record = $this->createRecord($resource);
        $table = $record->getTable();
        $pages = $resource::getPages();

        // A small form has no page of its own, it opens above the list.
        if (! isset($pages['edit'])) {
            $list = Livewire::test($pages['index']->getPage())
                ->loadTable()
                ->mountAction(TestAction::make(EditAction::class)->table($record))
                ->setActionData([$field => $value]);
            $entered = $list->get('mountedActions.0.data');
            $list->callMountedAction()->assertHasNoFormErrors();
            $this->assertDatabaseHas($table, [$record->getKeyName() => $record->getKey(), $field => $value]);

            $list->callAction(TestAction::make(DeleteAction::class)->table($record));
            $this->assertDatabaseMissing($table, [$field => $value]);

            $list->callAction(CreateAction::class, $entered)->assertHasNoFormErrors();
            $this->assertDatabaseHas($table, [$field => $value]);

            return;
        }

        $page = Livewire::test($pages['edit']->getPage(), ['record' => $record->getRouteKey()])
            ->fillForm([$field => $value])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas($table, [$record->getKeyName() => $record->getKey(), $field => $value]);

        // The same data without the record makes a new one.
        $entered = $page->get('data');
        $record->delete();
        $this->assertDatabaseMissing($table, [$field => $value]);

        Livewire::test($pages['create']->getPage())
            ->fillForm([...$entered, ...($resource === UserResource::class ? ['password' => 'Str0ng-passw0rd!'] : [])])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas($table, [$field => $value]);
    }

    public function test_bulk_deletion_is_refused_on_a_page_that_was_opened_with_more_rights(): void
    {
        /** @var City $city */
        $city = City::factory()->create();
        $this->actingAs($this->createActor('a moderator'));
        $page = Livewire::test(ListCities::class);
        $action = TestAction::make(DeleteBulkAction::class)->table()->bulk();
        $page->selectTableRecords([$city->id])->assertActionVisible($action);

        $this->actingAs($this->createActor('a user who may enter the panel'));

        $page->assertActionHidden($action);
    }

    /**
     * @param  list<string>  $given
     */
    #[TestWith(['an admin', ['moderator'], true])]
    #[TestWith(['an admin', ['user', 'admin'], false])]
    #[TestWith(['an admin', ['super-admin'], false])]
    #[TestWith(['a super admin', ['admin', 'super-admin'], true])]
    public function test_administrator_gives_only_the_allowed_roles(string $actor, array $given, bool $isAllowed): void
    {
        $this->actingAs($this->createActor($actor));
        $account = $this->createActor('a user');

        $page = Livewire::test(EditUser::class, ['record' => $account->id])
            ->fillForm(['roles' => Role::query()->whereIn('name', $given)->pluck('id')->all()])
            ->call('save');

        $isAllowed ? $page->assertHasNoFormErrors() : $page->assertHasFormErrors();
        $this->assertEqualsCanonicalizing($isAllowed ? $given : ['user'], $account->refresh()->getRoleNames()->all());
    }

    public function test_bulk_deletion_skips_the_accounts_that_an_admin_does_not_manage(): void
    {
        $this->actingAs($this->createActor('an admin'));
        $managed = $this->createActor('a user');
        $superAdmin = $this->createActor('a user and super admin');
        $admin = $this->createActor('an admin');

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$managed->id, $superAdmin->id, $admin->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertModelMissing($managed);
        $this->assertModelExists($superAdmin);
        $this->assertModelExists($admin);
    }

    public function test_moderator_creates_a_promo_with_the_fields_of_the_staff(): void
    {
        $this->actingAs($this->createActor('a moderator'));
        /** @var AdvCampaign $campaign */
        $campaign = AdvCampaign::factory()->create();
        /** @var Organisation $organisation */
        $organisation = Organisation::factory()->create();
        $fields = [
            'user_id' => $this->createOwner()->id,
            'show_on_home' => true,
            'raise_on_top_hours' => 5,
            'restart_after_finish_days' => 6,
            'crmid' => '15x100',
            'adv_campaign_id' => $campaign->id,
            'organisation_id' => $organisation->id,
        ];

        Livewire::test(CreatePromo::class)
            ->fillForm([
                'name' => 'Скидка',
                'promo_type_id' => $this->type(PromoType::SIMPLE)->id,
                'description' => 'Описание',
                'extra_conditions' => 'Условия',
                'available_till' => now()->addMonth()->toDateTimeString(),
                ...$fields,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals($fields, Promo::query()->sole()->only(array_keys($fields)));
    }

    /**
     * @param  class-string<resource>  $resource
     */
    private function createRecord(string $resource): Model
    {
        return match ($resource) {
            PermissionResource::class => Permission::query()->firstOrCreate(['name' => 'synthetic permission', 'guard_name' => 'web']),
            RoleResource::class => Role::query()->firstOrCreate(['name' => 'synthetic role', 'guard_name' => 'web']),
            UserResource::class => $this->createActor('a user'),
            TariffPromoCodeResource::class => TariffPromoCode::factory()->hasAttached(TariffPlan::factory(), relationship: 'plans')->createOne(),
            // The list opens on the first menu.
            MenuResource::class => Menu::factory()->createOne(['type' => MenuType::NAVBAR]),
            default => Factory::factoryForModel($resource::getModel())->createOne(),
        };
    }
}
