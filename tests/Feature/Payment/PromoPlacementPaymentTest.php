<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Promo\ApprovePromoAction;
use App\Actions\Promo\CreatePromoAction;
use App\Data\ApprovePromoData;
use App\Data\CreatePromoData;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;

class PromoPlacementPaymentTest extends PromoDatabaseTestCase
{
    use AssertsMoney;

    /**
     * @return array<string, array{int, int, int, int}>
     */
    public static function mixedPayments(): array
    {
        return [
            'bonuses pay a part' => [1000, 20, 0, 5000],
            'bonuses pay everything' => [1000, 100, 30, 0],
            'an incomplete rouble takes a whole bonus' => [1007, 100, 29, 0],
            'an incomplete rouble is paid with money when the bonuses are spent' => [1007, 70, 0, 49],
            'there are no bonuses' => [1000, 0, 0, 7000],
        ];
    }

    public function test_paid_placement_is_charged_once_and_does_not_sum_the_history(): void
    {
        $user = $this->createUserWithTakenSlot(10000);
        $sums = 0;
        DB::listen(static function (QueryExecuted $query) use (&$sums): void {
            $sums += (int) (preg_match('/\bsum\(/i', $query->sql) === 1);
        });

        $promo = CreatePromoAction::run($this->placement($user));
        $this->assertMoney($user, balance: 10000, ledger: 10000);
        $this->approve($promo);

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

    #[DataProvider('mixedPayments')]
    public function test_bonuses_pay_first_and_money_pays_the_rest(int $dailyPrice, int $bonuses, int $bonusesLeft, int $charged): void
    {
        $user = $this->createUserWithTakenSlot(10000, $bonuses, $dailyPrice);

        $promo = CreatePromoAction::run($this->placement($user, useBonusBalance: true, money: $charged, bonuses: $bonuses - $bonusesLeft));
        $this->assertSame($charged, $user->refresh()->reservedBalance()->toCents());
        $this->assertSame($bonuses - $bonusesLeft, $user->reservedBonuses());
        $this->approve($promo);

        $this->assertMoney($user, balance: 10000 - $charged, ledger: 10000 - $charged);
        $this->assertSame($bonusesLeft, $user->bonus_balance);
    }

    public function test_bonuses_are_kept_when_the_user_does_not_choose_them(): void
    {
        $user = $this->createUserWithTakenSlot(10000, bonuses: 20);

        $this->approve(CreatePromoAction::run($this->placement($user)));

        $this->assertMoney($user, balance: 3000, ledger: 3000);
        $this->assertSame(20, $user->bonus_balance);
    }

    public function test_bonuses_are_kept_when_the_money_is_not_enough_for_the_rest(): void
    {
        $user = $this->createUserWithTakenSlot(4999, bonuses: 20);

        try {
            CreatePromoAction::run($this->placement($user, useBonusBalance: true, money: 5000, bonuses: 20));
            $this->fail('The placement was accepted without money.');
        } catch (ValidationException $e) {
            $this->assertSame(
                ['balance' => ["Недостаточно средств. Требуется: 50,00\u{A0}₽, доступно: 49,99\u{A0}₽"]],
                $e->errors(),
            );
        }

        $this->assertSame(1, $user->promos()->count());
        $this->assertMoney($user, balance: 4999, ledger: 4999);
        $this->assertSame(20, $user->bonus_balance);
    }

    public function test_promo_that_cannot_be_saved_returns_the_money_and_the_bonuses(): void
    {
        $user = $this->createUserWithTakenSlot(10000, bonuses: 20);
        Promo::creating(static fn () => throw new LogicException('The promo cannot be saved.'));

        try {
            CreatePromoAction::run($this->placement($user, useBonusBalance: true, money: 5000, bonuses: 20));
            $this->fail('The promo was saved.');
        } catch (LogicException $e) {
            $this->assertSame('The promo cannot be saved.', $e->getMessage());
        }

        $this->assertMoney($user, balance: 10000, ledger: 10000);
        $this->assertSame(20, $user->bonus_balance);
        $this->assertSame(0, $user->reservedBalance()->toCents());
        $this->assertSame(0, $user->reservedBonuses());
    }

    private function approve(Promo $promo): void
    {
        ApprovePromoAction::run(new ApprovePromoData($promo->id, $this->createOwner()->id, revision: 1));
    }

    private function createUserWithTakenSlot(int $funds, int $bonuses = 0, int $dailyPrice = 1000): User
    {
        /** @var User $user */
        $user = User::factory()
            ->withFunds($funds)
            ->for(TariffPlan::factory()->state(['ads_count' => 1, 'extra_ad_price' => $dailyPrice]), 'tariffPlan')
            ->has(Promo::factory()->active(), 'promos')
            ->create(['bonus_balance' => $bonuses]);

        return $user;
    }

    /**
     * @param  int  $money  The price that the form has shown, in kopecks
     * @param  int  $bonuses  The bonuses that the form has shown
     */
    private function placement(User $user, bool $useBonusBalance = false, int $money = 7000, int $bonuses = 0): CreatePromoData
    {
        return CreatePromoData::from([
            ...$this->validInput(),
            'title' => 'Платная акция',
            'user_id' => $user->id,
            'use_bonus_balance' => $useBonusBalance,
            'expected_money' => $money,
            'expected_bonuses' => $bonuses,
            'is_draft' => false,
        ]);
    }
}
