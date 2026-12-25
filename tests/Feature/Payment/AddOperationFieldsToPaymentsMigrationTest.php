<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Payment\CompensatePaymentAction;
use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\AssertsMoney;
use Tests\TestCase;

/**
 * MySQL commits the test transaction on a schema change, so RefreshDatabase cannot be used here.
 */
class AddOperationFieldsToPaymentsMigrationTest extends TestCase
{
    use AssertsMoney;
    use DatabaseMigrations;

    private const array MIGRATION = ['--path' => 'database/migrations/2026_12_25_141618_add_operation_fields_to_payments_table.php', '--force' => true];

    /**
     * Leaves the tested migration alone in the last batch. DatabaseMigrations rolls that batch back,
     * and older migrations of this project cannot be rolled back on SQLite.
     */
    #[Override]
    protected function tearDown(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        parent::tearDown();
    }

    public function test_migration_keeps_old_payments_and_balances(): void
    {
        Artisan::call('migrate:rollback', self::MIGRATION);
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create(['balance' => 0]);
        $before = $this->storedPayments();

        $this->assertSame(0, Artisan::call('migrate', self::MIGRATION));

        $newColumns = ['operation_key' => null, 'compensates_payment_id' => null, 'author_id' => null];
        $this->assertEquals(array_map(static fn (array $row): array => [...$row, ...$newColumns], $before), $this->storedPayments());
        $this->assertMoney($user, balance: 0, ledger: 10000);
    }

    public function test_payment_without_a_key_works_before_the_migration(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        Artisan::call('migrate:rollback', self::MIGRATION);

        CreatePaymentAction::run(new PaymentData($user->id, MoneyValueObject::fromCents(7000), PaymentType::OUTGOING, 'Размещение'));

        $this->assertMoney($user, balance: 3000, ledger: 3000);
    }

    public function test_rollback_keeps_the_compensation_in_the_history(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $payment = $user->payments()->sole();
        CompensatePaymentAction::run($payment, 'Ошибка', $user->id);

        $this->assertSame(0, Artisan::call('migrate:rollback', self::MIGRATION));

        $this->assertFalse(Schema::hasColumn('payments', 'compensates_payment_id'));
        $this->assertDatabaseHas('payments', ['amount' => 10000, 'type' => 'Списание', 'description' => "Компенсация платежа №{$payment->id}: Ошибка"]);
        $this->assertMoney($user, balance: 0, ledger: 0);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function storedPayments(): array
    {
        return array_values(DB::table('payments')->orderBy('id')->get()->map(static fn (object $row): array => (array) $row)->all());
    }
}
