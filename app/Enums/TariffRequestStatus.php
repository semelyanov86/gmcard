<?php

declare(strict_types=1);

namespace App\Enums;

enum TariffRequestStatus: string
{
    case PENDING = 'pending';

    /** An administrator has given the plan to the user. */
    case CONNECTED = 'connected';
    case REJECTED = 'rejected';

    /** Withdrawn by the user or replaced by the next request. */
    case CANCELLED = 'cancelled';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    /**
     * Requests that spend a use of their promo code. The others give it back.
     *
     * @return list<self>
     */
    public static function usingPromoCode(): array
    {
        return [self::PENDING, self::CONNECTED];
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Ждёт решения',
            self::CONNECTED => 'Тариф подключён',
            self::REJECTED => 'Отклонена',
            self::CANCELLED => 'Отменена пользователем',
        };
    }

    /**
     * Name of a list of such requests.
     */
    public function pluralLabel(): string
    {
        return match ($this) {
            self::PENDING => 'Ждут решения',
            self::CONNECTED => 'Подключены',
            self::REJECTED => 'Отклонены',
            self::CANCELLED => 'Отменены',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::CONNECTED => 'success',
            self::REJECTED => 'danger',
            self::CANCELLED => 'gray',
        };
    }
}
