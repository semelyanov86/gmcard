<?php

declare(strict_types=1);

namespace App\Services\CRM;

use App\Enums\CrmSyncStatus;
use App\Exceptions\CrmSyncException;
use App\Exceptions\VtigerCrmException;
use App\Jobs\SendUserToVtigerJob;
use App\Models\CrmSync;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Remembers how far a user has got into the CRM, so that every attempt goes on from the last confirmed step. Each step
 * is saved at once and no transaction waits for the CRM.
 */
final readonly class CrmSyncLifecycle
{
    /** Longer than the time limit of the job and shorter than retry_after of the queue. */
    private const int LEASE_SECONDS = 85;

    /** A request may go on in the CRM after its answer is lost, and until it ends the record cannot be found. */
    private const int REQUEST_MINUTES = 10;

    /** Longer than any interval between the attempts of the job, so such a sync has lost its job. */
    private const int STALE_HOURS = 7;

    /** Length of the column crm_syncs.last_error. */
    private const int MAX_REASON_LENGTH = 60;

    /**
     * Has to run in the transaction that creates the user. A repetition changes nothing.
     */
    public function open(int $userId): CrmSync
    {
        return CrmSync::query()->createOrFirst(['user_id' => $userId], [
            'status' => CrmSyncStatus::PENDING,
            'operation_key' => 'GMCARD-' . Str::ulid(),
        ]);
    }

    /**
     * Gives the sync to one job.
     *
     * @return CrmSync|null Null when there is nothing to send
     *
     * @throws CrmSyncException When another job works on it
     */
    public function claim(User $user): ?CrmSync
    {
        $sync = CrmSync::query()->where('user_id', $user->id)->first();

        if ($sync === null) {
            // Sent by a release that did not record the deals. Only an administrator decides to send such a user again.
            if ($user->crmid !== null) {
                return null;
            }

            $sync = $this->open($user->id);
        }

        if ($sync->status === CrmSyncStatus::COMPLETED) {
            return null;
        }

        $now = CarbonImmutable::now();
        $isClaimed = CrmSync::query()
            ->whereKey($sync->id)
            ->where('status', '<>', CrmSyncStatus::COMPLETED)
            ->where(static fn (Builder $query): Builder => $query->whereNull('leased_until')->orWhere('leased_until', '<=', $now))
            ->increment('attempts', 1, ['status' => CrmSyncStatus::PENDING, 'leased_until' => $now->addSeconds(self::LEASE_SECONDS)]);

        if ($isClaimed === 0) {
            throw CrmSyncException::busy();
        }

        $sync->refresh();

        // This release saves both ids together, so the contact comes from the previous one.
        if ($sync->contact_id === null && $user->crmid !== null) {
            $sync->update(['contact_id' => $user->crmid, 'from_previous_release' => true]);
        }

        return $sync;
    }

    /**
     * Has to be called right before the CRM is asked to create the contact.
     *
     * @throws CrmSyncException When the previous request may still create it
     */
    public function requestContact(CrmSync $sync): void
    {
        $this->assertAnswered($sync->contact_requested_at);
        $sync->update(['contact_requested_at' => CarbonImmutable::now()]);
    }

    /**
     * @throws Throwable
     */
    public function saveContact(CrmSync $sync, string $contactId): void
    {
        DB::transaction(static function () use ($sync, $contactId): void {
            $sync->update(['contact_id' => $contactId]);
            User::query()->whereKey($sync->user_id)->update(['crmid' => $contactId]);
        });
    }

    /**
     * Has to be called right before the CRM is asked to create the deal.
     *
     * @throws CrmSyncException When the previous request may still create it
     */
    public function requestDeal(CrmSync $sync): void
    {
        $this->assertAnswered($sync->deal_requested_at);
        $sync->update(['deal_requested_at' => CarbonImmutable::now()]);
    }

    public function complete(CrmSync $sync, string $dealId): void
    {
        $sync->update([
            'deal_id' => $dealId,
            'status' => CrmSyncStatus::COMPLETED,
            'leased_until' => null,
            'last_error' => null,
        ]);
    }

    /**
     * Lets the next attempt start. Goes past the model, because that would write the values of a save that has just
     * failed once more.
     */
    public function release(CrmSync $sync, Throwable $reason): void
    {
        CrmSync::query()->whereKey($sync->id)->update(['leased_until' => null, 'last_error' => $this->describe($reason)]);
    }

    /**
     * No attempts are left. A sync that another job has completed meanwhile, or is working on now, stays as it is.
     */
    public function fail(int $userId, ?Throwable $reason): void
    {
        if ($reason instanceof CrmSyncException && $reason->errorCode() === CrmSyncException::BUSY) {
            return;
        }

        CrmSync::query()
            ->where('user_id', $userId)
            ->where('status', '<>', CrmSyncStatus::COMPLETED)
            ->update(['status' => CrmSyncStatus::FAILED, 'leased_until' => null, 'last_error' => $this->describe($reason)]);
    }

    /**
     * Sends a user on the decision of an administrator: one whose sync has failed or one without a sync.
     *
     * @return bool False when the user is already sent or waits for it
     */
    public function send(int $userId): bool
    {
        if (! $this->open($userId)->wasRecentlyCreated && ! $this->reopen($userId)) {
            return false;
        }

        dispatch(new SendUserToVtigerJob($userId));

        return true;
    }

    /**
     * Gives new jobs to the syncs that have lost theirs, for example when the queue was not available.
     *
     * @return int How many
     */
    public function resumeStale(): int
    {
        $resumed = 0;
        $deadline = CarbonImmutable::now()->subHours(self::STALE_HOURS);
        $stale = CrmSync::query()->where('status', CrmSyncStatus::PENDING)->where('updated_at', '<=', $deadline);

        foreach ($stale->lazyById() as $sync) {
            // The next run in an hour has to skip it.
            $sync->touch();
            dispatch(new SendUserToVtigerJob($sync->user_id));
            $resumed++;
        }

        return $resumed;
    }

    /**
     * The messages of other exceptions may quote personal data, so only their class is kept.
     */
    private function describe(?Throwable $reason): string
    {
        return match (true) {
            $reason === null => 'UNKNOWN',
            $reason instanceof CrmSyncException, $reason instanceof VtigerCrmException => $reason->errorCode(),
            default => Str::substr(class_basename($reason), 0, self::MAX_REASON_LENGTH),
        };
    }

    private function reopen(int $userId): bool
    {
        return CrmSync::query()
            ->where('user_id', $userId)
            ->where('status', CrmSyncStatus::FAILED)
            ->update(['status' => CrmSyncStatus::PENDING, 'last_error' => null]) === 1;
    }

    /**
     * @throws CrmSyncException
     */
    private function assertAnswered(?CarbonImmutable $requestedAt): void
    {
        if ($requestedAt?->addMinutes(self::REQUEST_MINUTES)->isFuture()) {
            throw CrmSyncException::awaitingCrm();
        }
    }
}
