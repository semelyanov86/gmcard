<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Inertia\Testing\AssertableInertia;
use Laravel\Socialite\Facades\Socialite;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A sign-in at Google or Yandex that brought no person back.
 */
class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function providers(): iterable
    {
        yield 'google' => ['google', 'Google'];
        yield 'yandex' => ['yandex', 'Яндекс'];
    }

    /**
     * @return iterable<string, array{string, string, GuzzleException}>
     */
    public static function failuresOfTheProvider(): iterable
    {
        $request = new Request('POST', 'https://provider.example/token');

        yield 'google does not accept the code' => ['google', 'Google', new ClientException('Bad code', $request, new Response(400))];
        yield 'yandex does not answer' => ['yandex', 'Яндекс', new ConnectException('Timeout', $request)];
    }

    #[DataProvider('providers')]
    public function test_refusal_at_the_provider_returns_to_the_login_page_with_a_message(string $provider, string $label): void
    {
        Exceptions::fake();

        $response = $this->withSession(['state' => 'known-state'])
            ->get(route("auth.{$provider}.callback", ['error' => 'access_denied', 'state' => 'known-state']));

        $response->assertRedirectToRoute('login');
        $this->assertNobodySignedIn();
        $this->assertLoginPageSays("Вход через {$label} отменён. Попробуйте ещё раз или войдите по паролю.");
        Exceptions::assertNothingReported();
    }

    #[DataProvider('providers')]
    public function test_outdated_link_of_the_provider_returns_to_the_login_page_with_a_message(string $provider, string $label): void
    {
        Exceptions::fake();

        $response = $this->withSession(['state' => 'known-state'])
            ->get(route("auth.{$provider}.callback", ['code' => 'code', 'state' => 'another-state']));

        $response->assertRedirectToRoute('login');
        $this->assertNobodySignedIn();
        $this->assertLoginPageSays("Не получилось войти через {$label}. Попробуйте ещё раз или войдите по паролю.");
        Exceptions::assertNothingReported();
    }

    #[DataProvider('failuresOfTheProvider')]
    public function test_failure_of_the_provider_is_reported_and_returns_to_the_login_page_with_a_message(string $provider, string $label, GuzzleException $failure): void
    {
        Exceptions::fake();
        Socialite::fake($provider, static fn () => throw $failure);

        $response = $this->get(route("auth.{$provider}.callback", ['code' => 'code']));

        $response->assertRedirectToRoute('login');
        $this->assertNobodySignedIn();
        $this->assertLoginPageSays("Не получилось войти через {$label}. Попробуйте ещё раз или войдите по паролю.");
        Exceptions::assertReportedCount(1);
        Exceptions::assertReported($failure::class);
    }

    private function assertNobodySignedIn(): void
    {
        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    private function assertLoginPageSays(string $message): void
    {
        $this->get(route('login'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page->where('error', $message));
    }
}
