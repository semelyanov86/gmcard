<?php

declare(strict_types=1);

namespace App\Services\Logging;

use App\Enums\FailureCategory;
use App\Exceptions\VtigerCrmException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Logs the exceptions whose messages quote what people entered or what an external service answered: a database
 * names the rejected values, an HTTP client repeats the address and the body of the response. The log gets
 * everything needed to find the cause except these messages.
 */
final readonly class FailureReport
{
    public function __construct(private LoggerInterface $log) {}

    /**
     * @param  array<array-key, mixed>  $context  What the exception handler adds to a log record
     * @return bool Whether the exception was logged here, all others are left to the exception handler
     */
    public function log(Throwable $exception, array $context): bool
    {
        $chain = $this->chain($exception);
        $quotes = array_map(
            static fn (Throwable $cause): string => $cause->getMessage(),
            array_filter($chain, $this->quotesData(...)),
        );

        if ($quotes === []) {
            return false;
        }

        $this->log->error(
            $this->ownMessage($exception, $quotes) ?? FailureCategory::fromException($exception)->summary(),
            [
                ...Arr::except($context, 'exception'),
                'exceptions' => array_map(fn (Throwable $cause): array => $this->describe($cause, $quotes), $chain),
                'trace' => $this->trace(Arr::last($chain) ?? $exception),
            ],
        );

        return true;
    }

    private function quotesData(Throwable $exception): bool
    {
        // The messages of VtigerCrmException are our own and quote nothing.
        return ! $exception instanceof VtigerCrmException
            && in_array(FailureCategory::ofCause($exception), [FailureCategory::DATABASE, FailureCategory::INTEGRATION], true);
    }

    /**
     * An exception around another one often repeats its message.
     *
     * @param  array<int, string>  $quotes
     */
    private function ownMessage(Throwable $exception, array $quotes): ?string
    {
        return Str::contains($exception->getMessage(), $quotes) ? null : $exception->getMessage();
    }

    /**
     * @return non-empty-list<Throwable>
     */
    private function chain(Throwable $exception): array
    {
        $chain = [$exception];

        while (($exception = $exception->getPrevious()) !== null) {
            $chain[] = $exception;
        }

        return $chain;
    }

    /**
     * @param  array<int, string>  $quotes
     * @return array<string, mixed>
     */
    private function describe(Throwable $exception, array $quotes): array
    {
        return array_filter([
            'class' => $exception::class,
            'message' => $this->ownMessage($exception, $quotes),
            'code' => $exception->getCode(),
            'at' => $this->place($exception->getFile(), $exception->getLine()),
            ...match (true) {
                $exception instanceof QueryException => [
                    'connection' => $exception->getConnectionName(),
                    'driver_code' => $exception->errorInfo[1] ?? null,
                    'sql' => $exception->getSql(),
                ],
                $exception instanceof RequestException => [
                    ...$this->describeRequest($exception->getRequest()),
                    'status' => $exception->getResponse()?->getStatusCode(),
                ],
                // The number tells a timeout from an unknown host, the text of the same error has the whole address.
                $exception instanceof ConnectException => [
                    ...$this->describeRequest($exception->getRequest()),
                    'curl_code' => $exception->getHandlerContext()['errno'] ?? null,
                ],
                default => [],
            },
        ], static fn (mixed $detail): bool => $detail !== null);
    }

    /**
     * The address without its query, which may have the contacts of a person.
     *
     * @return array<string, string>
     */
    private function describeRequest(RequestInterface $request): array
    {
        return [
            'method' => $request->getMethod(),
            'host' => $request->getUri()->getHost(),
            'path' => $request->getUri()->getPath(),
        ];
    }

    /**
     * The calls without their arguments, which may be the values of a form.
     *
     * @return list<string>
     */
    private function trace(Throwable $exception): array
    {
        return array_map(
            fn (array $call): string => $this->place($call['file'] ?? '[internal]', $call['line'] ?? 0)
                . ' ' . ($call['class'] ?? '') . ($call['type'] ?? '') . $call['function'],
            $exception->getTrace(),
        );
    }

    private function place(string $file, int $line): string
    {
        return Str::after($file, base_path() . '/') . ':' . $line;
    }
}
