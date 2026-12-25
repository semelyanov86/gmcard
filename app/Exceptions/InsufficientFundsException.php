<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\ValueObjects\MoneyValueObject;

final class InsufficientFundsException extends PaymentException
{
    public function __construct(
        public readonly MoneyValueObject $required,
        public readonly MoneyValueObject $available,
    ) {
        parent::__construct('Недостаточно средств: нельзя списать больше, чем доступно на счёте.');
    }
}
