<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Enums\MenuType;
use App\Models\Menu;
use App\Models\PlanFeature;
use App\Models\TariffPlan;
use App\Models\User;
use Database\Seeders\Promo\PlanFeaturesSeeder;
use Database\Seeders\Promo\TariffPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TariffPlansPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{array<string, mixed>, bool, list<array<string, mixed>>}>
     */
    public static function subscriptions(): array
    {
        return [
            'free plan' => [['slug' => 'free', 'price' => 0], true, []],
            'paid plan without a price' => [['slug' => 'pro', 'price' => 0], false, []],
            'price for a month' => [
                ['slug' => 'pro', 'price' => 20000],
                false,
                [['period' => 'month', 'monthly_price' => 200, 'discount_percent' => null]],
            ],
            'prices for a month and for a year' => [
                ['slug' => 'pro', 'price' => 20000, 'yearly_monthly_price' => 15000],
                false,
                [
                    ['period' => 'month', 'monthly_price' => 200, 'discount_percent' => null],
                    ['period' => 'year', 'monthly_price' => 150, 'discount_percent' => 25],
                ],
            ],
            'kopecks and a discount that is not whole' => [
                ['slug' => 'pro', 'price' => 19990, 'yearly_monthly_price' => 13333],
                false,
                [
                    ['period' => 'month', 'monthly_price' => 199.9, 'discount_percent' => null],
                    ['period' => 'year', 'monthly_price' => 133.33, 'discount_percent' => 33],
                ],
            ],
            'year that is not cheaper' => [
                ['slug' => 'pro', 'price' => 20000, 'yearly_monthly_price' => 20000],
                false,
                [
                    ['period' => 'month', 'monthly_price' => 200, 'discount_percent' => null],
                    ['period' => 'year', 'monthly_price' => 200, 'discount_percent' => null],
                ],
            ],
            'price for a year only' => [
                ['slug' => 'pro', 'price' => 0, 'yearly_monthly_price' => 15000],
                false,
                [['period' => 'year', 'monthly_price' => 150, 'discount_percent' => null]],
            ],
            'free plan that got a price' => [
                ['slug' => 'free', 'price' => 5000],
                false,
                [['period' => 'month', 'monthly_price' => 50, 'discount_percent' => null]],
            ],
        ];
    }

    public function test_plan_has_the_agreed_fields_in_rubles(): void
    {
        $plan = $this->createPlan([
            'slug' => 'pro',
            'name' => 'Pro',
            'description' => null,
            'price' => 20000,
            'extra_ad_price' => 150,
            'banner_price' => 2005,
            'ads_count' => 5,
            'banner_slots_total' => 7,
            'own_banner_slots_total' => 0,
            'cashback_bonus_percent' => 0.5,
            'auto_schedule_enabled' => true,
            'auto_restart_enabled' => false,
            'auto_bump_enabled' => true,
        ]);
        $feature = PlanFeature::factory()->createOne([
            'system_name' => 'badge',
            'display_name' => 'премиум бейдж',
            'description' => 'Описание',
            'category' => 'included',
        ]);
        $plan->features()->attach($feature, ['is_included' => false]);

        $plans = $this->get(route('tarif.plans'))->assertOk()->inertiaProps('tariffPlans');

        $this->assertSame([[
            'id' => $plan->id,
            'slug' => 'pro',
            'is_current' => false,
            'name' => 'Pro',
            'description' => null,
            'subscription' => [
                'is_free' => false,
                'can_buy_online' => false,
                'offers' => [['period' => 'month', 'monthly_price' => 200, 'discount_percent' => null]],
            ],
            'extra_ad_price' => 1.5,
            'banner_price' => 20.05,
            'ads_count' => 5,
            'banner_slots_total' => 7,
            'own_banner_slots_total' => 0,
            'cashback_bonus_percent' => 0.5,
            'auto_schedule_enabled' => true,
            'auto_restart_enabled' => false,
            'auto_bump_enabled' => true,
            'features' => [[
                'id' => $feature->id,
                'system_name' => 'badge',
                'display_name' => 'премиум бейдж',
                'description' => 'Описание',
                'category' => 'included',
                'is_included' => false,
            ]],
        ]], $plans);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $offers
     */
    #[DataProvider('subscriptions')]
    public function test_subscription_tells_a_free_plan_from_a_missing_price(array $attributes, bool $isFree, array $offers): void
    {
        $this->createPlan($attributes);

        $subscription = $this->get(route('tarif.plans'))->assertOk()->inertiaProps('tariffPlans.0.subscription');

        $this->assertSame(['is_free' => $isFree, 'can_buy_online' => false, 'offers' => $offers], $subscription);
    }

    public function test_banner_price_that_is_not_set_is_not_shown_as_zero(): void
    {
        $this->createPlan(['banner_price' => null]);

        $this->get(route('tarif.plans'))->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page->where('tariffPlans.0.banner_price', null)
        );
    }

    public function test_order_does_not_depend_on_prices_names_and_later_changes(): void
    {
        $free = $this->createPlan(['slug' => 'free', 'name' => 'Я', 'price' => 90000]);
        $this->createPlan(['slug' => 'pro', 'name' => 'Б', 'price' => 60000]);
        $this->createPlan(['slug' => 'expert', 'name' => 'А', 'price' => 0]);
        $free->update(['price' => 0]);

        $this->get(route('tarif.plans'))->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('tariffPlans.0.slug', 'free')
                ->where('tariffPlans.1.slug', 'pro')
                ->where('tariffPlans.2.slug', 'expert')
                ->has('tariffPlans', 3)
        );
    }

    public function test_features_go_in_the_order_of_the_catalogue(): void
    {
        $plan = $this->createPlan();
        [$first, $second, $third] = PlanFeature::factory()->count(3)->create()->all();
        $plan->features()->attach([$third->id, $first->id, $second->id]);

        $features = $this->get(route('tarif.plans'))->assertOk()->inertiaProps('tariffPlans.0.features');

        $this->assertIsArray($features);
        $this->assertSame([$first->id, $second->id, $third->id], array_column($features, 'id'));
    }

    public function test_empty_catalogue_gives_empty_lists(): void
    {
        $this->get(route('tarif.plans'))->assertOk()->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TarifPlans')
                ->where('tariffPlans', [])
                ->where('comparisonRows', [])
        );
    }

    /**
     * The page has no menu of its own, so the header of a phone is the only way to the other sections.
     */
    public function test_header_gets_the_menu_of_the_admin_panel(): void
    {
        Menu::factory()->createOne(['label' => 'Правила', 'url' => '/help/community-rules', 'type' => MenuType::NAVBAR, 'is_active' => true]);

        $this->get(route('tarif.plans'))->assertOk()->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->has('navbarMenu', 1)
                ->where('navbarMenu.0.label', 'Правила')
                ->where('navbarMenu.0.url', '/help/community-rules')
        );
    }

    public function test_comparison_titles_do_not_depend_on_the_free_plan(): void
    {
        $this->createPlan(['slug' => 'pro']);
        PlanFeature::factory()->createOne(['system_name' => 'included_one', 'category' => 'included']);
        PlanFeature::factory()->createOne([
            'system_name' => 'banner_price',
            'display_name' => 'Стоимость размещения в баннере?',
            'description' => null,
            'category' => 'detailed',
        ]);

        $response = $this->get(route('tarif.plans'))->assertOk();

        $this->assertSame([], $response->inertiaProps('tariffPlans.0.features'));
        $this->assertSame(
            [['system_name' => 'banner_price', 'title' => 'Стоимость размещения в баннере?', 'description' => null]],
            $response->inertiaProps('comparisonRows'),
        );
    }

    public function test_new_installation_has_the_agreed_prices(): void
    {
        $this->seed([TariffPlansSeeder::class, PlanFeaturesSeeder::class]);

        $plans = $this->get(route('tarif.plans'))->assertOk()->inertiaProps('tariffPlans');

        $this->assertIsArray($plans);
        $this->assertSame(['free', 'pro', 'expert'], array_column($plans, 'slug'));
        $this->assertSame([
            ['is_free' => true, 'can_buy_online' => false, 'offers' => []],
            ['is_free' => false, 'can_buy_online' => false, 'offers' => [['period' => 'month', 'monthly_price' => 200, 'discount_percent' => null]]],
            ['is_free' => false, 'can_buy_online' => false, 'offers' => [['period' => 'month', 'monthly_price' => 600, 'discount_percent' => null]]],
        ], array_column($plans, 'subscription'));
    }

    public function test_page_tells_the_plan_of_the_user(): void
    {
        $this->createPlan(['slug' => 'free']);
        $plan = $this->createPlan(['slug' => 'expert']);
        /** @var User $withPlan */
        $withPlan = User::factory()->create(['tariff_plan_id' => $plan->id]);
        /** @var User $withoutPlan */
        $withoutPlan = User::factory()->create();

        $this->assertSame(['free' => true, 'expert' => false], $this->currentPlans());
        $this->assertSame(['free' => false, 'expert' => true], $this->actingAs($withPlan)->currentPlans());
        $this->assertSame(['free' => true, 'expert' => false], $this->actingAs($withoutPlan)->currentPlans());
    }

    /**
     * @return array<string, bool>
     */
    private function currentPlans(): array
    {
        /** @var list<array{slug: string, is_current: bool}> $plans */
        $plans = $this->get(route('tarif.plans'))->assertOk()->inertiaProps('tariffPlans');

        return array_column($plans, 'is_current', 'slug');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPlan(array $attributes = []): TariffPlan
    {
        /** @var TariffPlan $plan */
        $plan = TariffPlan::factory()->create($attributes);

        return $plan;
    }
}
