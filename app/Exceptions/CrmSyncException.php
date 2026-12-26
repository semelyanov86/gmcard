<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * Tells the queue that a sync with the CRM is not finished. The queue stores the text of the whole exception chain in
 * failed_jobs, so this one has neither the previous exception nor any personal data. What happened in the CRM is
 * logged separately, hence nothing to report here.
 */
final class CrmSyncException extends RuntimeException implements ShouldntReport
{
    public const string BUSY = 'BUSY';

    private function __construct(string $message, private readonly string $errorCode)
    {
        parent::__construct("{$message} [{$errorCode}]");
    }

    public static function crmFailed(VtigerCrmException $exception): self
    {
        return new self($exception->getMessage(), $exception->errorCode());
    }

    /**
     * The answer to the last request was lost and the CRM may still be working on it.
     */
    public static function awaitingCrm(): self
    {
        return new self('The previous request to the CRM may still be running', 'AWAITING_CRM');
    }

    public static function busy(): self
    {
        return new self('Another job is sending this user to the CRM', self::BUSY);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
