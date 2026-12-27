<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Menu\GetSiteLayoutPropsAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorAuthenticationController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/TwoFactorAuth', [
            ...GetSiteLayoutPropsAction::run(),
            'twoFactorEnabled' => ! is_null($user?->two_factor_secret),
            'twoFactorConfirmed' => ! is_null($user?->two_factor_confirmed_at),
        ]);
    }
}
