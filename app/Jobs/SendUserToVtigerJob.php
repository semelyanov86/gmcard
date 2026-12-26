<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\User\SendUserToVtigerAction;
use App\Exceptions\CrmSyncException;
use App\Exceptions\VtigerCrmException;
use App\Models\CrmSync;
use App\Models\User;
use App\Services\CRM\CrmSyncLifecycle;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Jobs\SyncJob;
use Throwable;

final class SendUserToVtigerJob implements ShouldQueue
{
    use Queueable;

    /** The last attempt is about 16 hours after the first one, see backoff(). */
    public int $tries = 8;

    /** Six requests to the CRM fit in. It has to stay below retry_after of the queue, which is 90 seconds. */
    public int $timeout = 75;

    public function __construct(
        protected int $userId
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600, 10800, 21600, 21600];
    }

    /**
     * @throws CrmSyncException
     * @throws Throwable
     */
    public function handle(): void
    {
        if (! CrmSync::isTableReady()) {
            $this->waitForTable();

            return;
        }

        $user = User::find($this->userId);

        if ($user === null) {
            return;
        }

        try {
            SendUserToVtigerAction::run($user);
        } catch (VtigerCrmException $e) {
            // The log leaves out the data that the CRM quotes. The table failed_jobs would store it, so the queue gets
            // another exception.
            report($e);
            $failure = CrmSyncException::crmFailed($e);

            if (! $e->isPermanent()) {
                throw $failure;
            }

            $this->fail($failure);
        }
    }

    public function failed(?Throwable $exception): void
    {
        if (CrmSync::isTableReady()) {
            resolve(CrmSyncLifecycle::class)->fail($this->userId, $exception);
        }
    }

    /**
     * A deploy replaces the code before it migrates the database. A release would use up the attempts, and a job of the
     * previous release may have only one, so a new job takes over. The sync queue has no delay and would never end.
     */
    private function waitForTable(): void
    {
        if (! $this->job instanceof SyncJob) {
            dispatch(new self($this->userId)->delay(60));
        }
    }
}
