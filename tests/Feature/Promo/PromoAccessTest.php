<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\Promo\PromoState;
use App\Models\Promo;
use App\Models\TariffPlan;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

/**
 * Every operation of the site asks the policy. The whole matrix of the policy is in
 * Tests\Feature\Policies\PromoPolicyTest.
 */
class PromoAccessTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    /**
     * The promo before the operation, the request and the states of the promos of the owner after it.
     *
     * @return array<string, array{'draft'|'pending'|'active', 'GET'|'POST'|'PUT'|'DELETE', string, array<string, mixed>, list<PromoState>}>
     */
    public static function ownerOperations(): array
    {
        return [
            'edit' => ['active', 'GET', 'promos.edit', [], [PromoState::ACTIVE]],
            'price' => ['active', 'GET', 'promos.edit.placement-quote', ['duration_days' => 7], [PromoState::ACTIVE]],
            'submit' => ['draft', 'PUT', 'promos.update', ['is_draft' => false], [PromoState::MODERATION]],
            'withdraw' => ['pending', 'PUT', 'promos.update', ['is_draft' => true], [PromoState::DRAFT]],
            'duplicate' => ['active', 'POST', 'promos.duplicate', [], [PromoState::ACTIVE, PromoState::DRAFT]],
            'complete' => ['active', 'POST', 'promos.complete', [], [PromoState::COMPLETED]],
            'delete' => ['active', 'DELETE', 'promos.destroy', [], []],
        ];
    }

    /**
     * @return array<string, array{'GET'|'POST', string, array<string, mixed>, PromoState}>
     */
    public static function moderationOperations(): array
    {
        return [
            'see' => ['GET', 'moderation.promos.show', [], PromoState::MODERATION],
            'reject form' => ['GET', 'moderation.promos.reject-form', [], PromoState::MODERATION],
            'reject' => ['POST', 'moderation.promos.reject', ['rejection_reason' => 'Неверное описание акции', 'revision' => 1], PromoState::REJECTED],
            'approve' => ['POST', 'moderation.promos.approve', ['revision' => 1], PromoState::ACTIVE],
        ];
    }

    /**
     * @param  'draft'|'pending'|'active'  $state
     * @param  'GET'|'POST'|'PUT'|'DELETE'  $method
     * @param  array<string, mixed>  $input
     * @param  list<PromoState>  $after
     */
    #[DataProvider('ownerOperations')]
    public function test_only_the_owner_does_it(string $state, string $method, string $route, array $input, array $after): void
    {
        TariffPlan::factory()->createOne(['slug' => TariffPlan::FREE_SLUG, 'ads_count' => 5]);
        $factory = Promo::factory();
        /** @var Promo $promo */
        $promo = ($state === 'draft' ? $factory : $factory->{$state}())->create();
        $owner = $promo->user()->sole();
        $input = $method === 'PUT' ? [...$this->validInput(), ...$input] : $input;
        $stored = $promo->refresh()->getAttributes();

        $this->request($method, $route, $promo, $input)->assertRedirect(route('login'));

        foreach (['a user', 'a moderator', 'an admin', 'a super admin'] as $actor) {
            $this->actingAs($this->createActor($actor))->request($method, $route, $promo, $input)->assertForbidden();
        }

        $this->assertSame($stored, $promo->refresh()->getAttributes());
        $this->assertDatabaseCount('promos', 1);

        $this->actingAs($owner)
            ->request($method, $route, $promo, $input)
            ->assertStatus($method === 'GET' ? 200 : 302)
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');
        $this->assertSame($after, $owner->promos()->orderBy('id')->get()->map(static fn (Promo $promo): PromoState => $promo->state())->all());
    }

    /**
     * @param  'GET'|'POST'  $method
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('moderationOperations')]
    public function test_only_moderators_do_it(string $method, string $route, array $input, PromoState $after): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();
        $stored = $promo->refresh()->getAttributes();

        $this->request($method, $route, $promo, $input)->assertRedirect(route('login'));

        foreach ([$promo->user()->sole(), $this->createActor('a user'), $this->createActor('a user who may enter the panel')] as $user) {
            $this->actingAs($user)->request($method, $route, $promo, $input)->assertForbidden();
        }

        $this->assertSame($stored, $promo->refresh()->getAttributes());

        foreach (self::MODERATORS as $actor) {
            /** @var Promo $waiting */
            $waiting = Promo::factory()->pending()->create();

            $this->actingAs($this->createActor($actor))
                ->request($method, $route, $waiting, $input)
                ->assertStatus($method === 'GET' ? 200 : 302)
                ->assertSessionHasNoErrors()
                ->assertSessionMissing('error');
            $this->assertSame($after, $waiting->refresh()->state());
        }
    }

    /**
     * @param  'GET'|'POST'|'PUT'|'DELETE'  $method
     * @param  array<string, mixed>  $input
     * @return TestResponse<Response>
     */
    private function request(string $method, string $route, Promo $promo, array $input): TestResponse
    {
        return $method === 'GET'
            ? $this->get(route($route, [$promo, ...$input]))
            : $this->call($method, route($route, $promo), $input);
    }
}
