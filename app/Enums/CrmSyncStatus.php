<?php

declare(strict_types=1);

namespace App\Enums;

enum CrmSyncStatus: string
{
    /** Waits for its first attempt or for the next one. */
    case PENDING = 'pending';

    /** The CRM has the contact and the deal. */
    case COMPLETED = 'completed';

    /** Nothing happens any more until an administrator repeats it. */
    case FAILED = 'failed';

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

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Ожидает отправки',
            self::COMPLETED => 'Отправлено',
            self::FAILED => 'Ошибка',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::COMPLETED => 'success',
            self::FAILED => 'danger',
        };
    }
}
