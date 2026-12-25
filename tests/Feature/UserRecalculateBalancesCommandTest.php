<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\AssertsMoney;
use Tests\TestCase;

class UserRecalculateBalancesCommandTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;

    public function test_shows_differences_and_changes_nothing(): void
    {
        /** @var User $missingDeposit */
        $missingDeposit = User::factory()->withFunds(10000)->create(['balance' => 0]);
        /** @var User $typedBalance */
        $typedBalance = User::factory()->create(['balance' => 5000]);
        User::factory()->withFunds(3000)->create();
        User::factory()->create(['balance' => null]);

        // One user per chunk, so the differences of every chunk have to be collected.
        $this->assertSame(0, Artisan::call('user:recalc-balances', ['--chunk' => '1']));

        $output = preg_replace('/[ \x{A0}]+/u', ' ', Artisan::output());
        $this->assertIsString($output);
        $this->assertStringContainsString("| {$missingDeposit->id} | 0,00 ₽ | 100,00 ₽ | 100,00 ₽ |", $output);
        $this->assertStringContainsString("| {$typedBalance->id} | 50,00 ₽ | 0,00 ₽ | -50,00 ₽ |", $output);
        $this->assertStringContainsString('Расхождений: 2. Ничего не изменено.', $output);

        $this->assertMoney($missingDeposit, balance: 0, ledger: 10000);
        $this->assertMoney($typedBalance, balance: 5000, ledger: 0);
    }

    public function test_apply_corrects_only_the_named_users_without_new_payments(): void
    {
        /** @var User $named */
        $named = User::factory()->withFunds(10000)->create(['balance' => 0]);
        /** @var User $alsoNamed */
        $alsoNamed = User::factory()->create(['balance' => 5000]);
        /** @var User $other */
        $other = User::factory()->withFunds(3000)->create(['balance' => 0]);

        $this->artisan('user:recalc-balances', ['--apply' => true, '--user' => [(string) $named->id, (string) $alsoNamed->id]])
            ->assertExitCode(0);

        $this->assertMoney($named, balance: 10000, ledger: 10000);
        $this->assertMoney($alsoNamed, balance: 0, ledger: 0);
        $this->assertMoney($other, balance: 0, ledger: 3000);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_apply_without_users_is_refused(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create(['balance' => 0]);

        $this->artisan('user:recalc-balances', ['--apply' => true])->assertExitCode(1);

        $this->assertMoney($user, balance: 0, ledger: 10000);
    }

    public function test_unknown_users_are_refused_before_any_change(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create(['balance' => 0]);

        $exitCode = Artisan::call('user:recalc-balances', ['--apply' => true, '--user' => [(string) $user->id, '999999', 'abc']]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Нет таких пользователей: 999999, abc', Artisan::output());
        $this->assertMoney($user, balance: 0, ledger: 10000);
    }

    public function test_reports_no_differences_when_the_payments_match(): void
    {
        User::factory()->withFunds(10000)->create();

        $this->assertSame(0, Artisan::call('user:recalc-balances'));
        $this->assertStringContainsString('Расхождений нет.', Artisan::output());
    }
}
