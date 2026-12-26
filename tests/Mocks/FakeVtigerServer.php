<?php

declare(strict_types=1);

namespace Tests\Mocks;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;
use ReflectionProperty;
use Salaros\Vtiger\VTWSCLib\Entities;
use Salaros\Vtiger\VTWSCLib\Session;
use Salaros\Vtiger\VTWSCLib\WSClient;

/**
 * Gives synthetic HTTP answers to the real client of the CRM. Nothing goes to the network.
 */
final class FakeVtigerServer
{
    /** The client creates its HTTP client itself and logs in at once, so both are done here. */
    public readonly WSClient $client;

    /** @var list<RequestInterface> Without the login */
    public private(set) array $requests = [];

    public function __construct(Response|GuzzleException ...$answers)
    {
        $handler = HandlerStack::create(new MockHandler([
            self::success(['token' => 'token', 'serverTime' => time(), 'expireTime' => time() + 300]),
            self::success(['sessionName' => 'session', 'userId' => '19x1', 'version' => '0.22', 'vtigerVersion' => '8.3.0']),
            ...array_values($answers),
        ]));
        $session = new Session('https://crm.example');
        new ReflectionProperty(Session::class, 'httpClient')->setValue($session, new Client(['handler' => $handler, 'base_uri' => 'https://crm.example/']));
        $session->login('site', 'key');
        $handler->push(Middleware::tap(function (RequestInterface $request): void {
            $this->requests[] = $request;
        }));

        $this->client = new ReflectionClass(WSClient::class)->newInstanceWithoutConstructor();
        new ReflectionProperty(WSClient::class, 'session')->setValue($this->client, $session);
        $this->client->entities = new Entities($this->client);
    }

    /**
     * @param  array<array-key, mixed>  $result
     */
    public static function success(array $result): Response
    {
        return self::json(['success' => true, 'result' => $result]);
    }

    public static function error(string|int $code): Response
    {
        return self::json(['success' => false, 'error' => ['code' => $code, 'message' => FakeVtigerCrm::QUOTE]]);
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    private static function json(array $answer): Response
    {
        return new Response(200, body: json_encode($answer, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<array-key, mixed> The parameters of the only request
     */
    public function parameters(): array
    {
        parse_str($this->requests[0]->getUri()->getQuery() . $this->requests[0]->getBody(), $parameters);

        return $parameters;
    }
}
