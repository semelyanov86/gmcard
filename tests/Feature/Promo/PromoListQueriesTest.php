<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\ProfileTab;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoRestartSkipReason;
use App\Models\Category;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

/**
 * The lists stay as cheap when the table of promos grows: neither the types nor the photos are read for every card.
 */
class PromoListQueriesTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    private Category $category;

    private User $moderator;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        /** @var Category $category */
        $category = Category::factory()->create();
        $this->category = $category;
        $this->moderator = $this->createActor('a moderator');
    }

    /**
     * @return iterable<string, array{string, array<string, string>, array<string, mixed>, int}>
     */
    public static function lists(): iterable
    {
        $completed = ['available_till' => '2026-01-01 12:00:00', 'restart_after_finish_days' => 7, 'restart_skip_reason' => PromoRestartSkipReason::NO_FREE_PLACE];

        yield 'home page' => ['main', [], [], 24];
        yield 'category' => ['categories.promos', [], [], 12];
        yield 'active tab' => ['profile', ['tab' => ProfileTab::ACTIVE->value], [], 12];
        yield 'completed tab' => ['profile', ['tab' => ProfileTab::COMPLETED->value], $completed, 12];
        yield 'pending tab' => ['profile', ['tab' => ProfileTab::PENDING->value], ['moderation_status' => PromoModerationStatus::PENDING], 12];
        yield 'rejected tab' => ['profile', ['tab' => ProfileTab::REJECTED->value], ['moderation_status' => PromoModerationStatus::REJECTED], 12];
        yield 'drafts tab' => ['profile', ['tab' => ProfileTab::DRAFTS->value], ['moderation_status' => PromoModerationStatus::DRAFT], 12];
        yield 'queue of the moderators' => ['profile', ['tab' => ProfileTab::MODERATION->value], ['moderation_status' => PromoModerationStatus::PENDING], 12];
    }

    /**
     * @param  array<string, string>  $query
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('lists')]
    public function test_number_of_queries_does_not_depend_on_the_number_of_promos(string $route, array $query, array $attributes, int $limit): void
    {
        $url = route($route, $route === 'categories.promos' ? $this->category : $query);

        $this->createPromos(2, $attributes);
        $queriesForTwo = $this->countQueries($url, expectedPromos: 2);
        $this->createPromos(28, $attributes);

        $this->assertSame($queriesForTwo, $this->countQueries($url, expectedPromos: $limit));
    }

    /**
     * Every second promo is linked to its type and has a cover. The others keep only the name of the type, and their
     * photos have no cover.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createPromos(int $count, array $attributes): void
    {
        foreach (range(1, $count) as $number) {
            $isOld = $number % 2 === 0;
            $promo = Promo::factory()->active()->createOne([
                'user_id' => $this->moderator->id,
                'show_on_home' => true,
                'img' => $isOld ? null : 'promos/cover.jpg',
                ...$attributes,
            ]);
            $promo->categories()->attach($this->category);
            $promo->photos()->createMany([['path' => 'promos/1.jpg', 'sort_order' => 1], ['path' => 'promos/2.jpg', 'sort_order' => 2]]);

            if ($isOld) {
                DB::table('promos')->where('id', $promo->id)->update(['type' => 'Купон', 'promo_type_id' => null]);
            }
        }
    }

    private function countQueries(string $url, int $expectedPromos): int
    {
        $this->actingAs($this->moderator);
        // The settings and the permissions are read once and then kept.
        $this->get($url)->assertOk();
        DB::enableQueryLog();
        DB::flushQueryLog();

        $promos = $this->get($url)->assertOk()->inertiaProps('promos');

        $queries = count(DB::getQueryLog());
        $this->assertIsArray($promos);
        $this->assertCount($expectedPromos, $promos);

        return $queries;
    }
}
