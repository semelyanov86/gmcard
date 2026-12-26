<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Contracts\VtigerCrmInterface;
use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;
use App\Exceptions\VtigerCrmException;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static void run(User $user)
 */
final readonly class SendUserToVtigerAction
{
    use AsAction;

    public function __construct(
        protected VtigerCrmInterface $crm
    ) {}

    public function handle(User $user): void
    {
        // The queue may deliver a job again, and a contact that is already known must not be created twice.
        if ($user->crmid !== null) {
            return;
        }

        try {
            $nameParts = explode(' ', $user->name, 2);
            $firstname = $nameParts[0];
            $lastname = $nameParts[1] ?? '';

            $contactData = new VtigerContactData(
                firstname: $firstname,
                lastname: $lastname,
                email: $user->email,
                assigned_user_id: '19x6',
                leadsource: 'Website',
            );

            $this->crm->createContact($contactData);

            $contactId = $this->crm->findContactByEmail($user->email);

            if ($contactId) {
                $user->forceFill(['crmid' => $contactId])->save();

                $this->crm->createPotential(new VtigerPotentialData(
                    potentialname: "Регистрация: {$user->name}",
                    sales_stage: 'Prospecting',
                    contact_id: $contactId,
                    assigned_user_id: '19x6',
                    leadsource: 'Website',
                    closingdate: now()->addDays(30)->format('Y-m-d'),
                ));
            }
        } catch (VtigerCrmException $e) {
            report($e);
        }
    }
}
