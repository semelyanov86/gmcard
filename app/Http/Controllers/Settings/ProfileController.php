<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\City\GetCitiesAction;
use App\Actions\Menu\GetSiteLayoutPropsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        assert($user !== null);

        return Inertia::render('settings/Profile', [
            ...GetSiteLayoutPropsAction::run(),
            'mustVerifyEmail' => ! $user->hasVerifiedEmail(),
            'status' => $request->session()->get('status'),
            'profile' => [
                'job' => $user->job,
                'country' => $user->country,
                'city' => $user->city,
            ],
            'cities' => GetCitiesAction::run(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user?->fill($request->validated());

        if ($user && $user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user?->save();

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user?->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
