<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AssertsMoney;
use Tests\TestCase;

class UserAddPaymentCommandTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAmounts(): array
    {
        return [
            'text' => ['invalid'],
            'exponent' => ['1e3'],
            'part of a kopeck' => ['99.999'],
            'zero' => ['0'],
        ];
    }

    public function test_creates_incoming_payment_via_command(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '100.50',
            'type' => 'incoming',
            'description' => 'Test payment',
        ])
            ->assertExitCode(0);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'amount' => 10050,
            'type' => 'Поступление',
            'description' => 'Test payment',
        ]);

        $user->refresh();
        $this->assertSame(10050, $user->getRawOriginal('balance'));
    }

    public function test_creates_outgoing_payment_via_command(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '50',
            'type' => 'outgoing',
            'description' => 'Test withdrawal',
        ])
            ->assertExitCode(0);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'amount' => 5000,
            'type' => 'Списание',
        ]);

        $user->refresh();
        $this->assertSame(5000, $user->getRawOriginal('balance'));
    }

    public function test_supports_russian_type_names(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '100',
            'type' => 'Поступление',
            'description' => 'Russian type',
        ])
            ->assertExitCode(0);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'type' => 'Поступление',
        ]);
    }

    public function test_fails_when_user_not_found(): void
    {
        $this->artisan('user:add-payment', [
            'user_id' => 999999,
            'amount' => '100',
            'type' => 'incoming',
            'description' => 'Test',
        ])
            ->assertExitCode(1);
    }

    #[DataProvider('invalidAmounts')]
    public function test_fails_with_invalid_amount(string $amount): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => $amount,
            'type' => 'incoming',
            'description' => 'Test',
        ])
            ->assertExitCode(1);
    }

    public function test_fails_with_negative_amount(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '-100',
            'type' => 'incoming',
            'description' => 'Test',
        ])
            ->assertExitCode(1);
    }

    public function test_fails_with_invalid_type(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '100',
            'type' => 'invalid_type',
            'description' => 'Test',
        ])
            ->assertExitCode(1);
    }

    public function test_fails_when_insufficient_funds(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 5000]);

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '100',
            'type' => 'outgoing',
            'description' => 'Too much',
        ])
            ->assertExitCode(1);

        $user->refresh();
        $this->assertSame(5000, $user->getRawOriginal('balance'));
    }

    public function test_accepts_custom_transaction_id(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '100',
            'type' => 'incoming',
            'description' => 'Test',
            '--tx' => '12345',
        ])
            ->assertExitCode(0);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'transaction_id' => 12345,
        ]);
    }

    public function test_fails_with_invalid_transaction_id(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '100',
            'type' => 'incoming',
            'description' => 'Test',
            '--tx' => 'invalid',
        ])
            ->assertExitCode(1);
    }

    public function test_does_not_correct_an_old_difference(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(3000)->create(['balance' => 5000]);

        $exitCode = Artisan::call('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '10',
            'type' => 'incoming',
            'description' => 'Test',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("Баланс: 60,00\u{A0}₽", Artisan::output());
        $this->assertMoney($user, balance: 6000, ledger: 4000);
    }

    public function test_repeated_key_does_not_add_a_second_payment(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        $arguments = ['user_id' => $user->id, 'amount' => '100', 'type' => 'incoming', 'description' => 'Test', '--key' => 'bank-1'];

        $firstExitCode = Artisan::call('user:add-payment', $arguments);
        $secondExitCode = Artisan::call('user:add-payment', $arguments);

        $this->assertSame([0, 0], [$firstExitCode, $secondExitCode]);
        $this->assertStringContainsString('Платёж уже был проведён с этим ключом', Artisan::output());
        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_displays_all_balance_information(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();

        $this->artisan('user:add-payment', [
            'user_id' => $user->id,
            'amount' => '20',
            'type' => 'outgoing',
            'description' => 'Test',
        ])
            ->assertExitCode(0);
    }
}
