<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\PopUpData;
use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;
use App\Exceptions\VtigerCrmException;

/**
 * The CRM has no protection against a repeated creation. A failed creation does not prove that there is no record, so
 * look for it before creating again.
 */
interface VtigerCrmInterface
{
    /**
     * @return string The id of the lead in the CRM
     *
     * @throws VtigerCrmException
     */
    public function createLead(PopUpData $dto): string;

    /**
     * @return string The id of the contact in the CRM
     *
     * @throws VtigerCrmException
     */
    public function createContact(VtigerContactData $dto): string;

    /**
     * @return string The id of the potential in the CRM
     *
     * @throws VtigerCrmException
     */
    public function createPotential(VtigerPotentialData $dto): string;

    /**
     * @return string|null Null only when the CRM has answered that there is none
     *
     * @throws VtigerCrmException
     */
    public function findContactByEmail(string $email): ?string;

    /**
     * @return string|null Null only when the CRM has answered that there is none
     *
     * @throws VtigerCrmException
     */
    public function findContactBySource(string $source): ?string;

    /**
     * @return string|null Null only when the CRM has answered that there is none
     *
     * @throws VtigerCrmException
     */
    public function findPotentialBySource(string $source): ?string;

    /**
     * @return string|null Null only when the CRM has answered that there is none
     *
     * @throws VtigerCrmException
     */
    public function findPotentialOfContact(string $contactId, string $namePrefix): ?string;
}
