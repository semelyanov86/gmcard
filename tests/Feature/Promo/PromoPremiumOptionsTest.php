<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\PromoDatabaseTestCase;

/**
 * The automatic options in the form of a promo: who may switch them on and what the form shows later.
 */
class PromoPremiumOptionsTest extends PromoDatabaseTestCase
{
    private const string NOT_IN_PLAN = 'Эта опция не входит в ваш тариф. Выключите её или перейдите на другой тариф.';

    private const string INVALID_HOURS = 'Укажите, раз в сколько часов поднимать акцию: целое число от 1 до 168.';

    private const string INVALID_DAYS = 'Укажите, на сколько дней перезапускать акцию: целое число от 1 до 30.';

    private TariffPlan $plan;

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->plan = TariffPlan::factory()->createOne(['auto_bump_enabled' => true, 'auto_restart_enabled' => true, 'ads_count' => 10]);
        $this->owner = User::factory()->createOne(['tariff_plan_id' => $this->plan->id]);
    }

    /**
     * @return array<string, array{string, int|string, string}>
     */
    public static function invalidValues(): array
    {
        return [
            'hours of an emptied input' => ['raise_every_hours', 0, self::INVALID_HOURS],
            'more hours than a week' => ['raise_every_hours', 169, self::INVALID_HOURS],
            'hours that are not whole' => ['raise_every_hours', '1.5', self::INVALID_HOURS],
            'negative days' => ['restart_for_days', -1, self::INVALID_DAYS],
            'more days than a placement has' => ['restart_for_days', 31, self::INVALID_DAYS],
        ];
    }

    /**
     * @param  array{raise_every_hours: int|null, restart_for_days: int|null}  $options
     */
    #[TestWith([['raise_every_hours' => 1, 'restart_for_days' => 30]])]
    #[TestWith([['raise_every_hours' => 168, 'restart_for_days' => null]])]
    #[TestWith([['raise_every_hours' => null, 'restart_for_days' => 1]])]
    #[TestWith([['raise_every_hours' => null, 'restart_for_days' => null]])]
    public function test_form_opens_with_the_saved_options(array $options): void
    {
        $promo = $this->createPromo($options);

        $this->assertSame($options, $this->optionsInTheForm($promo));
    }

    public function test_options_are_changed_and_switched_off(): void
    {
        $promo = $this->createPromo(['raise_every_hours' => 24, 'restart_for_days' => 7]);

        $this->save($promo, ['raise_every_hours' => 12, 'restart_for_days' => null])->assertSessionHasNoErrors();

        $this->assertSame(['raise_every_hours' => 12, 'restart_for_days' => null], $this->optionsInTheForm($promo));
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'raise_on_top_hours' => 12, 'restart_after_finish_days' => 0]);
    }

    /**
     * A page opened before the release does not know the options.
     */
    public function test_request_without_the_options_keeps_them(): void
    {
        $promo = $this->createPromo(['raise_every_hours' => 24, 'restart_for_days' => 7]);

        $this->actingAs($this->owner)->put(route('promos.update', $promo), $this->validInput())->assertSessionHasNoErrors();

        $this->assertSame(['raise_every_hours' => 24, 'restart_for_days' => 7], $this->optionsInTheForm($promo));
    }

    #[DataProvider('invalidValues')]
    public function test_impossible_value_is_refused(string $option, int|string $value, string $message): void
    {
        $this->actingAs($this->owner)
            ->post(route('promos.store'), [...$this->validInput(), 'premium_options' => [$option => $value]])
            ->assertSessionHasErrors(["premium_options.{$option}" => $message]);

        $this->assertDatabaseCount('promos', 0);
    }

    #[TestWith(['raise_every_hours', 'auto_bump_enabled'])]
    #[TestWith(['restart_for_days', 'auto_restart_enabled'])]
    public function test_option_outside_the_plan_cannot_be_switched_on(string $option, string $column): void
    {
        $this->plan->update([$column => false]);

        $this->actingAs($this->owner)
            ->post(route('promos.store'), [...$this->validInput(), 'premium_options' => [$option => 5]])
            ->assertSessionHasErrors(["premium_options.{$option}" => self::NOT_IN_PLAN]);

        $this->assertDatabaseCount('promos', 0);
    }

    /**
     * The owner has moved to a plan without the options. The promo can still be edited, and the options can be
     * switched off, but not changed.
     */
    public function test_options_that_the_new_plan_lacks_are_kept_or_switched_off(): void
    {
        $promo = $this->createPromo(['raise_every_hours' => 24, 'restart_for_days' => 7]);
        $this->owner->forceFill(['tariff_plan_id' => TariffPlan::factory()->createOne()->id])->save();
        $this->owner->refresh();

        $this->save($promo, ['raise_every_hours' => 24, 'restart_for_days' => 7])->assertSessionHasNoErrors();
        $this->save($promo, ['raise_every_hours' => 12, 'restart_for_days' => 7])->assertSessionHasErrors(['premium_options.raise_every_hours' => self::NOT_IN_PLAN]);
        $this->assertSame(['raise_every_hours' => 24, 'restart_for_days' => 7], $this->optionsInTheForm($promo));

        $this->save($promo, ['raise_every_hours' => null, 'restart_for_days' => null])->assertSessionHasNoErrors();
        $this->assertSame(['raise_every_hours' => null, 'restart_for_days' => null], $this->optionsInTheForm($promo));
    }

    public function test_pages_tell_what_the_plan_allows(): void
    {
        $this->plan->update(['auto_restart_enabled' => false]);
        $promo = $this->createPromo(['raise_every_hours' => 24]);
        $access = ['can_raise' => true, 'can_restart' => false, 'max_raise_hours' => 168, 'max_restart_days' => 30];

        $this->actingAs($this->owner);
        $this->assertSame($access, $this->get(route('promos.create'))->assertOk()->inertiaProps('premiumOptionsAccess'));
        $this->assertSame($access, $this->get(route('promos.edit', $promo))->assertOk()->inertiaProps('premiumOptionsAccess'));
    }

    public function test_user_without_a_plan_has_the_options_of_the_free_one(): void
    {
        TariffPlan::factory()->create(['slug' => 'free', 'price' => 0, 'auto_bump_enabled' => true]);

        $access = $this->actingAs($this->createOwner())->get(route('promos.create'))->assertOk()->inertiaProps('premiumOptionsAccess');

        $this->assertSame(['can_raise' => true, 'can_restart' => false, 'max_raise_hours' => 168, 'max_restart_days' => 30], $access);
    }

    /**
     * @param  array<string, int|null>  $options
     */
    private function createPromo(array $options): Promo
    {
        $this->actingAs($this->owner)
            ->post(route('promos.store'), [...$this->validInput(), 'premium_options' => $options])
            ->assertSessionHasNoErrors();

        return $this->owner->promos()->sole();
    }

    /**
     * @param  array<string, int|null>  $options
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function save(Promo $promo, array $options): TestResponse
    {
        return $this->actingAs($this->owner)->put(route('promos.update', $promo), [...$this->validInput(), 'premium_options' => $options]);
    }

    private function optionsInTheForm(Promo $promo): mixed
    {
        return $this->actingAs($this->owner)->get(route('promos.edit', $promo))->assertOk()->inertiaProps('promo.premium_options');
    }
}
