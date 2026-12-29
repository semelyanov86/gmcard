<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveSocialUserAction;
use App\Data\SocialAccountData;
use App\Enums\SocialProvider;
use App\Exceptions\SocialSignInException;
use App\Http\Controllers\Controller;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse;

abstract class SocialAuthController extends Controller
{
    final public function redirect(): RedirectResponse
    {
        return Socialite::driver($this->provider()->value)->redirect();
    }

    final public function callback(Request $request): RedirectResponse
    {
        try {
            $account = $this->accountAtProvider($request);

            if ($account === null) {
                return to_route('register');
            }

            Auth::login(ResolveSocialUserAction::run($account));
        } catch (SocialSignInException $e) {
            return to_route('login')->with('error', $e->getMessage());
        }

        $request->session()->regenerate();

        return redirect()->intended(route('profile', absolute: false));
    }

    abstract protected function provider(): SocialProvider;

    /**
     * @return SocialAccountData|null Null when the provider gives too little to find or create an account
     *
     * @throws SocialSignInException When the person has refused or the provider has not confirmed who it is
     */
    private function accountAtProvider(Request $request): ?SocialAccountData
    {
        $provider = $this->provider();

        if ($request->query('error') === 'access_denied') {
            throw SocialSignInException::cancelled($provider);
        }

        try {
            return SocialAccountData::fromProvider($provider, Socialite::driver($provider->value)->user());
        } catch (InvalidStateException) {
            // The page was reloaded or the session has ended meanwhile, so there is no failure to report.
            throw SocialSignInException::notCompleted($provider);
        } catch (GuzzleException $e) {
            report($e);

            throw SocialSignInException::notCompleted($provider);
        }
    }
}
