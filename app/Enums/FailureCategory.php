<?php

declare(strict_types=1);

namespace App\Enums;

use App\Exceptions\VtigerCrmException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Client\HttpClientException;
use League\Flysystem\FilesystemException;
use PDOException;
use Salaros\Vtiger\VTWSCLib\WSException;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailerException;
use Throwable;

/**
 * What failed. The log has it next to every exception.
 */
enum FailureCategory: string
{
    case DATABASE = 'database';
    case INTEGRATION = 'integration';
    case STORAGE = 'storage';
    case UNEXPECTED = 'unexpected';

    public static function fromException(Throwable $exception): self
    {
        for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
            $category = self::ofCause($cause);

            if ($category !== self::UNEXPECTED) {
                return $category;
            }
        }

        return self::UNEXPECTED;
    }

    /**
     * The category of one exception regardless of the previous ones.
     */
    public static function ofCause(Throwable $cause): self
    {
        return match (true) {
            $cause instanceof PDOException => self::DATABASE,
            $cause instanceof FilesystemException => self::STORAGE,
            $cause instanceof VtigerCrmException,
            $cause instanceof WSException,
            $cause instanceof GuzzleException,
            $cause instanceof HttpClientException,
            $cause instanceof MailerException => self::INTEGRATION,
            default => self::UNEXPECTED,
        };
    }

    public function summary(): string
    {
        return match ($this) {
            self::DATABASE => 'Database query failed',
            self::INTEGRATION => 'Request to an external service failed',
            self::STORAGE => 'File storage failed',
            self::UNEXPECTED => 'Unexpected failure',
        };
    }
}
