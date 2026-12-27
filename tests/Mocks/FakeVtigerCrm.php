<?php

declare(strict_types=1);

namespace Tests\Mocks;

use App\Contracts\VtigerCrmInterface;
use App\Data\PopUpData;
use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;
use App\Exceptions\VtigerCrmException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Arr;
use Salaros\Vtiger\VTWSCLib\WSException;
use Throwable;

/**
 * A CRM in memory. Like the real one it may save a record and then lose the answer.
 */
final class FakeVtigerCrm implements VtigerCrmInterface
{
    /** What the CRM and its client quote in their messages. */
    public const string QUOTE = 'МАРКЕР-ОТВЕТ';

    /** @var list<string> */
    public array $calls = [];

    /** @var array<string, VtigerContactData> By id */
    public array $contacts = [];

    /** @var array<string, VtigerPotentialData> By id */
    public array $deals = [];

    /** @var array<string, list<array{Throwable, bool}>> By method */
    private array $failures = [];

    public static function timeout(): ConnectException
    {
        $url = 'https://crm.example/webservice.php?query=' . self::QUOTE;

        return new ConnectException("cURL error 28: timed out for {$url}", new Request('GET', $url), null, ['errno' => 28]);
    }

    public static function badGateway(): Throwable
    {
        $answer = new RequestException(self::QUOTE, new Request('POST', 'https://crm.example/webservice.php'), new Response(502));

        return new WSException(self::QUOTE, 'FAILED_SENDING_REQUEST', $answer);
    }

    public static function refusal(string $code): Throwable
    {
        return new WSException(self::QUOTE, $code);
    }

    /**
     * @param  bool  $isSaved  Whether a creation saves the record before it fails
     */
    public function failNext(string $method, Throwable $cause, bool $isSaved = false, int $times = 1): self
    {
        $this->failures[$method] = [...$this->failures[$method] ?? [], ...array_fill(0, $times, [$cause, $isSaved])];

        return $this;
    }

    public function countCalls(string $method): int
    {
        return count(array_keys($this->calls, $method, true));
    }

    public function createLead(PopUpData $dto): string
    {
        return '10x1';
    }

    public function createContact(VtigerContactData $dto): string
    {
        $id = '12x' . (count($this->contacts) + 1);

        if ($this->savesRecord(__FUNCTION__)) {
            $this->contacts[$id] = $dto;
        }

        $this->call(__FUNCTION__, static fn (Throwable $cause): VtigerCrmException => VtigerCrmException::failedToCreateContact($dto->email, $cause));

        return $id;
    }

    public function createPotential(VtigerPotentialData $dto): string
    {
        $id = '13x' . (count($this->deals) + 1);

        if ($this->savesRecord(__FUNCTION__)) {
            $this->deals[$id] = $dto;
        }

        $this->call(__FUNCTION__, static fn (Throwable $cause): VtigerCrmException => VtigerCrmException::failedToCreatePotential($dto->potentialname, $cause));

        return $id;
    }

    public function findContactByEmail(string $email): ?string
    {
        $this->call(__FUNCTION__, static fn (Throwable $cause): VtigerCrmException => VtigerCrmException::failedToFindContact($email, $cause));

        return $this->firstId($this->contacts, static fn (VtigerContactData $contact): bool => $contact->email === $email);
    }

    public function findContactBySource(string $source): ?string
    {
        $this->call(__FUNCTION__, VtigerCrmException::failedToFindContactBySource(...));

        return $this->firstId($this->contacts, static fn (VtigerContactData $contact): bool => $contact->source === $source);
    }

    public function findPotentialBySource(string $source): ?string
    {
        $this->call(__FUNCTION__, VtigerCrmException::failedToFindPotential(...));

        return $this->firstId($this->deals, static fn (VtigerPotentialData $deal): bool => $deal->source === $source);
    }

    public function findPotentialOfContact(string $contactId, string $namePrefix): ?string
    {
        $this->call(__FUNCTION__, VtigerCrmException::failedToFindPotential(...));

        return $this->firstId($this->deals, static fn (VtigerPotentialData $deal): bool => $deal->contact_id === $contactId
            && str_starts_with($deal->potentialname, $namePrefix));
    }

    /**
     * Whether the next call of the method saves its record, even if it fails after that.
     */
    private function savesRecord(string $method): bool
    {
        return $this->failures[$method][0][1] ?? true;
    }

    /**
     * @param  callable(Throwable): VtigerCrmException  $wrap
     *
     * @throws VtigerCrmException
     */
    private function call(string $method, callable $wrap): void
    {
        $this->calls[] = $method;
        $failure = $this->failures[$method][0] ?? null;

        if ($failure !== null) {
            $this->failures[$method] = array_slice($this->failures[$method], 1);

            throw $wrap($failure[0]);
        }
    }

    /**
     * @template T
     *
     * @param  array<string, T>  $records
     * @param  callable(T): bool  $matches
     */
    private function firstId(array $records, callable $matches): ?string
    {
        return array_key_first(Arr::where($records, $matches));
    }
}
