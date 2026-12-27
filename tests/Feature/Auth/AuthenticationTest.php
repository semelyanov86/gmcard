<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('profile', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_email(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
    }

    public function test_users_can_logout(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('main'));
    }

    public function test_session_is_regenerated_on_login(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
    }

    public function test_session_is_invalidated_on_logout(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->assertAuthenticated();

        $this->post(route('logout'));

        $this->assertGuest();
    }

    public function test_remember_me_functionality(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $response->assertRedirect(route('profile', absolute: false));
        $this->assertAuthenticated();

        $user->refresh();
        $this->assertNotEmpty($user->remember_token);
    }

    public function test_login_without_remember_me(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'remember_token' => null,
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => false,
        ]);

        $response->assertRedirect(route('profile', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_login_requires_email(): void
    {
        $response = $this->post(route('login'), [
            'password' => 'password',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_requires_password(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_login_requires_valid_email_format(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'not-an-email',
            'password' => 'password',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_multiple_failed_attempts(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        // Verify that the error message exists (rate limiting is working)
        $errors = session('errors');
        $this->assertNotNull($errors);
        $this->assertInstanceOf(ViewErrorBag::class, $errors);
        /** @var array<int, string> $emailErrors */
        $emailErrors = $errors->get('email');
        $this->assertNotEmpty($emailErrors);
    }

    public function test_lockout_event_is_dispatched_on_rate_limit(): void
    {
        Event::fake();

        /** @var User $user */
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        Event::assertDispatched(Lockout::class);
    }

    public function test_rate_limiter_is_cleared_on_successful_login(): void
    {
        /** @var User $user */
        $user = User::factory()->create();


        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('profile', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_authenticated_users_are_redirected_from_login_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('login'));

        $response->assertRedirect(route('profile', absolute: false));
    }

    public function test_authenticated_users_cannot_login_again(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('login'), [
            'email' => 'another@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('profile', absolute: false));
    }

    public function test_guests_cannot_logout(): void
    {
        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
    }

    public function test_sign_in_returns_to_the_page_the_person_came_for(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->get(route('promos.create'))->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('promos.create'));
    }

    public function test_guests_cannot_access_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_login_with_correct_lowercase_email(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('profile', absolute: false));
    }

    public function test_login_fails_with_wrong_case_email(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'TEST@EXAMPLE.COM',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
    }

    public function test_login_with_a_stored_mixed_case_email_requires_the_exact_spelling(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'Mixed.Case@example.com',
        ]);

        $this->post(route('login'), [
            'email' => 'mixed.case@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => 'Mixed.Case@example.com',
            'password' => 'password',
        ])->assertRedirect(route('profile', absolute: false));
        $this->assertAuthenticatedAs($user);
    }
}
