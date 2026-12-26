<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveSocialUserAction;
use App\Data\SocialAccountData;
use App\Enums\SocialProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

abstract class SocialAuthController extends Controller
{
    final public function redirect(): RedirectResponse
    {
        return Socialite::driver($this->provider()->value)->redirect();
    }

    final public function callback(Request $request): RedirectResponse
    {
        $provider = $this->provider();
        $account = SocialAccountData::fromProvider($provider, Socialite::driver($provider->value)->user());

        if ($account === null) {
            return to_route('register');
        }

        Auth::login(ResolveSocialUserAction::run($account));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    abstract protected function provider(): SocialProvider;
}
