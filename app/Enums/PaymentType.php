<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentType: string
{
    case INCOMING = 'Поступление';
    case OUTGOING = 'Списание';

    /**
     * @return array<string,string>
     */
    public static function options(): array
    {
        return array_column(self::cases(), 'value', 'value');
    }

    public function color(): string
    {
        return match ($this) {
            self::INCOMING => 'success',
            self::OUTGOING => 'gray',
        };
    }

    /**
     * What the payment does to the balance.
     */
    public function sign(): string
    {
        return match ($this) {
            self::INCOMING => '+',
            self::OUTGOING => '−',
        };
    }

    public function opposite(): self
    {
        return match ($this) {
            self::INCOMING => self::OUTGOING,
            self::OUTGOING => self::INCOMING,
        };
    }
}
