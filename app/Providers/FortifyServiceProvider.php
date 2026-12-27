<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Auth\TwoFactorChallenge;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Override;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[Override]
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::twoFactorChallengeView(fn () => inertia('auth/TwoFactorLogin'));

        RateLimiter::for('two-factor', fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) (resolve(TwoFactorChallenge::class)->user()->id ?? $request->ip()))
            ->response(static function (Request $request, array $headers): never {
                throw ValidationException::withMessages(array_fill_keys(
                    ['code', 'recovery_code'],
                    trans('auth.throttle', ['seconds' => $headers['Retry-After']]),
                ));
            }));
    }
}
