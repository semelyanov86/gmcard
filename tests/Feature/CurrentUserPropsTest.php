<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class CurrentUserPropsTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    /** What must not reach the browser, neither by its name nor by its value. */
    private const array SECRETS = [
        'two_factor_secret' => 'secret-of-two-factor',
        'two_factor_recovery_codes' => 'codes-7f3a-for-recovery',
        'google_id' => 'id-at-google',
        'yandex_id' => 'id-at-yandex',
        'crmid' => '12x3456789',
        'remember_token' => 'remember-me',
    ];

    public function test_guest_has_no_user(): void
    {
        $response = $this->get(route('main'))->assertOk();

        $this->assertSame(['user' => null], $response->inertiaProps('auth'));
    }

    #[DataProvider('everyActor')]
    public function test_every_page_gets_only_the_name_the_email_and_the_decisions_for_the_interface(string $actor): void
    {
        $user = $this->createActor($actor);

        $response = $this->actingAs($user)->get(route('main'))->assertOk();

        $this->assertSame([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'can' => ['moderatePromos' => in_array($actor, self::MODERATORS, true)],
            ],
        ], $response->inertiaProps('auth'));
    }

    #[DataProvider('everyActor')]
    public function test_requests_of_other_users_are_listed_only_for_moderators(string $actor): void
    {
        $user = $this->createActor($actor);
        /** @var Promo $own */
        $own = Promo::factory()->pending()->create(['user_id' => $user->id, 'created_at' => now()->subDay()]);
        /** @var Promo $foreign */
        $foreign = Promo::factory()->pending()->create();

        $personal = $this->actingAs($user)->get(route('profile', ['tab' => 'pending']))->assertOk();
        $queue = $this->get(route('profile', ['tab' => 'moderation']))->assertOk();

        $this->assertSame([$own->id], $this->listedIds($personal->inertiaProps('promos')));
        $this->assertSame(
            in_array($actor, self::MODERATORS, true) ? [$foreign->id, $own->id] : [],
            $this->listedIds($queue->inertiaProps('promos')),
        );
    }

    public function test_personal_account_gets_its_data_apart_from_the_shared_user(): void
    {
        $user = $this->createActor('a user');
        $user->forceFill(['age' => 30, 'birth_date' => null, 'job' => 'Инженер', 'country' => 'Россия', 'city' => 5, 'balance' => 12345, 'reserved_balance' => 2300])->save();

        $response = $this->actingAs($user)->get(route('profile'))->assertOk();

        $this->assertEquals([
            'age' => 30,
            'job' => 'Инженер',
            'country' => 'Россия',
            'city' => 5,
            'balance' => 123.45,
            'reservedBalance' => 23,
        ], $response->inertiaProps('profile'));
        $this->assertNull($response->inertiaProps('user'));
    }

    public function test_age_is_counted_from_the_birth_date_and_zero_is_not_an_age(): void
    {
        $this->travelTo('2026-12-27 12:00:00');
        $user = $this->createActor('a user');
        $user->forceFill(['age' => 30, 'birth_date' => '1985-12-28'])->save();

        $this->assertSame(40, $this->actingAs($user)->get(route('profile'))->assertOk()->inertiaProps('profile.age'));

        $user->forceFill(['age' => 0, 'birth_date' => null])->save();
        $this->assertNull($this->get(route('profile'))->assertOk()->inertiaProps('profile.age'));
    }

    public function test_settings_get_only_what_their_form_shows(): void
    {
        /** @var User $user */
        $user = User::factory()->unverified()->create(['job' => 'Инженер', 'country' => null, 'city' => 5]);

        $response = $this->actingAs($user)->get(route('profile.edit'))->assertOk();

        $this->assertSame(['job' => 'Инженер', 'country' => null, 'city' => 5], $response->inertiaProps('profile'));
        $this->assertTrue($response->inertiaProps('mustVerifyEmail'));

        $user->markEmailAsVerified();
        $this->assertFalse($this->get(route('profile.edit'))->assertOk()->inertiaProps('mustVerifyEmail'));
    }

    public function test_secrets_do_not_reach_any_page_of_the_user(): void
    {
        $user = $this->createActor('a super admin');
        $user->forceFill(self::SECRETS)->save();
        $user->refresh();
        Promo::factory()->createOne(['user_id' => $user->id, 'moderation_status' => PromoModerationStatus::DRAFT]);
        $this->actingAs($user);

        $routes = ['main', 'dashboard', 'profile', 'profile.edit', 'password.edit', 'two-factor.settings', 'tarif.plans', 'promos.create'];
        $urls = [...array_combine($routes, array_map(route(...), $routes)), 'drafts' => route('profile', ['tab' => 'drafts'])];

        foreach ($urls as $route => $url) {
            $content = (string) $this->get($url)->assertOk()->getContent();

            foreach (self::SECRETS as $field => $value) {
                $this->assertStringNotContainsString($field, $content, "{$route}: {$field}");
                $this->assertStringNotContainsString($value, $content, "{$route}: {$field}");
            }

            $this->assertStringNotContainsString($user->password, $content, $route);
        }
    }

    public function test_secrets_are_not_serialized_with_the_model(): void
    {
        /** @var User $user */
        $user = User::factory()->create(self::SECRETS);

        $this->assertSame([], array_intersect_key($user->refresh()->toArray(), ['password' => true, ...self::SECRETS]));
    }

    public function test_two_sessions_in_a_row_do_not_mix_their_users(): void
    {
        $moderator = $this->createActor('a user and moderator');
        $user = $this->createActor('a user');

        foreach ([$moderator, $user, $moderator] as $signedIn) {
            $this->post(route('login'), ['email' => $signedIn->email, 'password' => 'password'])->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($signedIn);

            $shared = $this->get(route('profile'))->assertOk()->inertiaProps('auth.user');
            $this->assertSame([
                'name' => $signedIn->name,
                'email' => $signedIn->email,
                'can' => ['moderatePromos' => $signedIn->is($moderator)],
            ], $shared);

            $this->post(route('logout'))->assertRedirect();
            $this->assertNull($this->get(route('main'))->assertOk()->inertiaProps('auth.user'));
        }
    }

    public function test_taken_permission_is_gone_on_the_next_page(): void
    {
        $user = $this->createActor('a user who may moderate');
        $this->assertTrue($this->actingAs($user)->get(route('main'))->inertiaProps('auth.user.can.moderatePromos'));

        $user->revokePermissionTo('moderate promos');

        $this->assertFalse($this->get(route('main'))->inertiaProps('auth.user.can.moderatePromos'));
    }

    /**
     * @return list<int>
     */
    private function listedIds(mixed $promos): array
    {
        /** @var list<array{id: int}> $promos */
        return array_column($promos, 'id');
    }
}
