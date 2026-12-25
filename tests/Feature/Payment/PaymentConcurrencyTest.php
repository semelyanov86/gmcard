<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AssertsMoney;
use Tests\TestCase;

/**
 * Runs the operations in separate processes with their own connections. The test holds the lock of the
 * user until they all wait for it, so they really compete instead of running one after another.
 */
class PaymentConcurrencyTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;

    private const int TIMEOUT_SECONDS = 15;

    /**
     * Other connections do not see an open test transaction.
     *
     * @var list<string>
     */
    protected array $connectionsToTransact = [];

    /**
     * The next test class starts with a clean database, whatever is left here.
     */
    #[Override]
    public static function tearDownAfterClass(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDownAfterClass();
    }

    #[Override]
    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') === 'sqlite') {
            $this->markTestSkipped('SQLite has no row locks.');
        }

        parent::setUp();
        Sleep::fake(false);
    }

    /**
     * @return array<string, array{list<string>, list<int>, int, int}>
     */
    public static function competingPayments(): array
    {
        return [
            'two charges when the money is enough for one' => [['60', 'outgoing'], [0, 1], 4000, 2],
            'one operation sent twice' => [['60', 'incoming', '--key=bank-1'], [0, 0], 16000, 2],
        ];
    }

    /**
     * @param  list<string>  $arguments
     * @param  list<int>  $exitCodes
     */
    #[DataProvider('competingPayments')]
    public function test_simultaneous_payments_do_not_spend_or_add_money_twice(array $arguments, array $exitCodes, int $balance, int $payments): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        [$amount, $type] = $arguments;
        $command = ['user:add-payment', (string) $user->id, $amount, $type, 'Синтетический платёж', ...array_slice($arguments, 2)];

        DB::beginTransaction();
        User::query()->lockForUpdate()->findOrFail($user->id);
        $processes = [$this->startArtisan($command), $this->startArtisan($command)];
        $this->waitUntilBlocked(...$processes);
        DB::commit();

        $codes = array_map(static fn (InvokedProcess $process): ?int => $process->wait()->exitCode(), $processes);
        sort($codes);
        $this->assertSame($exitCodes, $codes);
        $this->assertSame($payments, $user->payments()->count());
        $this->assertMoney($user, balance: $balance, ledger: $balance);
    }

    public function test_recalculation_does_not_lose_a_simultaneous_deposit(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create(['balance' => 0]);

        DB::beginTransaction();
        CreatePaymentAction::run(new PaymentData($user->id, MoneyValueObject::fromCents(2500), PaymentType::INCOMING, 'Синтетический платёж'));
        $recalculation = $this->startArtisan(['user:recalc-balances', '--apply', "--user={$user->id}"]);
        $this->waitUntilBlocked($recalculation);
        DB::commit();

        $this->assertSame(0, $recalculation->wait()->exitCode());
        $this->assertMoney($user, balance: 12500, ledger: 12500);
    }

    /**
     * The database is passed explicitly, so the process never uses the one from .env.
     *
     * @param  list<string>  $command
     */
    private function startArtisan(array $command): InvokedProcess
    {
        $connection = DB::connection();
        $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => $connection->getName(), 'DB_URL' => ''];

        foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
            $value = $connection->getConfig($key);
            $env['DB_' . mb_strtoupper($key)] = is_scalar($value) ? (string) $value : '';
        }

        return Process::path(base_path())
            ->env($env)
            ->timeout(self::TIMEOUT_SECONDS)
            ->start([PHP_BINARY, 'artisan', ...$command]);
    }

    private function waitUntilBlocked(InvokedProcess ...$processes): void
    {
        $deadline = microtime(true) + self::TIMEOUT_SECONDS;

        while ($this->countBlockedConnections() < count($processes)) {
            $finished = array_filter($processes, static fn (InvokedProcess $process): bool => ! $process->running());

            if ($finished !== [] || microtime(true) > $deadline) {
                DB::rollBack();
                $output = implode("\n", array_map(static fn (InvokedProcess $process): string => $process->output() . $process->errorOutput(), $finished));
                $this->fail("The processes did not wait for the lock of the user.\n{$output}");
            }

            Sleep::usleep(50_000);
        }
    }

    private function countBlockedConnections(): int
    {
        if (DB::getDriverName() === 'pgsql') {
            // Otherwise the open transaction keeps showing the first result.
            DB::select('SELECT pg_stat_clear_snapshot()');

            return DB::table('pg_stat_activity')
                ->whereRaw('datname = current_database()')
                ->where('wait_event_type', 'Lock')
                ->count();
        }

        // A query that runs for a second can only be waiting here.
        return DB::table('information_schema.processlist')
            ->whereRaw('id <> CONNECTION_ID() AND db = DATABASE()')
            ->where('command', '<>', 'Sleep')
            ->where('time', '>=', 1)
            ->count();
    }
}
