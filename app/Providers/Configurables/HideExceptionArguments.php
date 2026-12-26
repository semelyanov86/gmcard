<?php

declare(strict_types=1);

namespace App\Providers\Configurables;

/**
 * Otherwise a stack trace in the log shows the beginning of every text argument, which is enough for a whole phone
 * number. The production configuration of PHP does the same, but the log must not depend on it.
 */
final readonly class HideExceptionArguments implements ConfigurableInterface
{
    public function enabled(): bool
    {
        return true;
    }

    public function configure(): void
    {
        ini_set('zend.exception_ignore_args', '1');
    }
}
