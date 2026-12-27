<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Salaros\Vtiger\VTWSCLib\WSException;
use Throwable;

final class VtigerCrmException extends Exception
{
    /** The CRM sends the code 0 when its own check finds a duplicate. */
    private const string DUPLICATE = 'DUPLICATE_RECORD';

    /**
     * The CRM checks these before it saves anything, and a repetition of the same request ends the same way. All other
     * failures may pass. That includes INVALID_USER_CREDENTIALS, because of two simultaneous logins one gets it.
     */
    private const array PERMANENT_CODES = [
        self::DUPLICATE,
        'ACCESS_DENIED',
        'ACCESSKEY_UNDEFINED',
        'INVALID_ID_ATTRIBUTE',
        'MANDATORY_FIELDS_MISSING',
        'OPERATION_NOT_SUPPORTED',
        'QUERY_SYNTAX_ERROR',
        'RECORD_NOT_FOUND',
        'REFERENCE_INVALID',
        'UNKNOWN_OPERATION',
        // Spelled so by the CRM.
        'UNKOWN_ENTITY',
    ];

    public function __construct(
        string $message,
        public readonly ?string $context = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function failedToCreateLead(string $email, Throwable $previous): self
    {
        return new self(
            message: 'Failed to create lead in Vtiger CRM',
            context: $email,
            previous: $previous
        );
    }

    public static function failedToCreateContact(string $email, Throwable $previous): self
    {
        return new self(
            message: 'Failed to create contact in Vtiger CRM',
            context: $email,
            previous: $previous
        );
    }

    public static function failedToCreatePotential(string $name, Throwable $previous): self
    {
        return new self(
            message: 'Failed to create potential in Vtiger CRM',
            context: $name,
            previous: $previous
        );
    }

    public static function failedToFindContact(string $email, Throwable $previous): self
    {
        return new self(
            message: 'Failed to find contact by email in Vtiger CRM',
            context: $email,
            previous: $previous
        );
    }

    public static function failedToFindContactBySource(Throwable $previous): self
    {
        return new self(
            message: 'Failed to find contact by source in Vtiger CRM',
            previous: $previous
        );
    }

    public static function failedToFindPotential(Throwable $previous): self
    {
        return new self(
            message: 'Failed to find potential in Vtiger CRM',
            previous: $previous
        );
    }

    /**
     * Whether a repetition makes no sense until somebody changes the data or the settings.
     */
    public function isPermanent(): bool
    {
        return in_array($this->errorCode(), self::PERMANENT_CODES, true);
    }

    /**
     * The reason without anything that people entered: the code of the CRM, HTTP_502 or CURL_28.
     */
    public function errorCode(): string
    {
        $code = 'UNKNOWN';

        // The deepest exception knows the reason best: the client of the CRM wraps the failures of HTTP.
        for ($cause = $this->getPrevious(); $cause !== null; $cause = $cause->getPrevious()) {
            $code = match (true) {
                $cause instanceof WSException => $this->crmCode((string) $cause->getCode()),
                $cause instanceof RequestException && $cause->hasResponse() => 'HTTP_' . $cause->getResponse()?->getStatusCode(),
                $cause instanceof RequestException,
                $cause instanceof ConnectException => $this->curlCode($cause->getHandlerContext()),
                default => null,
            } ?? $code;
        }

        return $code;
    }

    /**
     * @param  string  $code  Whatever the CRM has answered
     */
    private function crmCode(string $code): ?string
    {
        return match (true) {
            $code === '0' => self::DUPLICATE,
            preg_match('/^[A-Z0-9_]{1,60}$/', $code) === 1 => $code,
            default => null,
        };
    }

    /**
     * @param  array<array-key, mixed>  $handlerContext
     */
    private function curlCode(array $handlerContext): ?string
    {
        $number = $handlerContext['errno'] ?? null;

        return is_int($number) ? "CURL_{$number}" : null;
    }
}
