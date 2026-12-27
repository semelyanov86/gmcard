<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The second step of a sign-in for a person who turned on the code in the settings of the site. The session remembers
 * who has to enter the code, and then who has entered it. The admin panel follows it too, apart from its own code.
 */
final readonly class TwoFactorChallenge
{
    private const string USER_KEY = 'login.id';

    private const string REMEMBER_KEY = 'login.remember';

    private const string PASSED_BY_KEY = 'login.code_entered_by';

    /**
     * The person has to be signed out by the caller.
     */
    public function start(User $user, bool $remember): void
    {
        session()->put([
            self::USER_KEY => $user->getAuthIdentifier(),
            self::REMEMBER_KEY => $remember,
        ]);
    }

    /**
     * Signs the person out and leads them back to the page after the code.
     */
    public function restart(User $user, bool $remember, string $intendedUrl): void
    {
        Auth::logoutCurrentDevice();
        session()->invalidate();
        session()->regenerateToken();

        $this->start($user, $remember);
        redirect()->setIntendedUrl($intendedUrl);
    }

    public function user(): ?User
    {
        $id = session()->get(self::USER_KEY);

        return $id === null ? null : User::query()->whereKey($id)->first();
    }

    /**
     * Signs in the person who has entered the right code.
     */
    public function complete(User $user): void
    {
        Auth::login($user, (bool) session()->get(self::REMEMBER_KEY, false));
        session()->regenerate();
        session()->forget([self::USER_KEY, self::REMEMBER_KEY]);
        session()->put(self::PASSED_BY_KEY, $user->getAuthIdentifier());
    }

    public function isPendingFor(User $user): bool
    {
        return $user->hasEnabledTwoFactorAuthentication()
            && session()->get(self::PASSED_BY_KEY) !== $user->getAuthIdentifier();
    }
}
