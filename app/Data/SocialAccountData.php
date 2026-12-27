<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\SocialProvider;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as ProviderUser;
use Spatie\LaravelData\Data;

/**
 * The person as the provider describes them.
 */
final class SocialAccountData extends Data
{
    /** Length of the column users.name. */
    private const int MAX_NAME_LENGTH = 255;

    public function __construct(
        public SocialProvider $provider,
        public string $id,
        public string $email,
        public string $name,
    ) {}

    /**
     * @return self|null Null when the provider gives no id or no email, because then no account can be found or created
     */
    public static function fromProvider(SocialProvider $provider, ProviderUser $user): ?self
    {
        $id = $user->getId();
        $email = $user->getEmail();

        if ($id === '' || $email === null || $email === '') {
            return null;
        }

        return new self(
            $provider,
            $id,
            $email,
            Str::substr($user->getName() ?? $provider->fallbackName(), 0, self::MAX_NAME_LENGTH),
        );
    }
}
