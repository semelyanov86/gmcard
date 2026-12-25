<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Promo\CreatePromoAction;
use App\Data\CreatePromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;

class PromoPlacementPaymentTest extends PromoDatabaseTestCase
{
    use AssertsMoney;

    public function test_paid_placement_is_charged_once_and_does_not_sum_the_history(): void
    {
        $user = $this->createUserWithTakenSlot(10000);
        $sums = 0;
        DB::listen(static function (QueryExecuted $query) use (&$sums): void {
            $sums += (int) (preg_match('/\bsum\(/i', $query->sql) === 1);
        });

        CreatePromoAction::run($this->placement($user));

        $this->assertSame(0, $sums);
        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'amount' => 7000,
            'type' => 'Списание',
            'description' => "Оплата размещения акции 'Платная акция' на 7 дней",
        ]);
        $this->assertMoney($user, balance: 3000, ledger: 3000);
    }

    public function test_placement_without_enough_money_is_refused_with_the_amounts(): void
    {
        $user = $this->createUserWithTakenSlot(6999);
        $user->forceFill(['bonus_balance' => 0])->save();

        try {
            CreatePromoAction::run($this->placement($user));
            $this->fail('The placement was accepted without money.');
        } catch (ValidationException $e) {
            $this->assertSame(
                ['balance' => ["Недостаточно средств. Требуется: 70,00\u{A0}₽, доступно: 69,99\u{A0}₽"]],
                $e->errors(),
            );
        }

        $this->assertSame(1, $user->promos()->count());
        $this->assertMoney($user, balance: 6999, ledger: 6999);
    }

    public function test_promo_that_cannot_be_saved_returns_the_money_and_the_bonuses(): void
    {
        $user = $this->createUserWithTakenSlot(10000);
        $user->forceFill(['bonus_balance' => 20])->save();
        Promo::creating(static fn () => throw new LogicException('The promo cannot be saved.'));

        try {
            CreatePromoAction::run($this->placement($user, useBonusBalance: true));
            $this->fail('The promo was saved.');
        } catch (LogicException $e) {
            $this->assertSame('The promo cannot be saved.', $e->getMessage());
        }

        $this->assertMoney($user, balance: 10000, ledger: 10000);
        $this->assertSame(20, $user->bonus_balance);
    }

    private function createUserWithTakenSlot(int $funds): User
    {
        /** @var TariffPlan $tariff */
        $tariff = TariffPlan::factory()->create(['ads_count' => 1, 'extra_ad_price' => 1000]);
        /** @var User $user */
        $user = User::factory()->withFunds($funds)->create(['tariff_plan_id' => $tariff->id]);
        Promo::factory()->create([
            'user_id' => $user->id,
            'moderation_status' => PromoModerationStatus::APPROVED,
            'started_at' => now()->subDay(),
            'available_till' => now()->addDay(),
        ]);

        return $user;
    }

    private function placement(User $user, bool $useBonusBalance = false): CreatePromoData
    {
        return CreatePromoData::from([
            ...$this->validInput(),
            'title' => 'Платная акция',
            'user_id' => $user->id,
            'use_bonus_balance' => $useBonusBalance,
            'is_draft' => false,
        ]);
    }
}
