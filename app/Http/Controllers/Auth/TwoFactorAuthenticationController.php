<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\TwoFactorChallenge;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorAuthenticationController extends Controller
{
    public function create(): InertiaResponse
    {
        return Inertia::render('auth/TwoFactorLogin');
    }

    public function store(Request $request, TwoFactorChallenge $challenge): Response
    {
        $user = $challenge->user();

        if (is_null($user)) {
            throw ValidationException::withMessages([
                'code' => [trans('auth.failed')],
            ]);
        }

        if ($request->filled('code')) {
            $secret = $user->two_factor_secret;
            $code = $request->input('code');

            if (! is_string($secret) || ! is_string($code)) {
                throw ValidationException::withMessages([
                    'code' => ['Код аутентификации недействителен.'],
                ]);
            }

            $decryptedSecret = decrypt($secret);

            if (! is_string($decryptedSecret)) {
                throw ValidationException::withMessages([
                    'code' => ['Код аутентификации недействителен.'],
                ]);
            }

            $isValid = resolve(TwoFactorAuthenticationProvider::class)->verify(
                $decryptedSecret,
                $code
            );

            if (! $isValid) {
                throw ValidationException::withMessages([
                    'code' => ['Введённый код неверный.'],
                ]);
            }
        } elseif ($request->filled('recovery_code')) {
            $recoveryCode = $request->input('recovery_code');

            if (! is_string($recoveryCode)) {
                throw ValidationException::withMessages([
                    'recovery_code' => ['Код восстановления недействителен.'],
                ]);
            }

            $isValid = $this->validRecoveryCode($user, $recoveryCode);

            if (! $isValid) {
                throw ValidationException::withMessages([
                    'recovery_code' => ['Введённый код восстановления неверный.'],
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'code' => ['Пожалуйста, введите код аутентификации или код восстановления.'],
            ]);
        }

        $challenge->complete($user);

        // The page the person came for may belong to the admin panel, which Inertia cannot open.
        return Inertia::location(redirect()->intended(route('dashboard', absolute: false)));
    }

    protected function validRecoveryCode(User $user, string $code): bool
    {
        $encryptedCodes = $user->two_factor_recovery_codes;

        if (! is_string($encryptedCodes)) {
            return false;
        }

        $decryptedCodes = decrypt($encryptedCodes);

        if (! is_string($decryptedCodes)) {
            return false;
        }

        $recoveryCodes = json_decode($decryptedCodes, true);

        if (! is_array($recoveryCodes)) {
            return false;
        }

        if (! in_array($code, $recoveryCodes)) {
            return false;
        }

        $user->replaceRecoveryCode($code);

        event(new RecoveryCodeReplaced($user, $code));

        return true;
    }
}
