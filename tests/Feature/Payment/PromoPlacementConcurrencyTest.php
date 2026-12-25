<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Promo\CreatePromoAction;
use App\Data\CreatePromoData;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;
use Tests\RunsCompetingProcesses;

class PromoPlacementConcurrencyTest extends PromoDatabaseTestCase
{
    use AssertsMoney;
    use RunsCompetingProcesses;

    public function test_simultaneous_placements_do_not_spend_bonuses_twice(): void
    {
        /** @var User $user */
        $user = User::factory()
            ->withFunds(10000)
            ->for(TariffPlan::factory()->state(['ads_count' => 1, 'extra_ad_price' => 1000]), 'tariffPlan')
            ->has(Promo::factory()->active(), 'promos')
            ->create(['bonus_balance' => 100]);
        $placement = CreatePromoData::from([
            ...$this->validInput(),
            'user_id' => $user->id,
            'use_bonus_balance' => true,
            'is_draft' => false,
        ]);
        $operation = static fn (): CreatePromoData => CreatePromoAction::run($placement);

        $this->compete(
            static fn (): User => User::query()->lockForUpdate()->findOrFail($user->id),
            fn (): array => [$this->startClosure($operation), $this->startClosure($operation)],
        );

        // 70 roubles each: the first is paid by bonuses, the second by the other 30 bonuses and 40 roubles.
        $this->assertSame(3, $user->promos()->count());
        $this->assertSame(0, $user->refresh()->bonus_balance);
        $this->assertMoney($user, balance: 6000, ledger: 6000);
    }
}
