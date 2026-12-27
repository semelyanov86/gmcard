<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Sites whose accounts can be used to sign in here. The value is the name of the Socialite driver.
 */
enum SocialProvider: string
{
    case GOOGLE = 'google';
    case YANDEX = 'yandex';

    /**
     * The column of users with the id that the provider gives to a person.
     */
    public function idColumn(): string
    {
        return match ($this) {
            self::GOOGLE => 'google_id',
            self::YANDEX => 'yandex_id',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::GOOGLE => 'Google',
            self::YANDEX => 'Яндекс',
        };
    }

    /**
     * Used when the provider gives no name.
     */
    public function fallbackName(): string
    {
        return match ($this) {
            self::GOOGLE => 'Google User',
            self::YANDEX => 'Yandex User',
        };
    }
}
