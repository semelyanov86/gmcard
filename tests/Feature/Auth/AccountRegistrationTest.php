<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Jobs\SendUserToVtigerJob;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\Mocks\FailingMailTransport;
use Tests\TestCase;

/**
 * What every way to get an account has in common: the form, Google and Yandex.
 */
class AccountRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const string EMAIL = 'newcomer@example.com';

    /**
     * @return iterable<string, array{string}>
     */
    public static function everyWay(): iterable
    {
        yield 'form' => ['form'];

        yield from self::socialProviders();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function socialProviders(): iterable
    {
        yield 'google' => ['google'];
        yield 'yandex' => ['yandex'];
    }

    #[DataProvider('everyWay')]
    public function test_new_account_gets_the_role_the_bonus_the_email_and_the_crm_job_once(string $way): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);
        config(['bonus.registration_bonus' => 100]);

        $this->registerBy($way)->assertRedirect();

        $user = User::query()->where('email', self::EMAIL)->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['user'], $user->getRoleNames()->all());
        $this->assertSame(100, $user->bonus_balance);
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 1);
    }

    #[DataProvider('everyWay')]
    public function test_failed_registration_leaves_no_account_and_starts_nothing(string $way): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);
        Role::query()->where('name', 'user')->delete();

        $this->registerBy($way)->assertInternalServerError();

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
        Notification::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_failed_bonus_leaves_no_account_and_starts_nothing(): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);
        config(['bonus.registration_bonus' => 100]);
        User::updating(static fn () => throw new RuntimeException('The bonus is not saved.'));

        $this->registerBy('form')->assertInternalServerError();

        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('model_has_roles');
        Notification::assertNothingSent();
        Queue::assertNothingPushed();
    }

    #[DataProvider('socialProviders')]
    public function test_repeated_sign_in_changes_neither_the_roles_nor_the_bonuses(string $provider): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);
        $this->registerBy($provider);
        $user = User::query()->where('email', self::EMAIL)->sole();
        $user->forceFill(['bonus_balance' => 40])->save();
        Role::create(['name' => 'moderator', 'guard_name' => 'web']);
        $user->syncRoles('moderator');
        Auth::logout();

        $this->registerBy($provider)->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $user = User::query()->sole();
        $this->assertSame(['moderator'], $user->getRoleNames()->all());
        $this->assertSame(40, $user->bonus_balance);
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 1);
    }

    #[DataProvider('socialProviders')]
    public function test_linked_account_is_preferred_to_the_account_with_the_same_email(string $provider): void
    {
        $emailOwner = User::factory()->create(['email' => self::EMAIL]);
        $linked = User::factory()->create(["{$provider}_id" => "{$provider}-1"]);

        $this->registerBy($provider)->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($linked);
        $this->assertDatabaseHas('users', ['id' => $emailOwner->getKey(), "{$provider}_id" => null]);
    }

    #[DataProvider('socialProviders')]
    public function test_account_found_by_email_keeps_its_own_provider_id(string $provider): void
    {
        $emailOwner = User::factory()->create(['email' => self::EMAIL, "{$provider}_id" => 'another-id']);

        $this->registerBy($provider)->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($emailOwner);
        $this->assertDatabaseHas('users', ['id' => $emailOwner->getKey(), "{$provider}_id" => 'another-id']);
        $this->assertDatabaseCount('users', 1);
    }

    #[DataProvider('socialProviders')]
    public function test_account_with_an_unconfirmed_email_is_not_linked_and_the_person_is_told_why(string $provider): void
    {
        $emailOwner = User::factory()->unverified()->create(['email' => self::EMAIL]);

        $this->registerBy($provider)->assertRedirectToRoute('login');

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $emailOwner->getKey(), "{$provider}_id" => null, 'email_verified_at' => null]);
        $this->assertDatabaseCount('users', 1);
        $this->get(route('login'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('error', static fn (string $message): bool => str_contains($message, 'почта в нём не подтверждена') && str_contains($message, 'Забыли пароль?')));
    }

    #[DataProvider('socialProviders')]
    public function test_account_with_an_unconfirmed_email_keeps_its_own_provider_id(string $provider): void
    {
        User::factory()->unverified()->create(['email' => self::EMAIL, "{$provider}_id" => 'another-id']);

        $this->registerBy($provider)->assertRedirectToRoute('login');

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => self::EMAIL, "{$provider}_id" => 'another-id']);
    }

    #[DataProvider('socialProviders')]
    public function test_linked_account_opens_without_a_confirmed_email(string $provider): void
    {
        $linked = User::factory()->unverified()->create(['email' => self::EMAIL, "{$provider}_id" => "{$provider}-1"]);

        $this->registerBy($provider)->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($linked);
    }

    #[DataProvider('socialProviders')]
    public function test_account_created_meanwhile_is_used_without_a_second_registration(string $provider): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);
        $this->createCompetitorAfterTheFirstLookup(["{$provider}_id" => "{$provider}-1"]);

        $this->registerBy($provider)->assertRedirect(route('dashboard', absolute: false));

        $competitor = User::query()->sole();
        $this->assertAuthenticatedAs($competitor);
        $this->assertSame(40, $competitor->bonus_balance);
        Notification::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_form_rejects_an_email_registered_meanwhile(): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);
        $this->createCompetitorAfterTheFirstLookup();

        $this->registerBy('form')->assertSessionHasErrors(['email' => 'Такое значение поля E-Mail адрес уже существует.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        Notification::assertNothingSent();
        Queue::assertNothingPushed();
    }

    #[DataProvider('everyWay')]
    public function test_failed_email_is_reported_and_can_be_sent_again(string $way): void
    {
        Queue::fake([SendUserToVtigerJob::class]);
        Exceptions::fake();
        Mail::extend('unavailable', static fn (): FailingMailTransport => new FailingMailTransport());
        config(['mail.default' => 'unavailable', 'mail.mailers.unavailable' => ['transport' => 'unavailable']]);

        $this->registerBy($way)->assertRedirect();

        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('user'));
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 1);
        Exceptions::assertReportedCount(1);
        Exceptions::assertReported(TransportException::class);

        Notification::fake();
        $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
    }

    /**
     * SQLite stores a longer name too, the other databases refuse it.
     */
    #[DataProvider('socialProviders')]
    public function test_long_name_of_the_provider_is_cut_to_the_length_of_the_column(string $provider): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);

        $this->registerBy($provider, name: str_repeat('Я', 256))->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame(str_repeat('Я', 255), User::query()->sole()->name);
    }

    public function test_repeated_event_does_not_register_the_account_again(): void
    {
        Notification::fake();
        Queue::fake([SendUserToVtigerJob::class]);
        config(['bonus.registration_bonus' => 100]);
        $this->registerBy('form');
        $user = User::query()->sole();

        event(new Registered($user));

        $this->assertSame(['user'], $user->getRoleNames()->all());
        $this->assertSame(100, $user->refresh()->bonus_balance);
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 1);
    }

    /**
     * @return TestResponse<Response>
     */
    private function registerBy(string $way, string $name = 'Новый пользователь'): TestResponse
    {
        if ($way === 'form') {
            return $this->post(route('register'), [
                'name' => $name,
                'email' => self::EMAIL,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);
        }

        Socialite::fake($way, (new SocialiteUser())->map([
            'id' => "{$way}-1",
            'email' => self::EMAIL,
            'name' => $name,
        ]));

        return $this->get(route("auth.{$way}.callback"));
    }

    /**
     * Another request takes the email after this one has found it free.
     *
     * @param  array<string, string>  $attributes
     */
    private function createCompetitorAfterTheFirstLookup(array $attributes = []): void
    {
        $isCreated = false;

        DB::listen(static function (QueryExecuted $query) use (&$isCreated, $attributes): void {
            if (! $isCreated && in_array(self::EMAIL, $query->bindings, true)) {
                $isCreated = true;
                User::factory()->create(['email' => self::EMAIL, 'bonus_balance' => 40, ...$attributes]);
            }
        });
    }
}
