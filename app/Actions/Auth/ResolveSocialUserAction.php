<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Data\RegistrationData;
use App\Data\SocialAccountData;
use App\Exceptions\SocialSignInException;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Finds the account of a person who signed in at a provider. An account with the same confirmed email is linked to the
 * provider, and without any account the person is registered.
 *
 * @method static User run(SocialAccountData $account)
 */
final readonly class ResolveSocialUserAction
{
    use AsAction;

    /**
     * @throws SocialSignInException When the account with this email has to be opened by its password
     * @throws Throwable
     */
    public function handle(SocialAccountData $account): User
    {
        try {
            return $this->resolve($account);
        } catch (UniqueConstraintViolationException) {
            // A parallel request has taken the email or the id since the lookup, so now there is an account to find.
            return $this->resolve($account);
        }
    }

    private function resolve(SocialAccountData $account): User
    {
        $idColumn = $account->provider->idColumn();

        // The link decides, not the email: the email at the provider may change and belong to another account here.
        $linkedUser = User::query()->where($idColumn, $account->id)->first();

        if ($linkedUser !== null) {
            return $linkedUser;
        }

        $user = User::query()->where('email', $account->email)->first();

        if ($user === null) {
            return RegisterUserAction::run(RegistrationData::forSocialAccount($account));
        }

        if (! $user->hasVerifiedEmail()) {
            throw SocialSignInException::emailIsNotConfirmed($account->provider);
        }

        if (blank($user->getAttribute($idColumn))) {
            $user->forceFill([$idColumn => $account->id])->save();
        }

        return $user;
    }
}
