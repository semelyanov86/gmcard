<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterUserAction;
use App\Data\RegistrationData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisteredUserRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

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
     * @throws ValidationException
     * @throws Throwable
     */
    public function store(RegisteredUserRequest $request): RedirectResponse
    {
        try {
            $user = RegisterUserAction::run(new RegistrationData(
                name: $request->string('name')->toString(),
                email: $request->string('email')->toString(),
                password: $request->string('password')->toString(),
                code: $request->string('code')->toString(),
            ));
        } catch (UniqueConstraintViolationException $e) {
            // A parallel request has taken the email since the validation, so the same rule now refuses it.
            $request->validate(['email' => ['unique:' . User::class]]);

            throw $e;
        }

        Auth::login($user);

        return to_route('register')->with('status', __('auth.verification_email_sent'));
    }
}
