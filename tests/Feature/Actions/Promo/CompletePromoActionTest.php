<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Promo;

use App\Actions\Promo\CompletePromoAction;
use App\Enums\Promo\PromoState;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

class CompletePromoActionTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function statesThatCannotBeCompleted(): array
    {
        return ['pending' => ['pending'], 'scheduled' => ['scheduled'], 'completed' => ['completed']];
    }

    public function test_completed_promo_ends_at_the_same_moment(): void
    {
        $this->travelTo('2027-01-03 12:00:00.700');
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create(['placement_days' => 7]);

        $completed = CompletePromoAction::run($promo);

        $this->assertSame(PromoState::COMPLETED, $completed->state());
        $promo->refresh();
        $this->assertSame('2027-01-03 12:00:00', $promo->available_till?->toDateTimeString());
        $this->assertSame(7, $promo->placement_days);
    }

    #[DataProvider('statesThatCannotBeCompleted')]
    public function test_refuses_a_promo_that_is_not_active(string $state): void
    {
        $this->travelTo('2027-01-03 12:00:00');
        /** @var Promo $promo */
        $promo = Promo::factory()->{$state}()->create();
        $end = $promo->available_till?->toDateTimeString();

        $this->assertThrows(static fn (): Promo => CompletePromoAction::run($promo), PromoTransitionException::class);

        $this->assertSame($end, $promo->refresh()->available_till?->toDateTimeString());
    }
}
