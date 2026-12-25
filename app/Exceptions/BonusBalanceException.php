<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The operation with bonuses was refused and nothing was changed. The message is meant for the user.
 */
final class BonusBalanceException extends RuntimeException
{
    /**
     * @param  int|null  $available  The bonuses that the user has, when the operation was refused because of them
     */
    private function __construct(string $message, public readonly ?int $available = null)
    {
        parent::__construct($message);
    }

    public static function amountIsNotPositive(): self
    {
        return new self('Количество бонусов должно быть больше нуля.');
    }

    public static function balanceIsNegative(): self
    {
        return new self('Бонусный баланс не может быть меньше нуля.');
    }

    public static function notEnough(int $required, int $available): self
    {
        return new self("Недостаточно бонусов. Требуется: {$required}, доступно: {$available}.", $available);
    }

    public static function isReserved(int $reserved, int $current): self
    {
        return new self("Нельзя оставить меньше бонусов, чем зарезервировано за размещение акций: {$reserved}.", $current);
    }

    public static function changedMeanwhile(int $available): self
    {
        return new self("Бонусный баланс изменился, пока форма была открыта. Сейчас: {$available}. Проверьте значение и сохраните ещё раз.", $available);
    }
}
