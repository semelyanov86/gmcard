<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\SocialProvider;
use RuntimeException;

/**
 * The sign-in at a provider was refused and nothing was changed. The message is meant for the user.
 */
final class SocialSignInException extends RuntimeException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function cancelled(SocialProvider $provider): self
    {
        return new self("Вход через {$provider->label()} отменён. Попробуйте ещё раз или войдите по паролю.");
    }

    public static function notCompleted(SocialProvider $provider): self
    {
        return new self("Не получилось войти через {$provider->label()}. Попробуйте ещё раз или войдите по паролю.");
    }

    public static function emailIsNotConfirmed(SocialProvider $provider): self
    {
        $name = $provider->label();

        return new self("Аккаунт с этой почтой уже есть, но почта в нём не подтверждена, поэтому войти через {$name} пока нельзя. Войдите по паролю, а если его не помните, задайте новый по ссылке «Забыли пароль?». После входа подтвердите почту, и вход через {$name} заработает.");
    }
}
