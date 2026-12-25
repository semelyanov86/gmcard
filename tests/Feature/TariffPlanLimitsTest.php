<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Promo\CalculateAdCostAction;
use App\Actions\User\GetUserTariffLimitsAction;
use App\Enums\Promo\PromoCostType;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

class TariffPlanLimitsTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{bool, array<string, int|string|null>|null}>
     */
    public static function plansWithoutAPrice(): array
    {
        return [
            'no plan of the user and no free plan' => [false, null],
            'no price of the banner' => [true, ['ads_count' => 1, 'banner_price' => null, 'own_banner_slots_total' => 5]],
        ];
    }

    /**
     * @return array<string, array{string, array<string, mixed>, bool}>
     */
    public static function promosAndTheirPlaces(): array
    {
        return [
            'draft' => ['draft', [], false],
            'waits for the moderation' => ['pending', [], true],
            'shown now' => ['active', [], true],
            'starts later' => ['scheduled', [], true],
            'over' => ['completed', [], false],
            'rejected' => ['draft', ['moderation_status' => 'rejected'], false],
            'published and changed' => ['active', ['moderation_status' => 'pending'], true],
            'over while its change was moderated' => ['completed', ['moderation_status' => 'pending'], false],
            'dates of a draft set by an administrator' => ['active', ['moderation_status' => 'draft'], false],
        ];
    }

    public function test_user_has_no_places_when_no_plan_exists(): void
    {
        $user = $this->createUserWithTariff();

        $limits = GetUserTariffLimitsAction::run($user);

        $this->assertSame(0, $limits->activePromos);
        $this->assertFalse($limits->hasFreeSlot);
        $this->assertTrue($limits->firstAdFree);
        $this->assertSame(0, $limits->adsLimit);
    }

    public function test_user_with_tariff_gets_correct_limits(): void
    {
        $tariff = $this->createTariffPlan([
            'ads_count' => 5,
            'price' => 10000,
            'banner_price' => 5000,
            'extra_ad_price' => 1000,
        ]);

        $user = $this->createUserWithTariff($tariff);

        $limits = GetUserTariffLimitsAction::run($user);

        $this->assertSame(0, $limits->activePromos);
        $this->assertTrue($limits->hasFreeSlot);
        $this->assertTrue($limits->firstAdFree);
        $this->assertSame(5, $limits->adsLimit);
    }

    public function test_user_with_active_promos_has_reduced_free_slots(): void
    {
        $tariff = $this->createTariffPlan(['ads_count' => 3]);
        $user = $this->createUserWithTariff($tariff);
        $this->createActivePromos($user, 2);

        $limits = GetUserTariffLimitsAction::run($user);

        $this->assertSame(2, $limits->activePromos);
        $this->assertTrue($limits->hasFreeSlot);
        $this->assertFalse($limits->firstAdFree);
    }

    public function test_user_exceeding_tariff_limits_has_no_free_slots(): void
    {
        $tariff = $this->createTariffPlan(['ads_count' => 2]);
        $user = $this->createUserWithTariff($tariff);
        $this->createActivePromos($user, 2);

        $limits = GetUserTariffLimitsAction::run($user);

        $this->assertSame(2, $limits->activePromos);
        $this->assertFalse($limits->hasFreeSlot);
        $this->assertFalse($limits->firstAdFree);
    }

    public function test_first_ad_is_always_free(): void
    {
        $tariff = $this->createTariffPlan([
            'ads_count' => 3,
            'extra_ad_price' => 5000,
        ]);
        $user = $this->createUserWithTariff($tariff);

        $cost = CalculateAdCostAction::run($user, 7);

        $this->assertTrue($cost->isFree);
        $this->assertSame(PromoCostType::FIRST_FREE, $cost->type);
        $this->assertSame(0, $cost->totalCost);
        $this->assertSame(0, $cost->dailyCost);
    }

    public function test_ad_within_tariff_limit_is_free(): void
    {
        $tariff = $this->createTariffPlan([
            'ads_count' => 5,
            'extra_ad_price' => 5000,
        ]);
        $user = $this->createUserWithTariff($tariff);
        $this->createActivePromos($user, 2);

        $cost = CalculateAdCostAction::run($user, 10);

        $this->assertTrue($cost->isFree);
        $this->assertSame(PromoCostType::WITHIN_LIMIT, $cost->type);
        $this->assertSame(0, $cost->totalCost);
        $this->assertSame(10, $cost->durationDays);
    }

    public function test_ad_exceeding_tariff_limit_is_paid(): void
    {
        $tariff = $this->createTariffPlan([
            'ads_count' => 2,
            'extra_ad_price' => 1000,
        ]);
        $user = $this->createUserWithTariff($tariff);
        $this->createActivePromos($user, 2);

        $cost = CalculateAdCostAction::run($user, 7);

        $this->assertFalse($cost->isFree);
        $this->assertSame(PromoCostType::EXTRA, $cost->type);
        $this->assertSame(1000, $cost->dailyCost);
        $this->assertSame(7000, $cost->totalCost);
        $this->assertSame(7, $cost->durationDays);
    }

    public function test_banner_ad_uses_banner_price(): void
    {
        $tariff = $this->createTariffPlan([
            'ads_count' => 1,
            'banner_price' => 3000,
            'extra_ad_price' => 1000,
        ]);
        $user = $this->createUserWithTariff($tariff);
        $this->createActivePromos($user, 1);

        $cost = CalculateAdCostAction::run($user, 5, true);

        $this->assertFalse($cost->isFree);
        $this->assertSame(PromoCostType::BANNER, $cost->type);
        $this->assertSame(3000, $cost->dailyCost);
        $this->assertSame(15000, $cost->totalCost);
    }

    public function test_regular_ad_uses_extra_ad_price(): void
    {
        $tariff = $this->createTariffPlan([
            'ads_count' => 1,
            'banner_price' => 3000,
            'extra_ad_price' => 1000,
        ]);
        $user = $this->createUserWithTariff($tariff);
        $this->createActivePromos($user, 1);

        $cost = CalculateAdCostAction::run($user, 5, false);

        $this->assertFalse($cost->isFree);
        $this->assertSame(PromoCostType::EXTRA, $cost->type);
        $this->assertSame(1000, $cost->dailyCost);
        $this->assertSame(5000, $cost->totalCost);
    }

    public function test_user_without_tariff_places_promos_on_the_terms_of_the_free_plan(): void
    {
        $freePlan = $this->createTariffPlan(['slug' => 'free', 'ads_count' => 1, 'extra_ad_price' => 300, 'banner_price' => 3000]);
        $user = $this->createUserWithTariff();
        $first = CalculateAdCostAction::run($user, 10);
        $this->createActivePromos($user, 1);

        $this->assertSame(PromoCostType::FIRST_FREE, $first->type);
        $this->assertSame(3000, CalculateAdCostAction::run($user, 10)->totalCost);
        $this->assertSame(30000, CalculateAdCostAction::run($user, 10, true)->totalCost);
        $this->assertSame($freePlan->id, CalculateAdCostAction::run($user, 10)->tariffPlanId);
        $this->assertNull($user->refresh()->tariff_plan_id);
    }

    /**
     * @param  array<string, int|string|null>|null  $plan
     */
    #[DataProvider('plansWithoutAPrice')]
    public function test_placement_is_refused_when_its_price_is_unknown(bool $isInBanner, ?array $plan): void
    {
        $user = $this->createUserWithTariff($plan === null ? null : $this->createTariffPlan($plan));
        $this->createActivePromos($user, 1);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIsOrContains('Не удалось определить стоимость размещения');

        CalculateAdCostAction::run($user, 7, $isInBanner);
    }

    public function test_banner_places_of_one_user_are_limited_by_the_plan(): void
    {
        $user = $this->createUserWithTariff($this->createTariffPlan(['ads_count' => 5, 'own_banner_slots_total' => 2]));
        Promo::factory()->active()->create(['user_id' => $user->id, 'show_on_home' => true]);
        $this->assertTrue(CalculateAdCostAction::run($user, 7, true)->isFree);

        Promo::factory()->pending()->create(['user_id' => $user->id, 'show_on_home' => true]);
        $this->assertTrue(CalculateAdCostAction::run($user, 7)->isFree);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIsOrContains('в баннере может быть не больше 2 ваших акций');

        CalculateAdCostAction::run($user, 7, true);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('promosAndTheirPlaces')]
    public function test_place_is_held_from_the_submission_until_the_end_of_the_term(string $state, array $attributes, bool $holdsPlace): void
    {
        $user = $this->createUserWithTariff($this->createTariffPlan(['ads_count' => 1]));
        $factory = $state === 'draft' ? Promo::factory() : Promo::factory()->{$state}();
        $factory->create([...$attributes, 'user_id' => $user->id]);

        $limits = GetUserTariffLimitsAction::run($user);

        $this->assertSame($holdsPlace ? 1 : 0, $limits->activePromos);
        $this->assertSame(! $holdsPlace, $limits->hasFreeSlot);
    }

    public function test_cost_calculation_scales_with_duration(): void
    {
        $tariff = $this->createTariffPlan([
            'ads_count' => 0,
            'extra_ad_price' => 500,
        ]);
        $user = $this->createUserWithTariff($tariff);
        $this->createActivePromos($user, 1);

        $cost1 = CalculateAdCostAction::run($user, 1);
        $cost7 = CalculateAdCostAction::run($user, 7);
        $cost30 = CalculateAdCostAction::run($user, 30);

        $this->assertSame(500, $cost1->totalCost);
        $this->assertSame(3500, $cost7->totalCost);
        $this->assertSame(15000, $cost30->totalCost);
    }

    public function test_promo_that_starts_later_holds_a_place_and_a_completed_one_does_not(): void
    {
        $user = $this->createUserWithTariff($this->createTariffPlan(['ads_count' => 1, 'extra_ad_price' => 500]));

        Promo::factory()->completed()->create(['user_id' => $user->id]);
        $this->assertTrue(CalculateAdCostAction::run($user, 1)->isFree);

        Promo::factory()->scheduled()->create(['user_id' => $user->id]);
        $this->assertSame(500, CalculateAdCostAction::run($user, 1)->totalCost);
    }

    public function test_tariff_plan_relations_work_correctly(): void
    {
        $tariff = $this->createTariffPlan();

        $this->createUserWithTariff($tariff);
        $this->createUserWithTariff($tariff);
        $this->createUserWithTariff($tariff);

        $this->assertSame(3, $tariff->users()->count());
    }

    /**
     * @param  array<string, int|string|null>  $attributes
     */
    private function createTariffPlan(array $attributes = []): TariffPlan
    {
        /** @var TariffPlan */
        return TariffPlan::factory()->create($attributes);
    }

    private function createUserWithTariff(?TariffPlan $tariff = null): User
    {
        /** @var User */
        return User::factory()->create([
            'tariff_plan_id' => $tariff?->id,
        ]);
    }

    private function createActivePromos(User $user, int $count): void
    {
        Promo::factory()->active()->count($count)->create(['user_id' => $user->id]);
    }
}
