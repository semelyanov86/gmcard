<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\VirtualBalance;

use App\Actions\VirtualBalance\CreditVirtualBalanceAction;
use App\Actions\VirtualBalance\RecalculateVirtualBalanceAction;
use App\Data\VirtualBalanceData;
use App\Enums\PaymentType;
use App\Models\User;
use App\Models\VirtualBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\RunsCompetingProcesses;
use Tests\TestCase;

class VirtualBalanceConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use RunsCompetingProcesses;

    /**
     * @return array<string, array{string, string, list<int>, int}>
     */
    public static function competingOperations(): array
    {
        return [
            'two credits' => ['create:credit-balance', '25', [0, 0], 150],
            'two debits when the points are enough for one' => ['create:debit-balance', '60', [0, 1], 40],
        ];
    }

    public function test_recalculation_does_not_lose_a_simultaneous_credit(): void
    {
        // The stored points are wrong, so the recalculation has something to write.
        $user = $this->createUserWithPoints(100, stored: 0);

        $codes = $this->compete(
            fn (): VirtualBalance => $this->credit($user, 25),
            fn (): array => [$this->startArtisan(['create:recalculate-balance', (string) $user->id])],
        );

        $this->assertSame([0], $codes);
        $this->assertPoints($user, 125);
    }

    /**
     * @param  list<int>  $exitCodes
     */
    #[DataProvider('competingOperations')]
    public function test_simultaneous_operations_are_all_counted_and_do_not_spend_points_twice(string $command, string $amount, array $exitCodes, int $points): void
    {
        $user = $this->createUserWithPoints(100);
        $command = [$command, (string) $user->id, $amount];

        $codes = $this->compete(
            static fn (): User => User::query()->lockForUpdate()->findOrFail($user->id),
            fn (): array => [$this->startArtisan($command), $this->startArtisan($command)],
        );

        $this->assertSame($exitCodes, $codes);
        $this->assertPoints($user, $points);
    }

    public function test_debit_does_not_spend_points_of_a_credit_that_was_rolled_back(): void
    {
        $user = $this->createUserWithPoints(100);

        $codes = $this->compete(
            fn (): VirtualBalance => $this->credit($user, 25),
            fn (): array => [$this->startArtisan(['create:debit-balance', (string) $user->id, '120'])],
            commit: false,
        );

        $this->assertSame([1], $codes);
        $this->assertPoints($user, 100);
    }

    /**
     * The first read of a MySQL transaction fixes what its ordinary queries see, a lock taken later does not change that.
     */
    public function test_recalculation_inside_an_older_transaction_sees_a_credit_committed_later(): void
    {
        $user = $this->createUserWithPoints(100);

        DB::transaction(function () use ($user): void {
            $this->assertSame(1, $user->virtualBalances()->count());
            $credit = $this->startArtisan(['create:credit-balance', (string) $user->id, '25'])->wait();
            $this->assertSame(0, $credit->exitCode(), $credit->output());

            RecalculateVirtualBalanceAction::run($user->id);
        });

        $this->assertPoints($user, 125);
    }

    private function createUserWithPoints(int $points, ?int $stored = null): User
    {
        /** @var User $user */
        $user = User::factory()->create(['virtual_balance' => $stored ?? $points]);
        VirtualBalance::factory()->create(['user_id' => $user->id, 'amount' => $points, 'type' => PaymentType::INCOMING]);

        return $user;
    }

    private function credit(User $user, int $points): VirtualBalance
    {
        return CreditVirtualBalanceAction::run(new VirtualBalanceData($user->id, now()->toImmutable(), $points, PaymentType::INCOMING));
    }

    /**
     * Compares the stored points with the sum of the operations.
     */
    private function assertPoints(User $user, int $points): void
    {
        $incoming = $user->virtualBalances()->where('type', PaymentType::INCOMING)->sum('amount');
        $outgoing = $user->virtualBalances()->where('type', PaymentType::OUTGOING)->sum('amount');

        $this->assertSame(
            ['stored' => $points, 'operations' => $points],
            ['stored' => $user->refresh()->virtual_balance, 'operations' => (int) $incoming - (int) $outgoing],
        );
    }
}
