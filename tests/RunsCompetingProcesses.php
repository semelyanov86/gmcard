<?php

declare(strict_types=1);

namespace Tests;

use Closure;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Laravel\SerializableClosure\SerializableClosure;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;

/**
 * Runs operations in separate processes with their own connections. The test holds the lock of the
 * user until they all wait for it, so they really compete instead of running one after another.
 */
trait RunsCompetingProcesses
{
    private const int TIMEOUT_SECONDS = 15;

    /**
     * Other connections do not see an open test transaction.
     *
     * @var list<string>
     */
    protected array $connectionsToTransact = [];

    #[BeforeClass]
    final public static function requireRowLocks(): void
    {
        if (getenv('DB_CONNECTION') === 'sqlite') {
            self::markTestSkipped('SQLite has no row locks.');
        }
    }

    /**
     * The next test class starts with a clean database, whatever is left here.
     */
    #[AfterClass]
    final public static function forgetMigratedDatabase(): void
    {
        RefreshDatabaseState::$migrated = false;
    }

    /**
     * Starts the processes inside a transaction of the test and lets them go on when all of them wait for it.
     *
     * @param  Closure(): mixed  $holdLock  Has to lock the row that the processes need
     * @param  Closure(): list<InvokedProcess>  $start
     * @param  bool  $commit  False rolls back what $holdLock did, so the processes do not find it
     * @return list<int|null> Exit codes in ascending order
     */
    private function compete(Closure $holdLock, Closure $start, bool $commit = true): array
    {
        Sleep::fake(false);
        DB::beginTransaction();

        try {
            $holdLock();
            $processes = $start();
            $this->waitUntilBlocked($processes);
            $commit ? DB::commit() : DB::rollBack();
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }

        $codes = array_map(static fn (InvokedProcess $process): ?int => $process->wait()->exitCode(), $processes);
        sort($codes);

        return $codes;
    }

    /**
     * The database is passed explicitly, so the process never uses the one from .env.
     *
     * @param  list<string>  $command
     * @param  array<string, string>  $env
     */
    private function startArtisan(array $command, array $env = []): InvokedProcess
    {
        $connection = DB::connection();
        $env += ['APP_ENV' => 'testing', 'DB_CONNECTION' => (string) $connection->getName(), 'DB_URL' => ''];

        foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
            $value = $connection->getConfig($key);
            $env['DB_' . mb_strtoupper($key)] = is_scalar($value) ? (string) $value : '';
        }

        return Process::path(base_path())
            ->env($env)
            ->timeout(self::TIMEOUT_SECONDS)
            ->start([PHP_BINARY, 'artisan', ...$command]);
    }

    /**
     * For operations that have no command of their own. The exit code does not tell about an exception.
     *
     * @param  array<string, string>  $env
     */
    private function startClosure(Closure $operation, array $env = []): InvokedProcess
    {
        return $this->startArtisan(['invoke-serialized-closure'], $env + [
            'LARAVEL_INVOKABLE_CLOSURE' => base64_encode(serialize(new SerializableClosure($operation))),
        ]);
    }

    /**
     * @param  list<InvokedProcess>  $processes
     */
    private function waitUntilBlocked(array $processes): void
    {
        $deadline = microtime(true) + self::TIMEOUT_SECONDS;

        while ($this->countBlockedConnections() < count($processes)) {
            $finished = array_filter($processes, static fn (InvokedProcess $process): bool => ! $process->running());

            if ($finished !== [] || microtime(true) > $deadline) {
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
