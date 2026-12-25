<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\BonusBalance\CreditBonusBalanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisteredUserRequest;
use App\Jobs\SendUserToVtigerJob;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

final class RegisteredUserController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('auth/AuthPage', [
            'initialTab' => 'register',
            'canResetPassword' => true,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(RegisteredUserRequest $request): RedirectResponse
    {
        $user = new User([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'code' => $request->string('code')->toString(),
        ]);
        $user->forceFill(['password' => Hash::make($request->string('password')->toString())])->save();

        $user->assignRole('user');

        $registrationBonus = config('bonus.registration_bonus');
        if (is_numeric($registrationBonus) && (int) $registrationBonus > 0) {
            CreditBonusBalanceAction::run($user->id, (int) $registrationBonus);
        }

        event(new Registered($user));

        dispatch(new SendUserToVtigerJob($user->id));

        Auth::login($user);

        return to_route('register')->with('status', __('auth.verification_email_sent'));
    }
}
