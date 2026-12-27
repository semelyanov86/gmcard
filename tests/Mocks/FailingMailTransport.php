<?php

declare(strict_types=1);

namespace Tests\Mocks;

use Override;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * A mail server that does not answer.
 */
final class FailingMailTransport extends AbstractTransport
{
    #[Override]
    public function __toString(): string
    {
        return 'unavailable://';
    }

    #[Override]
    protected function doSend(SentMessage $message): void
    {
        throw new TransportException('Connection could not be established.');
    }
}
