<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The payment was refused and nothing was changed. The message is meant for the user.
 */
class PaymentException extends RuntimeException
{
    public static function amountIsNotPositive(): self
    {
        return new self('Сумма платежа должна быть больше нуля.');
    }

    public static function operationKeyIsTaken(): self
    {
        return new self('Операция с этим ключом уже проведена с другими данными.');
    }

    public static function alreadyCompensated(int $paymentId): self
    {
        return new self("Платёж №{$paymentId} уже компенсирован.");
    }

    public static function compensationCannotBeCompensated(): self
    {
        return new self('Компенсацию нельзя компенсировать. Проведите новый платёж.');
    }
}
