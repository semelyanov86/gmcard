<?php

declare(strict_types=1);

namespace App\Services\CRM;

use App\Contracts\VtigerCrmInterface;
use App\Data\PopUpData;
use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;
use App\Exceptions\VtigerCrmException;
use Salaros\Vtiger\VTWSCLib\WSClient;
use Salaros\Vtiger\VTWSCLib\WSException;
use Throwable;

final class VtigerCrmAdapter implements VtigerCrmInterface
{
    /** For one request. App\Jobs\SendUserToVtigerJob makes up to six of them and has a time limit of its own. */
    private const int TIMEOUT_SECONDS = 10;

    /**
     * @param  WSClient|null  $client  Logs in as soon as it is created, so by default it waits for the first request
     */
    public function __construct(private ?WSClient $client = null) {}

    /**
     * @throws VtigerCrmException
     */
    public function createLead(PopUpData $dto): string
    {
        try {
            return $this->create('Leads', [
                'lastname' => $dto->name,
                'email' => $dto->email,
                'phone' => $dto->phone?->toE164(),
                'city' => $dto->city,
                'assigned_user_id' => '19x6',
            ]);
        } catch (Throwable $e) {
            throw VtigerCrmException::failedToCreateLead($dto->email, $e);
        }
    }

    /**
     * @throws VtigerCrmException
     */
    public function createContact(VtigerContactData $dto): string
    {
        try {
            return $this->create('Contacts', [
                'firstname' => $dto->firstname,
                'lastname' => $dto->lastname,
                'email' => $dto->email,
                'phone' => $dto->phone?->toE164(),
                'mailingcity' => $dto->city,
                'mailingcountry' => $dto->country,
                'leadsource' => $dto->leadsource,
                'assigned_user_id' => $dto->assigned_user_id,
                'source' => $dto->source,
            ]);
        } catch (Throwable $e) {
            throw VtigerCrmException::failedToCreateContact($dto->email, $e);
        }
    }

    /**
     * @throws VtigerCrmException
     */
    public function createPotential(VtigerPotentialData $dto): string
    {
        try {
            return $this->create('Potentials', [
                'potentialname' => $dto->potentialname,
                'sales_stage' => $dto->sales_stage,
                'related_to' => $dto->related_to,
                'contact_id' => $dto->contact_id,
                'amount' => $dto->amount,
                'closingdate' => $dto->closingdate,
                'assigned_user_id' => $dto->assigned_user_id,
                'description' => $dto->description,
                'leadsource' => $dto->leadsource,
                'source' => $dto->source,
            ]);
        } catch (Throwable $e) {
            throw VtigerCrmException::failedToCreatePotential($dto->potentialname, $e);
        }
    }

    /**
     * @throws VtigerCrmException
     */
    public function findContactByEmail(string $email): ?string
    {
        try {
            return $this->findId("SELECT id FROM Contacts WHERE email={$this->quote($email)};");
        } catch (Throwable $e) {
            throw VtigerCrmException::failedToFindContact($email, $e);
        }
    }

    /**
     * @throws VtigerCrmException
     */
    public function findContactBySource(string $source): ?string
    {
        try {
            return $this->findId("SELECT id FROM Contacts WHERE source={$this->quote($source)};");
        } catch (Throwable $e) {
            throw VtigerCrmException::failedToFindContactBySource($e);
        }
    }

    /**
     * @throws VtigerCrmException
     */
    public function findPotentialBySource(string $source): ?string
    {
        try {
            return $this->findId("SELECT id FROM Potentials WHERE source={$this->quote($source)};");
        } catch (Throwable $e) {
            throw VtigerCrmException::failedToFindPotential($e);
        }
    }

    /**
     * @throws VtigerCrmException
     */
    public function findPotentialOfContact(string $contactId, string $namePrefix): ?string
    {
        try {
            return $this->findId("SELECT id FROM Potentials WHERE contact_id={$this->quote($contactId)} AND potentialname LIKE {$this->quote($namePrefix . '%')};");
        } catch (Throwable $e) {
            throw VtigerCrmException::failedToFindPotential($e);
        }
    }

    private function client(): WSClient
    {
        return $this->client ??= new WSClient(
            config_string('services.vtiger.url'),
            config_string('services.vtiger.username'),
            config_string('services.vtiger.access_key'),
            requestTimeout: self::TIMEOUT_SECONDS,
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     * @throws WSException
     */
    private function create(string $module, array $fields): string
    {
        return $this->idOf($this->client()->entities->createOne($module, $fields));
    }

    /**
     * @throws WSException
     */
    private function findId(string $query): ?string
    {
        $records = $this->client()->runQuery($query);

        return $records === [] ? null : $this->idOf($records[0] ?? null);
    }

    /**
     * The client returns null for an answer that is not JSON, for example for an error page. It confirms nothing.
     *
     * @throws WSException
     */
    private function idOf(mixed $record): string
    {
        $id = is_array($record) ? $record['id'] ?? null : null;

        if (! is_string($id) || $id === '') {
            throw new WSException('The CRM answered without the id of the record', 'INVALID_RESPONSE');
        }

        return $id;
    }

    /**
     * The CRM copies the text into its SQL as it is, so it has to be safe both for the CRM and for MySQL.
     */
    private function quote(string $value): string
    {
        return "'" . str_replace(['\\', "'"], ['\\\\', "''"], $value) . "'";
    }
}
