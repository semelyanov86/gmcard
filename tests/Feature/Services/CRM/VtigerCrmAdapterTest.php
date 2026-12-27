<?php

declare(strict_types=1);

namespace Tests\Feature\Services\CRM;

use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;
use App\Exceptions\VtigerCrmException;
use App\Services\CRM\VtigerCrmAdapter;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Mocks\FakeVtigerCrm;
use Tests\Mocks\FakeVtigerServer;
use Tests\TestCase;

/**
 * The real client of the CRM reads synthetic answers.
 */
class VtigerCrmAdapterTest extends TestCase
{
    /**
     * @return iterable<string, array{Response|GuzzleException, string, bool}>
     */
    public static function failures(): iterable
    {
        yield 'timeout' => [FakeVtigerCrm::timeout(), 'CURL_28', false];
        yield 'error of the web server' => [new Response(502, body: 'МАРКЕР'), 'HTTP_502', false];
        yield 'failure inside the CRM, the record may be saved' => [FakeVtigerServer::error('INTERNAL_SERVER_ERROR'), 'INTERNAL_SERVER_ERROR', false];
        yield 'failure of its database, the record may be saved' => [FakeVtigerServer::error('DATABASE_QUERY_ERROR'), 'DATABASE_QUERY_ERROR', false];
        yield 'session has ended' => [FakeVtigerServer::error('INVALID_SESSIONID'), 'INVALID_SESSIONID', false];
        yield 'login disturbed by another one' => [FakeVtigerServer::error('INVALID_USER_CREDENTIALS'), 'INVALID_USER_CREDENTIALS', false];
        yield 'mandatory field is empty' => [FakeVtigerServer::error('MANDATORY_FIELDS_MISSING'), 'MANDATORY_FIELDS_MISSING', true];
        yield 'no access' => [FakeVtigerServer::error('ACCESS_DENIED'), 'ACCESS_DENIED', true];
        yield 'duplicate found by the CRM itself' => [FakeVtigerServer::error(0), 'DUPLICATE_RECORD', true];
        yield 'code with the data of a person' => [FakeVtigerServer::error('marker@example.com'), 'UNKNOWN', false];
        yield 'page instead of JSON' => [new Response(200, body: '<html>'), 'INVALID_RESPONSE', false];
        yield 'record without an id' => [FakeVtigerServer::success(['lastname' => 'Петров']), 'INVALID_RESPONSE', false];
        yield 'record with an empty id' => [FakeVtigerServer::success(['id' => '']), 'INVALID_RESPONSE', false];
    }

    #[DataProvider('failures')]
    public function test_failure_is_temporary_or_permanent(Response|GuzzleException $answer, string $code, bool $isPermanent): void
    {
        $crm = new VtigerCrmAdapter(new FakeVtigerServer($answer)->client);

        $failure = $this->catchFailure(static fn (): string => $crm->createContact(new VtigerContactData('Иван', 'Петров', 'ivan@example.com')));

        $this->assertSame([$code, $isPermanent], [$failure->errorCode(), $failure->isPermanent()]);
    }

    public function test_unreadable_answer_to_a_search_does_not_mean_that_there_is_no_contact(): void
    {
        $crm = new VtigerCrmAdapter(new FakeVtigerServer(new Response(200, body: '<html>'))->client);

        $failure = $this->catchFailure(static fn (): ?string => $crm->findContactByEmail('ivan@example.com'));

        $this->assertSame('INVALID_RESPONSE', $failure->errorCode());
    }

    public function test_empty_answer_to_a_search_means_that_there_is_no_contact(): void
    {
        $server = new FakeVtigerServer(FakeVtigerServer::success([]));

        $this->assertNull(new VtigerCrmAdapter($server->client)->findContactByEmail('ivan@example.com'));
    }

    public function test_email_cannot_change_the_query(): void
    {
        $server = new FakeVtigerServer(FakeVtigerServer::success([['id' => '12x5'], ['id' => '12x6']]));

        $this->assertSame('12x5', new VtigerCrmAdapter($server->client)->findContactByEmail("o'brien\\@example.com"));
        $this->assertQueried("SELECT id FROM Contacts WHERE email='o''brien\\\\@example.com';", $server);
    }

    public function test_contact_is_found_by_its_mark(): void
    {
        $server = new FakeVtigerServer(FakeVtigerServer::success([['id' => '12x5']]));

        $this->assertSame('12x5', new VtigerCrmAdapter($server->client)->findContactBySource('GMCARD-1'));
        $this->assertQueried("SELECT id FROM Contacts WHERE source='GMCARD-1';", $server);
    }

    public function test_mark_of_the_contact_is_sent_in_the_field_source(): void
    {
        $server = new FakeVtigerServer(FakeVtigerServer::success(['id' => '12x5']));

        new VtigerCrmAdapter($server->client)->createContact(new VtigerContactData('Иван', 'Петров', 'ivan@example.com', source: 'GMCARD-1'));

        $element = $server->parameters()['element'];
        $this->assertIsString($element);
        $this->assertStringContainsString('"source":"GMCARD-1"', $element);
    }

    public function test_deal_is_found_by_its_mark(): void
    {
        $server = new FakeVtigerServer(FakeVtigerServer::success([['id' => '13x5']]));

        $this->assertSame('13x5', new VtigerCrmAdapter($server->client)->findPotentialBySource('GMCARD-1'));
        $this->assertQueried("SELECT id FROM Potentials WHERE source='GMCARD-1';", $server);
    }

    public function test_deal_without_a_mark_is_found_by_its_contact(): void
    {
        $server = new FakeVtigerServer(FakeVtigerServer::success([['id' => '13x6']]));

        $this->assertSame('13x6', new VtigerCrmAdapter($server->client)->findPotentialOfContact('12x5', 'Регистрация: '));
        $this->assertQueried("SELECT id FROM Potentials WHERE contact_id='12x5' AND potentialname LIKE 'Регистрация: %';", $server);
    }

    public function test_mark_of_the_deal_is_sent_in_the_field_source(): void
    {
        $server = new FakeVtigerServer(FakeVtigerServer::success(['id' => '13x5', 'potentialname' => 'Регистрация: Иван']));

        $id = new VtigerCrmAdapter($server->client)->createPotential(new VtigerPotentialData('Регистрация: Иван', 'Prospecting', contact_id: '12x5', source: 'GMCARD-1'));

        $this->assertSame('13x5', $id);
        $parameters = $server->parameters();
        $this->assertSame(['create', 'Potentials'], [$parameters['operation'], $parameters['elementType']]);
        $this->assertIsString($parameters['element']);
        $this->assertStringContainsString('"contact_id":"12x5"', $parameters['element']);
        $this->assertStringContainsString('"source":"GMCARD-1"', $parameters['element']);
    }

    private function assertQueried(string $query, FakeVtigerServer $server): void
    {
        $this->assertCount(1, $server->requests);
        $this->assertSame($query, $server->parameters()['query']);
    }

    /**
     * @param  callable(): mixed  $request
     */
    private function catchFailure(callable $request): VtigerCrmException
    {
        try {
            $request();
        } catch (VtigerCrmException $e) {
            return $e;
        }

        $this->fail('The request has not failed.');
    }
}
