<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Promo\ApprovePromoAction;
use App\Actions\Promo\CreatePromoAction;
use App\Actions\Promo\DeletePromoAction;
use App\Actions\Promo\DuplicatePromoAction;
use App\Actions\Promo\RestartPromosAction;
use App\Actions\Promo\UpdatePromoAction;
use App\Data\ApprovePromoData;
use App\Data\CreatePromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoPlacementStatus;
use App\Enums\Promo\PromoState;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\TariffPlan;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;
use Tests\RunsCompetingProcesses;

/**
 * The owner has 100 ₽ and a plan with one free place, a day above it costs 10 ₽.
 */
class PromoPlacementConcurrencyTest extends PromoDatabaseTestCase
{
    use AssertsMoney;
    use RunsCompetingProcesses;

    private User $user;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        /** @var User $user */
        $user = User::factory()
            ->withFunds(10000)
            ->for(TariffPlan::factory()->state(['ads_count' => 1, 'extra_ad_price' => 1000]), 'tariffPlan')
            ->create(['bonus_balance' => 100]);
        $this->user = $user;
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function waysToSubmit(): array
    {
        return ['directly' => [false], 'through a draft' => [true]];
    }

    #[DataProvider('waysToSubmit')]
    public function test_only_one_of_two_simultaneous_submissions_takes_the_free_place(bool $throughDraft): void
    {
        $this->competeForTheUser($this->submission($throughDraft), $this->submission($throughDraft));

        $this->assertSame(1, $this->user->pendingPromos()->count());
        $this->assertSame(1, $this->placements()->count());
        $this->assertReserved(money: 0, bonuses: 0);
    }

    public function test_simultaneous_placements_do_not_reserve_the_same_bonuses(): void
    {
        $this->takeFreePlace();
        // 70 roubles each: the first is paid by bonuses, the price of the second has changed because of it.
        $placement = $this->form(['use_bonus_balance' => true, 'expected_money' => 0, 'expected_bonuses' => 70]);
        $operation = static fn (): Promo => CreatePromoAction::run($placement);

        $this->competeForTheUser($operation, $operation);

        $this->assertSame(1, $this->user->pendingPromos()->count());
        $this->assertReserved(money: 0, bonuses: 70);
    }

    public function test_simultaneous_placements_do_not_reserve_the_same_money(): void
    {
        $this->takeFreePlace();
        $placement = $this->form(['expected_money' => 7000]);
        $operation = static fn (): Promo => CreatePromoAction::run($placement);

        $this->competeForTheUser($operation, $operation);

        $this->assertSame(1, $this->user->pendingPromos()->count());
        $this->assertReserved(money: 7000, bonuses: 0);
    }

    public function test_simultaneous_repetitions_of_one_request_are_applied_once(): void
    {
        $this->takeFreePlace();
        $placement = $this->form(['duration_days' => 2, 'expected_money' => 2000, 'submission_key' => 'request-1']);
        $operation = static fn (): Promo => CreatePromoAction::run($placement);

        $this->competeForTheUser($operation, $operation);

        $this->assertSame(1, $this->user->pendingPromos()->count());
        $this->assertReserved(money: 2000, bonuses: 0);
    }

    public function test_simultaneous_approvals_charge_once(): void
    {
        $promo = $this->submitPaidPromo();
        $approval = new ApprovePromoData($promo->id, $this->createOwner()->id, revision: 1);
        $operation = static fn (): Promo => ApprovePromoAction::run($approval);

        $this->competeForTheUser($operation, $operation);

        $this->assertMoney($this->user, balance: 3000, ledger: 3000);
        $this->assertSame(0, $this->user->reservedBalance()->toCents());
        $this->assertSame(PromoPlacementStatus::SETTLED, $this->placements()->sole()->status);
    }

    /**
     * Whatever comes first, the money is either charged for a published promo or free.
     */
    public function test_simultaneous_approval_and_deletion_leave_no_reserve(): void
    {
        $promo = $this->submitPaidPromo();
        $approval = new ApprovePromoData($promo->id, $this->createOwner()->id, revision: 1);

        $this->competeForTheUser(
            static fn (): Promo => ApprovePromoAction::run($approval),
            static fn (): bool => DeletePromoAction::run($promo),
        );

        $isCharged = $this->placements()->sole()->status === PromoPlacementStatus::SETTLED;
        $this->assertNull($promo->fresh());
        $this->assertMoney($this->user, balance: $isCharged ? 3000 : 10000, ledger: $isCharged ? 3000 : 10000);
        $this->assertSame(0, $this->user->reservedBalance()->toCents());
    }

    /**
     * Whatever comes first, a promo that its owner took back is a draft, and the money is either charged or free.
     */
    public function test_simultaneous_approval_and_withdrawal_leave_no_reserve(): void
    {
        $promo = $this->submitPaidPromo();
        $approval = new ApprovePromoData($promo->id, $this->createOwner()->id, revision: 1);
        $withdrawal = $this->form(['id' => $promo->id, 'is_draft' => true]);

        $this->competeForTheUser(
            static fn (): Promo => ApprovePromoAction::run($approval),
            static fn (): Promo => UpdatePromoAction::run($withdrawal),
        );

        $isCharged = $this->placements()->sole()->status === PromoPlacementStatus::SETTLED;
        $this->assertSame(PromoModerationStatus::DRAFT, $promo->refresh()->moderation_status);
        $this->assertNull($promo->approved_at);
        $this->assertSame($isCharged, $promo->started_at !== null);
        $this->assertMoney($this->user, balance: $isCharged ? 3000 : 10000, ledger: $isCharged ? 3000 : 10000);
        $this->assertSame(0, $this->user->reservedBalance()->toCents());
    }

    /**
     * A copy used to lock the promo before its owner, and a change does it the other way round.
     */
    public function test_simultaneous_copy_and_change_do_not_block_each_other(): void
    {
        $promo = $this->submitPaidPromo();
        $userId = $this->user->id;
        assert($userId > 0);
        $change = $this->form(['id' => $promo->id, 'title' => 'Новое название', 'expected_money' => 7000]);

        $this->competeForTheUser(
            static fn (): Promo => DuplicatePromoAction::run($promo, $userId),
            static fn (): Promo => UpdatePromoAction::run($change),
        );

        $this->assertSame('Новое название', $promo->refresh()->name);
        $this->assertSame(1, $this->user->draftPromos()->count());
        $this->assertReserved(money: 7000, bonuses: 0);
    }

    public function test_simultaneous_restarts_start_one_placement(): void
    {
        $this->user->tariffPlan()->update(['auto_restart_enabled' => true]);
        $promo = Promo::factory()->completed()->createOne(['user_id' => $this->user->id, 'restart_after_finish_days' => 5]);
        $operation = static fn (): int => RestartPromosAction::run();

        $this->competeForTheUser($operation, $operation);

        $this->assertSame(1, $this->placements()->count());
        $this->assertSame(PromoState::ACTIVE, $promo->refresh()->state());
        // The run that came second must not take the new term for a missing free place.
        $this->assertNull($promo->restart_skip_reason);
    }

    /**
     * @param  Closure(): mixed  ...$operations
     */
    private function competeForTheUser(Closure ...$operations): void
    {
        $this->compete(
            fn (): User => User::query()->lockForUpdate()->findOrFail($this->user->id),
            fn (): array => array_map($this->startClosure(...), array_values($operations)),
        );
    }

    /**
     * @return Closure(): Promo
     */
    private function submission(bool $throughDraft): Closure
    {
        if (! $throughDraft) {
            $form = $this->form();

            return static fn (): Promo => CreatePromoAction::run($form);
        }

        $draft = CreatePromoAction::run($this->form(['is_draft' => true]));
        $form = $this->form(['id' => $draft->id]);

        return static fn (): Promo => UpdatePromoAction::run($form);
    }

    private function submitPaidPromo(): Promo
    {
        $this->takeFreePlace();

        return CreatePromoAction::run($this->form(['expected_money' => 7000]));
    }

    /**
     * The database keeps the placements of the other tests of this class.
     *
     * @return Builder<PromoPlacement>
     */
    private function placements(): Builder
    {
        return PromoPlacement::query()->where('user_id', $this->user->id);
    }

    private function takeFreePlace(): void
    {
        Promo::factory()->active()->create(['user_id' => $this->user->id, 'show_on_home' => false]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function form(array $input = []): CreatePromoData
    {
        return CreatePromoData::from([
            ...$this->validInput(),
            'user_id' => $this->user->id,
            'is_draft' => false,
            ...$input,
        ]);
    }

    /**
     * Nothing is charged before the approval.
     */
    private function assertReserved(int $money, int $bonuses): void
    {
        $this->assertMoney($this->user, balance: 10000, ledger: 10000);
        $this->assertSame(100, $this->user->bonus_balance);
        $this->assertSame($money, $this->user->reservedBalance()->toCents());
        $this->assertSame($bonuses, $this->user->reservedBonuses());
    }
}
