<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Models\User;
use App\Services\Auth\TwoFactorChallenge;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Override;

class Login extends BaseLogin
{
    /**
     * The code of the site is entered on the same page as after the sign-in on the site.
     */
    #[Override]
    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();
        $user = Filament::auth()->user();
        $challenge = resolve(TwoFactorChallenge::class);

        if ($response === null || ! $user instanceof User || ! $challenge->isPendingFor($user)) {
            return $response;
        }

        $intendedUrl = session()->get('url.intended');
        $challenge->restart(
            $user,
            (bool) ($this->data['remember'] ?? false),
            is_string($intendedUrl) ? $intendedUrl : (string) Filament::getUrl(),
        );
        $this->redirect(route('two-factor.login'));

        return null;
    }
}
