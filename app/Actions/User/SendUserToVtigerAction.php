<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Contracts\VtigerCrmInterface;
use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;
use App\Exceptions\CrmSyncException;
use App\Exceptions\VtigerCrmException;
use App\Models\CrmSync;
use App\Models\User;
use App\Services\CRM\CrmSyncLifecycle;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Sends a registered user to the CRM: a contact and a deal. A repetition does only what is not confirmed yet.
 *
 * The CRM cannot guarantee that a record is created once. A record is looked for before it is requested again, but a
 * request that the CRM finishes much later than its answer was expected still leaves a duplicate.
 *
 * @method static void run(User $user)
 */
final readonly class SendUserToVtigerAction
{
    use AsAction;

    /** The deals of the previous releases can be recognized only by it. */
    private const string DEAL_NAME_PREFIX = 'Регистрация: ';

    private const string ASSIGNED_USER_ID = '19x6';

    private const string LEAD_SOURCE = 'Website';

    public function __construct(
        private VtigerCrmInterface $crm,
        private CrmSyncLifecycle $lifecycle,
    ) {}

    /**
     * @throws CrmSyncException When it is too early for the next step
     * @throws VtigerCrmException
     * @throws Throwable
     */
    public function handle(User $user): void
    {
        $sync = $this->lifecycle->claim($user);

        if ($sync === null) {
            return;
        }

        try {
            $contactId = $sync->contact_id ?? $this->sendContact($user, $sync);
            $this->sendDeal($user, $sync, $contactId);
        } catch (Throwable $e) {
            $this->lifecycle->release($sync, $e);

            throw $e;
        }
    }

    /**
     * @throws Throwable
     */
    private function sendContact(User $user, CrmSync $sync): string
    {
        $contactId = $this->findContact($user, $sync);

        if ($contactId === null) {
            $this->lifecycle->requestContact($sync);
            $contactId = $this->crm->createContact($this->describeContact($user, $sync));
        }

        $this->lifecycle->saveContact($sync, $contactId);

        return $contactId;
    }

    /**
     * A contact with this email may be there already, whoever has created it. The one that this sync has requested may
     * have the previous email of the person, and then only its mark tells whose it is.
     *
     * @throws VtigerCrmException
     */
    private function findContact(User $user, CrmSync $sync): ?string
    {
        $contactId = $this->crm->findContactByEmail($user->email);

        if ($contactId === null && $sync->contact_requested_at !== null) {
            return $this->crm->findContactBySource($sync->operation_key);
        }

        return $contactId;
    }

    /**
     * @throws Throwable
     */
    private function sendDeal(User $user, CrmSync $sync, string $contactId): void
    {
        $dealId = $this->findDeal($sync, $contactId);

        if ($dealId === null) {
            $this->lifecycle->requestDeal($sync);
            $dealId = $this->crm->createPotential(new VtigerPotentialData(
                potentialname: self::DEAL_NAME_PREFIX . $user->name,
                sales_stage: 'Prospecting',
                contact_id: $contactId,
                assigned_user_id: self::ASSIGNED_USER_ID,
                leadsource: self::LEAD_SOURCE,
                closingdate: now()->addDays(30)->format('Y-m-d'),
                source: $sync->operation_key,
            ));
        }

        $this->lifecycle->complete($sync, $dealId);
    }

    /**
     * @throws VtigerCrmException
     */
    private function findDeal(CrmSync $sync, string $contactId): ?string
    {
        return match (true) {
            $sync->from_previous_release => $this->crm->findPotentialOfContact($contactId, self::DEAL_NAME_PREFIX),
            $sync->deal_requested_at !== null => $this->crm->findPotentialBySource($sync->operation_key),
            default => null,
        };
    }

    /**
     * The CRM refuses a contact without a last name, so the only word of a name goes there.
     */
    private function describeContact(User $user, CrmSync $sync): VtigerContactData
    {
        $name = Str::squish($user->name);

        return new VtigerContactData(
            firstname: str_contains($name, ' ') ? Str::before($name, ' ') : '',
            lastname: Str::after($name, ' '),
            email: $user->email,
            assigned_user_id: self::ASSIGNED_USER_ID,
            leadsource: self::LEAD_SOURCE,
            source: $sync->operation_key,
        );
    }
}
