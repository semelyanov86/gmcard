<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use Filament\Forms\Components\CheckboxList;
use App\Enums\PlanFeatureCategory;
use App\Filament\Resources\PlanFeatures\Pages\CreatePlanFeature;
use App\Filament\Resources\TariffPlans\Pages\CreateTariffPlan;
use App\Filament\Resources\TariffPlans\Pages\EditTariffPlan;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\PlanFeature;
use App\Models\TariffPlan;
use App\Models\User;
use Database\Seeders\Promo\PlanFeaturesSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TariffPlanAdminTest extends TestCase
{
    use RefreshDatabase;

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
     * @return array<string, array{array<string, mixed>, array<string, mixed>, array<string, mixed>}>
     */
    public static function plans(): array
    {
        return [
            'zeros and switched off options' => [
                [
                    'price' => '0',
                    'yearly_monthly_price' => null,
                    'extra_ad_price' => '0',
                    'banner_price' => '0',
                    'ads_count' => 0,
                    'banner_slots_total' => 0,
                    'own_banner_slots_total' => 0,
                    'cashback_bonus_percent' => 0,
                    'auto_schedule_enabled' => false,
                    'auto_restart_enabled' => false,
                    'auto_bump_enabled' => false,
                ],
                ['price' => 0, 'yearly_monthly_price' => null, 'extra_ad_price' => 0, 'banner_price' => 0, 'cashback_bonus_percent' => 0],
                ['price' => '0', 'yearly_monthly_price' => '', 'extra_ad_price' => '0', 'banner_price' => '0', 'cashback_bonus_percent' => 0.0],
            ],
            'kopecks, a fractional percent and mixed options' => [
                [
                    'price' => '199,90',
                    'yearly_monthly_price' => '149.95',
                    'extra_ad_price' => '1.5',
                    'banner_price' => '10,05',
                    'ads_count' => 8,
                    'banner_slots_total' => 5,
                    'own_banner_slots_total' => 1,
                    'cashback_bonus_percent' => 0.5,
                    'auto_schedule_enabled' => true,
                    'auto_restart_enabled' => false,
                    'auto_bump_enabled' => true,
                ],
                ['price' => 19990, 'yearly_monthly_price' => 14995, 'extra_ad_price' => 150, 'banner_price' => 1005, 'cashback_bonus_percent' => 0.5],
                ['price' => '199.9', 'yearly_monthly_price' => '149.95', 'extra_ad_price' => '1.5', 'banner_price' => '10.05', 'cashback_bonus_percent' => 0.5],
            ],
            'the largest numbers of the columns' => [
                [
                    'price' => '1000000',
                    'yearly_monthly_price' => '999999.99',
                    'extra_ad_price' => '1000',
                    'banner_price' => '1000',
                    'ads_count' => 2_147_483_647,
                    'banner_slots_total' => 255,
                    'own_banner_slots_total' => 255,
                    'cashback_bonus_percent' => 99.9,
                    'auto_schedule_enabled' => true,
                    'auto_restart_enabled' => true,
                    'auto_bump_enabled' => true,
                ],
                ['price' => 100_000_000, 'yearly_monthly_price' => 99_999_999, 'extra_ad_price' => 100_000, 'banner_price' => 100_000, 'cashback_bonus_percent' => 99.9],
                ['price' => '1000000', 'yearly_monthly_price' => '999999.99', 'extra_ad_price' => '1000', 'banner_price' => '1000', 'cashback_bonus_percent' => 99.9],
            ],
        ];
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function invalidValues(): array
    {
        return [
            'more banner slots than the column holds' => ['banner_slots_total', 256, 'max'],
            'negative banner slots' => ['banner_slots_total', -1, 'min'],
            'half of a banner slot' => ['banner_slots_total', 1.5, 'integer'],
            'more own banner slots than the column holds' => ['own_banner_slots_total', 256, 'max'],
            'more promos than the column holds' => ['ads_count', 2_147_483_648, 'max'],
            'part of a promo' => ['ads_count', 0.5, 'integer'],
            'a percent above the column' => ['cashback_bonus_percent', 100, 'max'],
            'a negative percent' => ['cashback_bonus_percent', -0.1, 'min'],
            'a percent that the column would round' => ['cashback_bonus_percent', 0.55, 'decimal'],
            'a price with a part of a kopeck' => ['price', '1.005', 'regex'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $reopened
     */
    #[DataProvider('plans')]
    public function test_created_plan_keeps_every_field(array $input, array $stored, array $reopened): void
    {
        Livewire::test(CreateTariffPlan::class)
            ->fillForm(['name' => 'Новый', 'slug' => 'new', ...$input])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = TariffPlan::query()->where('slug', 'new')->sole();
        $this->assertDatabaseHas('tariff_plans', ['id' => $plan->id, 'name' => 'Новый', ...$input, ...$stored]);
        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->assertFormSet([...$input, ...$reopened]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $reopened
     */
    #[DataProvider('plans')]
    public function test_edited_plan_keeps_every_field(array $input, array $stored, array $reopened): void
    {
        $plan = $this->createPlan();

        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->fillForm($input)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tariff_plans', ['id' => $plan->id, ...$input, ...$stored]);
        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->assertFormSet([...$input, ...$reopened]);
    }

    public function test_change_of_the_name_keeps_the_other_fields(): void
    {
        $plan = $this->createPlan();
        $feature = PlanFeature::factory()->createOne();
        $plan->features()->attach($feature, ['is_included' => true]);
        $before = $this->storedPlan($plan);

        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->fillForm(['name' => 'Новое название'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([...$before, 'name' => 'Новое название'], $this->storedPlan($plan));
        $this->assertSame([$feature->id => true], $this->storedLinks($plan));
    }

    #[DataProvider('invalidValues')]
    public function test_value_that_cannot_be_stored_is_rejected(string $field, mixed $value, string $rule): void
    {
        $plan = $this->createPlan();
        $before = $this->storedPlan($plan);

        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->fillForm([$field => $value])
            ->call('save')
            ->assertHasFormErrors([$field => $rule]);

        $this->assertSame($before, $this->storedPlan($plan));
    }

    public function test_empty_form_asks_for_every_price_and_limit(): void
    {
        Livewire::test(CreateTariffPlan::class)
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'required',
                'slug' => 'required',
                'price' => 'required',
                'extra_ad_price' => 'required',
                'banner_price' => 'required',
                'banner_slots_total' => 'required',
                'own_banner_slots_total' => 'required',
                'cashback_bonus_percent' => 'required',
            ])
            ->assertHasNoFormErrors(['yearly_monthly_price', 'ads_count', 'auto_schedule_enabled']);

        $this->assertDatabaseEmpty('tariff_plans');
    }

    public function test_plan_created_from_the_user_card_is_complete_and_selected(): void
    {
        $existing = $this->createPlan();
        $feature = PlanFeature::factory()->createOne(['category' => PlanFeatureCategory::INCLUDED]);

        Livewire::test(EditUser::class, ['record' => $this->createCustomer()->getKey()])
            ->callAction(TestAction::make('createOption')->schemaComponent('tariff_plan_id'), [
                'name' => 'Из карточки',
                'slug' => 'from-user',
                'price' => '300',
                'extra_ad_price' => '1',
                'banner_price' => '10',
                'ads_count' => 2,
                'banner_slots_total' => 5,
                'own_banner_slots_total' => 0,
                'cashback_bonus_percent' => 0.5,
                'auto_schedule_enabled' => true,
                'features' => [(string) $feature->id],
            ])
            ->assertHasNoFormErrors()
            ->assertFormSet(['tariff_plan_id' => TariffPlan::query()->where('slug', 'from-user')->sole()->id]);

        $plan = TariffPlan::query()->whereKeyNot($existing->id)->sole();
        $this->assertDatabaseHas('tariff_plans', [
            'id' => $plan->id,
            'price' => 30000,
            'own_banner_slots_total' => 0,
            'cashback_bonus_percent' => 0.5,
            'auto_schedule_enabled' => true,
            'auto_restart_enabled' => false,
        ]);
        $this->assertSame([$feature->id => true], $this->storedLinks($plan));
    }

    public function test_slug_of_another_plan_is_rejected_in_the_user_card(): void
    {
        $existing = $this->createPlan();

        Livewire::test(EditUser::class, ['record' => $this->createCustomer()->getKey()])
            ->callAction(TestAction::make('createOption')->schemaComponent('tariff_plan_id'), ['slug' => $existing->slug])
            ->assertHasFormErrors(['slug' => 'unique']);
    }

    public function test_missing_banner_price_is_asked_for_and_does_not_become_zero(): void
    {
        $plan = $this->createPlan(['banner_price' => null]);

        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->fillForm(['name' => 'Новое название'])
            ->call('save')
            ->assertHasFormErrors(['banner_price' => 'required']);

        $this->assertDatabaseHas('tariff_plans', ['id' => $plan->id, 'name' => $plan->name, 'banner_price' => null]);
    }

    public function test_only_changed_features_are_linked_and_unlinked(): void
    {
        $plan = $this->createPlan(['slug' => 'pro']);
        $this->createPlan(['slug' => 'free']);
        $this->seed(PlanFeaturesSeeder::class);
        $links = $this->storedLinks($plan);
        $removed = $this->feature('pro_lower_extra_ad_price');
        $added = $this->feature('editable_badge');
        $kept = PlanFeature::query()
            ->whereIn('system_name', [
                'pro_more_capabilities',
                'pro_free_promo_creation',
                'pro_increased_cashback',
                'pro_auto_restart_and_bump',
                'pro_more_features_below',
            ])
            ->get();

        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->assertFormSet(['compared_features' => [(string) $this->feature('custom_promotions')->id], 'other_features' => []])
            ->fillForm([
                'features' => $kept->map(static fn (PlanFeature $feature): string => (string) $feature->id)->all(),
                'other_features' => [(string) $added->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        unset($links[$removed->id]);
        $links[$added->id] = true;
        ksort($links);
        $this->assertSame($links, $this->storedLinks($plan));
    }

    public function test_feature_that_is_not_included_is_shown_unchecked(): void
    {
        $plan = $this->createPlan();
        [$included, $excluded] = PlanFeature::factory()->count(2)->create(['category' => PlanFeatureCategory::INCLUDED]);
        $plan->features()->attach([$included->id => ['is_included' => true], $excluded->id => ['is_included' => false]]);

        Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])
            ->assertFormSet(['features' => [(string) $included->id]])
            ->fillForm(['features' => [(string) $excluded->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$excluded->id => true], $this->storedLinks($plan));
    }

    /**
     * The points of different plans have the same titles.
     */
    public function test_features_of_other_plans_are_kept_apart(): void
    {
        $plan = $this->createPlan(['slug' => 'pro']);
        $this->createPlan(['slug' => 'free']);
        $this->seed(PlanFeaturesSeeder::class);
        $new = PlanFeature::factory()->createOne(['category' => PlanFeatureCategory::INCLUDED]);

        $page = Livewire::test(EditTariffPlan::class, ['record' => $plan->getKey()])->instance();
        $this->assertInstanceOf(EditTariffPlan::class, $page);
        $fields = $page->getSchema('form')?->getFlatFields() ?? [];
        $options = static function (string $list) use ($fields): array {
            $field = $fields[$list] ?? null;

            return $field instanceof CheckboxList ? array_keys($field->getOptions()) : [];
        };

        $this->assertContains($this->feature('pro_free_promo_creation')->id, $options('features'));
        $this->assertContains($new->id, $options('features'));
        $this->assertNotContains($this->feature('free_promo_creation')->id, $options('features'));
        $this->assertContains($this->feature('free_promo_creation')->id, $options('other_features'));
        $this->assertSame([], array_intersect($options('features'), $options('other_features')));
    }

    public function test_new_feature_goes_to_the_list_of_included_ones(): void
    {
        Livewire::test(CreatePlanFeature::class)
            ->fillForm(['system_name' => 'personal_manager', 'display_name' => 'персональный менеджер'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('plan_features', ['system_name' => 'personal_manager', 'category' => 'included']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPlan(array $attributes = []): TariffPlan
    {
        /** @var TariffPlan $plan */
        $plan = TariffPlan::factory()->create([
            'price' => 20050,
            'yearly_monthly_price' => 15025,
            'banner_price' => 2000,
            'extra_ad_price' => 250,
            'ads_count' => 5,
            'cashback_bonus_percent' => 0.5,
            'auto_schedule_enabled' => false,
            'auto_restart_enabled' => true,
            'auto_bump_enabled' => true,
            ...$attributes,
        ]);

        return $plan;
    }

    private function createCustomer(): User
    {
        /** @var User $customer */
        $customer = User::factory()->create(['tariff_plan_id' => null]);
        $customer->assignRole('user');

        return $customer;
    }

    private function feature(string $systemName): PlanFeature
    {
        return PlanFeature::query()->where('system_name', $systemName)->sole();
    }

    /**
     * @return array<string, mixed>
     */
    private function storedPlan(TariffPlan $plan): array
    {
        $row = (array) DB::table('tariff_plans')->where('id', $plan->id)->sole();
        unset($row['updated_at']);

        return $row;
    }

    /**
     * @return array<int, bool>
     */
    private function storedLinks(TariffPlan $plan): array
    {
        return DB::table('plan_feature_tariff_plan')
            ->where('tariff_plan_id', $plan->id)
            ->orderBy('plan_feature_id')
            ->pluck('is_included', 'plan_feature_id')
            ->map(static fn (mixed $isIncluded): bool => (bool) $isIncluded)
            ->all();
    }
}
