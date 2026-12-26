<?php

declare(strict_types=1);

namespace Tests\Feature\Services\CRM;

use App\Exceptions\CrmSyncException;
use App\Models\CrmSync;
use App\Models\User;
use App\Services\CRM\CrmSyncLifecycle;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\RunsCompetingProcesses;
use Tests\TestCase;

class CrmSyncConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use RunsCompetingProcesses;

    public function test_only_one_of_two_simultaneous_jobs_gets_the_sync(): void
    {
        $sync = CrmSync::factory()->createOne();
        $processes = [];

        $this->compete(
            static fn (): CrmSync => CrmSync::query()->lockForUpdate()->findOrFail($sync->id),
            function () use (&$processes, $sync): array {
                return $processes = [$this->startClaim($sync->user_id), $this->startClaim($sync->user_id)];
            },
        );

        $output = implode('', array_map(static fn (InvokedProcess $process): string => $process->output(), $processes));
        $this->assertSame([1, 1], [mb_substr_count($output, 'claimed'), mb_substr_count($output, 'busy')], $output);
        $this->assertSame(1, $sync->refresh()->attempts);
    }

    /**
     * Only claims, so no process can reach the CRM.
     */
    private function startClaim(int $userId): InvokedProcess
    {
        return $this->startClosure(static function () use ($userId): void {
            try {
                $sync = resolve(CrmSyncLifecycle::class)->claim(User::query()->findOrFail($userId));
                fwrite(STDOUT, $sync === null ? 'nothing' : 'claimed');
            } catch (CrmSyncException) {
                fwrite(STDOUT, 'busy');
            }
        });
    }
}
