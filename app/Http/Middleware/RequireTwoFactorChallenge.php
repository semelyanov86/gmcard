<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\TwoFactorChallenge;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the admin panel for sessions in which the code of the site was entered, whichever way the person signed in.
 */
final readonly class RequireTwoFactorChallenge
{
    public function __construct(private TwoFactorChallenge $challenge) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $this->challenge->isPendingFor($user) || $request->routeIs('filament.*.auth.logout')) {
            return $next($request);
        }

        $this->challenge->restart(
            $user,
            $request->cookies->has(Auth::getRecallerName()),
            $request->isMethod('GET') ? $request->fullUrl() : (string) Filament::getUrl(),
        );

        return to_route('two-factor.login');
    }
}
