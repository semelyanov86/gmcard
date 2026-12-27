<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\ProfileTab;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

/**
 * The personal account loads the promos of the open tab and only counts the others.
 */
class ProfileTabsTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function closedTabs(): array
    {
        return [
            'nothing is asked' => ['a moderator', []],
            'unknown tab' => ['a moderator', ['tab' => 'favourites']],
            'queue for a user' => ['a user', ['tab' => 'moderation']],
        ];
    }

    /**
     * @return array<string, array{string|null, array<string, string>}>
     */
    public static function pagesOfAFailedDecision(): array
    {
        return [
            'from the queue' => ['profile', ['tab' => 'moderation']],
            'from the first tab' => ['profile', []],
            'from another page' => ['main', []],
        ];
    }

    /**
     * @return array<string, array{ProfileTab, PromoModerationStatus}>
     */
    public static function longTabs(): array
    {
        return [
            'own drafts' => [ProfileTab::DRAFTS, PromoModerationStatus::DRAFT],
            'queue of the moderators' => [ProfileTab::MODERATION, PromoModerationStatus::PENDING],
        ];
    }

    public function test_tab_shows_its_promos_and_the_numbers_of_the_others(): void
    {
        $user = $this->createActor('a user');
        $ids = $this->createPromosOfEveryTab($user);
        $this->createPromosOfEveryTab($this->createOwner());
        $this->actingAs($user);

        foreach (ProfileTab::OWN_PROMOS as $tab) {
            $page = $this->get(route('profile', ['tab' => $tab]))->assertOk();

            $this->assertSame($tab->value, $page->inertiaProps('tab'));
            $this->assertSame($ids[$tab->value], $this->listedIds($page->inertiaProps('promos')), $tab->value);
            $this->assertSame(array_map(count(...), $ids), $page->inertiaProps('tabCounts'), $tab->value);
        }
    }

    /**
     * A moderator sees own requests in both lists.
     */
    public function test_queue_has_the_requests_of_everybody_and_the_personal_tab_only_own_ones(): void
    {
        $moderator = $this->createActor('a moderator');
        $own = Promo::factory()->pending()->createOne(['user_id' => $moderator->id, 'created_at' => now()->subHour()]);
        $foreign = Promo::factory()->pending()->createOne(['user_id' => $this->createOwner()->id]);
        $this->actingAs($moderator);

        $queue = $this->get(route('profile', ['tab' => 'moderation']))->assertOk();
        $personal = $this->get(route('profile', ['tab' => 'pending']))->assertOk();

        $this->assertSame([$foreign->id, $own->id], $this->listedIds($queue->inertiaProps('promos')));
        $this->assertSame([$own->id], $this->listedIds($personal->inertiaProps('promos')));
        $this->assertSame(
            ['pending' => 1, 'active' => 0, 'completed' => 0, 'rejected' => 0, 'drafts' => 0, 'moderation' => 2],
            $queue->inertiaProps('tabCounts'),
        );
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('closedTabs')]
    public function test_first_tab_opens_instead_of_a_closed_one(string $actor, array $query): void
    {
        Promo::factory()->pending()->createOne();

        $page = $this->actingAs($this->createActor($actor))->get(route('profile', $query))->assertOk();

        $this->assertSame('profile', $page->inertiaProps('tab'));
        $this->assertSame([], $page->inertiaProps('promos'));
        $this->assertNull($page->inertiaProps('nextCursor'));
    }

    #[DataProvider('longTabs')]
    public function test_tab_gives_every_promo_once(ProfileTab $tab, PromoModerationStatus $status): void
    {
        $moderator = $this->createActor('a moderator');
        $ids = Promo::factory()
            ->count(27)
            ->create(['user_id' => $moderator->id, 'moderation_status' => $status])
            ->modelKeys();
        $this->actingAs($moderator);

        $portions = [];
        $cursor = null;

        do {
            $page = $this->get(route('profile', ['tab' => $tab, 'cursor' => $cursor]))->assertOk();
            $portions[] = $this->listedIds($page->inertiaProps('promos'));
            $cursor = $page->inertiaProps('nextCursor');
        } while ($cursor !== null && count($portions) < 10);

        $this->assertSame([12, 12, 3], array_map(count(...), $portions));
        $this->assertSame(array_reverse($ids), array_merge(...$portions));
    }

    /**
     * The values of a cursor would go to the database, see PromoPagingTest for the other wrong ones.
     */
    public function test_foreign_cursor_is_refused(): void
    {
        $url = route('profile', ['tab' => 'drafts']);

        $this->actingAs($this->createActor('a user'))
            ->from($url)
            ->get(route('profile', ['tab' => 'drafts', 'cursor' => 'page-2']))
            ->assertRedirect($url)
            ->assertSessionHasErrors('cursor');
    }

    public function test_another_tab_replaces_the_list_and_asks_for_nothing_else(): void
    {
        $user = $this->createActor('a user');
        $ids = $this->createPromosOfEveryTab($user);

        $this->actingAs($user)->get(route('profile'))->assertOk();

        $response = $this
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => Inertia::getVersion(),
                'X-Inertia-Partial-Component' => 'Profile/Profile',
                'X-Inertia-Partial-Data' => 'promos,nextCursor,tab,tabCounts',
            ])
            ->get(route('profile', ['tab' => 'drafts']))
            ->assertOk()
            ->assertJsonPath('url', route('profile', ['tab' => 'drafts'], absolute: false))
            ->assertJsonMissingPath('mergeProps')
            ->assertJsonMissingPath('props.profile')
            ->assertJsonMissingPath('props.categories');

        $this->assertSame($ids['drafts'], $this->listedIds($response->json('props.promos')));
    }

    public function test_card_shows_the_beginning_of_a_long_text(): void
    {
        $user = $this->createActor('a user');
        Promo::factory()->createOne(['user_id' => $user->id, 'description' => '<p>' . str_repeat('слово ', 500) . '</p>']);

        $page = $this->actingAs($user)->get(route('profile', ['tab' => 'drafts']))->assertOk();

        $description = $page->inertiaProps('promos.0.description');
        $this->assertIsString($description);
        $this->assertStringStartsWith('слово слово', $description);
        $this->assertStringEndsWith('…', $description);
        $this->assertLessThanOrEqual(161, mb_strlen($description));
    }

    /**
     * @param  array<string, string>  $query
     */
    #[DataProvider('pagesOfAFailedDecision')]
    public function test_failed_decision_returns_to_the_open_tab(string $route, array $query): void
    {
        $promo = Promo::factory()->active()->createOne();
        $url = route($route, $query);

        $this->actingAs($this->createActor('a moderator'))
            ->from($url)
            ->post(route('moderation.promos.approve', $promo), ['revision' => 1])
            ->assertRedirect($route === 'profile' ? $url : route('profile'))
            ->assertSessionHas('error');
    }

    public function test_rejected_request_returns_to_the_queue(): void
    {
        $promo = Promo::factory()->pending()->createOne();

        $this->actingAs($this->createActor('a moderator'))
            ->post(route('moderation.promos.reject', $promo), ['revision' => 1, 'rejection_reason' => 'Синтетическая причина'])
            ->assertRedirect(route('profile', ['tab' => 'moderation']))
            ->assertSessionHas('success', 'Акция отклонена');
    }

    /**
     * Different numbers in the tabs, so a mixed up one is noticed.
     *
     * @return array<string, list<int>> Ids by the tabs, new promos go first
     */
    private function createPromosOfEveryTab(User $user): array
    {
        $factory = Promo::factory()->state(['user_id' => $user->id]);
        $promos = [
            'pending' => $factory->pending()->count(1)->create(),
            'active' => $factory->active()->count(2)->create()->concat($factory->scheduled()->count(1)->create()),
            'completed' => $factory->completed()->count(2)->create(),
            'rejected' => $factory->state(['moderation_status' => PromoModerationStatus::REJECTED])->count(4)->create(),
            'drafts' => $factory->count(5)->create(),
        ];

        return array_map(
            /** @param Collection<int, Promo> $promos */
            static fn (Collection $promos): array => array_values(array_map(static fn (Promo $promo): int => $promo->id, array_reverse($promos->all()))),
            $promos,
        );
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
