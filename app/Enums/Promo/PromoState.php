<?php

declare(strict_types=1);

namespace App\Enums\Promo;

/**
 * What a promo is at the moment. It is never stored: the moderation status and the dates of the
 * placement decide, see App\Models\Promo::state().
 */
enum PromoState: string
{
    case DRAFT = 'draft';
    case MODERATION = 'moderation';
    case REJECTED = 'rejected';
    /** Approved, but its placement starts later. */
    case SCHEDULED = 'scheduled';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Черновик',
            self::MODERATION => 'На модерации',
            self::REJECTED => 'Отклонена',
            self::SCHEDULED => 'Ждёт начала',
            self::ACTIVE => 'Действует',
            self::COMPLETED => 'Завершена',
        };
    }

    /**
     * Name of a list of such promos.
     */
    public function pluralLabel(): string
    {
        return match ($this) {
            self::DRAFT => 'Черновики',
            self::MODERATION => 'На модерации',
            self::REJECTED => 'Отклонены',
            self::SCHEDULED => 'Ждут начала',
            self::ACTIVE => 'Действуют',
            self::COMPLETED => 'Завершены',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::MODERATION => 'warning',
            self::REJECTED => 'danger',
            self::SCHEDULED => 'info',
            self::ACTIVE => 'success',
            self::DRAFT, self::COMPLETED => 'gray',
        };
    }
}
