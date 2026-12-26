<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * What a new account starts with, whichever way the person came.
 */
final class RegistrationData extends Data
{
    private const int GENERATED_PASSWORD_LENGTH = 32;

    /**
     * @param  string  $password  Plain text, the action stores only its hash
     */
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public ?string $code = null,
        public ?SocialAccountData $socialAccount = null,
    ) {}

    /**
     * Nobody knows the generated password: the person signs in at the provider or sets a password by email.
     */
    public static function forSocialAccount(SocialAccountData $account): self
    {
        return new self(
            name: $account->name,
            email: $account->email,
            password: Str::password(self::GENERATED_PASSWORD_LENGTH),
            socialAccount: $account,
        );
    }
}
