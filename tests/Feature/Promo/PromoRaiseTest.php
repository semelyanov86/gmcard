<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\Category;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Override;
use Tests\PromoDatabaseTestCase;

/**
 * The first promo of the owner starts at 12:00 and goes to the top every six hours.
 */
class PromoRaiseTest extends PromoDatabaseTestCase
{
    private TariffPlan $plan;

    private Category $category;

    private Promo $promo;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        $this->plan = TariffPlan::factory()->createOne(['auto_bump_enabled' => true]);
        Category::factory()->create();
        $this->category = Category::query()->sole();
        $this->promo = $this->createPromo(['raise_on_top_hours' => 6]);
    }

    public function test_raised_promo_goes_before_the_newer_ones(): void
    {
        $this->travelTo('2027-01-03 13:00:00');
        $newer = $this->createPromo();
        $this->assertSame([$newer->id, $this->promo->id], $this->promosOnThePages());

        $this->travelTo('2027-01-03 18:02:00');
        $this->assertRunRaises(1);

        $this->assertSame([$this->promo->id, $newer->id], $this->promosOnThePages());

        $this->travelTo('2027-01-03 19:00:00');
        $newest = $this->createPromo();
        $this->assertSame([$newest->id, $this->promo->id, $newer->id], $this->promosOnThePages());
    }

    public function test_repeated_run_at_the_same_moment_changes_nothing(): void
    {
        $this->travelTo('2027-01-03 18:00:00');

        $this->assertRunRaises(1);
        $this->assertRunRaises(0);

        $this->assertRaisedAt('2027-01-03 18:00:00');
    }

    /**
     * Late runs neither move the next moments nor make up for the missed ones.
     */
    public function test_moments_are_counted_from_the_start_of_the_placement(): void
    {
        foreach (['17:59:59' => null, '18:04:00' => '18:00:00', '23:59:59' => '18:00:00'] as $now => $raisedAt) {
            $this->travelTo("2027-01-03 {$now}");
            $this->assertSame(0, Artisan::call('promo:raise'));
            $this->assertRaisedAt($raisedAt === null ? null : "2027-01-03 {$raisedAt}");
        }

        $this->travelTo('2027-01-04 13:30:00');
        $this->assertRunRaises(1);
        $this->assertRaisedAt('2027-01-04 12:00:00');
    }

    public function test_promo_is_raised_only_while_it_is_shown_and_the_plan_allows_it(): void
    {
        $this->travelTo('2027-01-03 18:00:00');
        $freePlan = TariffPlan::factory()->createOne(['slug' => 'free', 'auto_bump_enabled' => false]);
        $this->createPromo(['raise_on_top_hours' => 0, 'started_at' => now()->subDay()]);
        Promo::factory()->completed()->create(['raise_on_top_hours' => 1, 'user_id' => $this->promo->user_id]);
        Promo::factory()->scheduled()->create(['raise_on_top_hours' => 1, 'user_id' => $this->promo->user_id]);
        Promo::factory()->active()->pending()->create(['raise_on_top_hours' => 1, 'user_id' => $this->promo->user_id]);
        Promo::factory()->active()->create(['raise_on_top_hours' => 1, 'user_id' => User::factory()->createOne(['tariff_plan_id' => $freePlan->id])]);
        Promo::factory()->active()->create(['raise_on_top_hours' => 1, 'user_id' => $this->createOwner()->id]);

        $this->assertRunRaises(1);

        $this->assertSame([$this->promo->id], Promo::query()->whereNotNull('raised_at')->pluck('id')->all());
    }

    public function test_raising_costs_nothing_and_does_not_count_as_a_change(): void
    {
        $this->travelTo('2027-01-03 18:00:00');
        $this->assertRunRaises(1);

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('2027-01-03 12:00:00', $this->promo->refresh()->updated_at?->toDateTimeString());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPromo(array $attributes = []): Promo
    {
        $promo = Promo::factory()->active()->createOne([
            'user_id' => $this->promo->user_id ?? User::factory()->createOne(['tariff_plan_id' => $this->plan->id])->id,
            'started_at' => now(),
            'available_till' => now()->addDays(7),
            'show_on_home' => true,
            'raise_on_top_hours' => 0,
            ...$attributes,
        ]);
        $promo->categories()->attach($this->category);

        return $promo;
    }

    /**
     * @return list<int>
     */
    private function promosOnThePages(): array
    {
        /** @var list<array{id: int}> $onHomePage */
        $onHomePage = $this->get(route('main'))->assertOk()->inertiaProps('promos');
        /** @var list<array{id: int}> $inCategory */
        $inCategory = $this->get(route('categories.promos', $this->category))->assertOk()->inertiaProps('promos');

        $this->assertSame(array_column($onHomePage, 'id'), array_column($inCategory, 'id'));

        return array_column($onHomePage, 'id');
    }

    private function assertRunRaises(int $promos): void
    {
        $this->assertSame(0, Artisan::call('promo:raise'));
        $this->assertSame("Поднято акций: {$promos}", mb_trim(Artisan::output()));
    }

    private function assertRaisedAt(?string $moment): void
    {
        $this->assertSame($moment, $this->promo->refresh()->raised_at?->toDateTimeString());
    }
}
