<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Category;
use App\Models\City;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Pagination\Cursor;
use Inertia\Inertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

/**
 * A category gives its promos in portions of 12, each one starts after the last promo of the previous one.
 */
class PromoPagingTest extends PromoDatabaseTestCase
{
    private Category $category;

    private User $owner;

    private City $city;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        $this->category = $this->createCategory();
        $this->owner = $this->createOwner();
        /** @var City $city */
        $city = City::factory()->create();
        $this->city = $city;
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, string}>
     */
    public static function filters(): array
    {
        return [
            'discount in percent' => [
                ['discount_amount' => 20, 'discount_currency' => 'PCT'],
                ['discount_amount' => 500, 'discount_currency' => 'RUB'],
                'min_discount=20',
            ],
            'smaller discount' => [
                ['discount_amount' => 20, 'discount_currency' => 'PCT'],
                ['discount_amount' => 19, 'discount_currency' => 'PCT'],
                'min_discount=20',
            ],
            'part of the name' => [['name' => 'Скидка на чай'], ['name' => 'Скидка на кофе'], 'search=на чай'],
        ];
    }

    /**
     * @return array<string, array{string|array<int, string>}>
     */
    public static function foreignCursors(): array
    {
        $encode = static fn (mixed $position): string => base64_encode((string) json_encode($position));
        $position = ['listed_at' => '2027-01-03 12:00:00', 'id' => 5, '_pointsToNextItems' => true];

        return [
            'text' => ['page-2'],
            'list' => [['page-2']],
            'number' => [$encode(5)],
            'without a position' => [$encode(['_pointsToNextItems' => true])],
            'without a direction' => [$encode(['listed_at' => '2027-01-03 12:00:00', 'id' => 5])],
            'with a wrong moment' => [$encode([...$position, 'listed_at' => 'yesterday'])],
            'with a wrong id' => [$encode([...$position, 'id' => '5 OR 1=1'])],
            'with a list instead of an id' => [$encode([...$position, 'id' => [5]])],
            'backwards' => [$encode([...$position, '_pointsToNextItems' => false])],
        ];
    }

    public function test_portions_have_every_promo_once_in_the_same_order(): void
    {
        // Groups of five share a moment, and every seventh promo was raised.
        $promos = collect(range(0, 29))->map(fn (int $number): Promo => $this->createPromo([
            'created_at' => now()->subMinutes(intdiv($number, 5)),
            'raised_at' => $number % 7 === 0 ? now()->subMinutes(2) : null,
        ]));
        $expected = $promos
            ->sortBy([
                static fn (Promo $first, Promo $second): int => ($second->raised_at ?? $second->created_at) <=> ($first->raised_at ?? $first->created_at),
                static fn (Promo $first, Promo $second): int => $second->id <=> $first->id,
            ])
            ->pluck('id')
            ->all();

        $portions = $this->readPortions();

        $this->assertSame([12, 12, 6], array_map(count(...), $portions));
        $this->assertSame($expected, array_merge(...$portions));
    }

    public function test_last_full_portion_has_no_next_one(): void
    {
        foreach (range(1, 12) as $ignored) {
            $this->createPromo();
        }

        $this->assertSame([12], array_map(count(...), $this->readPortions()));
    }

    /**
     * The schedule changes the list while a visitor reads it. A counted page would repeat promos and skip others.
     */
    public function test_changes_between_the_portions_neither_repeat_nor_skip_promos(): void
    {
        $promos = collect(range(1, 20))->map(fn (int $minutes): Promo => $this->createPromo(['created_at' => now()->subMinutes($minutes)]));
        $first = $this->get($this->url())->assertOk();
        $this->assertSame($promos->take(12)->pluck('id')->all(), $this->listedIds($first->inertiaProps('promos')));

        $this->createPromo(['created_at' => now()]);
        $promos->get(3)?->forceFill(['raised_at' => now()])->save();
        $promos->get(11)?->delete();
        $promos->get(15)?->forceFill(['available_till' => now()->subSecond()])->save();
        $second = $this->get($this->url(['cursor' => $first->inertiaProps('nextCursor')]))->assertOk();

        $this->assertSame($promos->slice(12)->forget(15)->pluck('id')->values()->all(), $this->listedIds($second->inertiaProps('promos')));
        $this->assertNull($second->inertiaProps('nextCursor'));
    }

    public function test_every_portion_keeps_all_filters(): void
    {
        $matching = ['name' => 'Скидка на чай', 'discount_amount' => 20, 'discount_currency' => 'PCT', 'type' => PromoTypeEnum::COUPON];
        $expected = collect(range(1, 13))->map(fn (): int => $this->createPromo($matching, $this->city)->id)->reverse()->values()->all();
        $this->createPromo($matching);
        $this->createPromo([...$matching, 'name' => 'Скидка на кофе'], $this->city);
        $this->createPromo([...$matching, 'discount_amount' => 10], $this->city);
        $this->createPromo([...$matching, 'type' => PromoTypeEnum::GIFT], $this->city);

        $portions = $this->readPortions([
            'city' => $this->city->id,
            'min_discount' => 20,
            'promo_type' => $this->type(PromoTypeEnum::COUPON)->id,
            'search' => 'чай',
        ]);

        $this->assertSame([12, 1], array_map(count(...), $portions));
        $this->assertSame($expected, array_merge(...$portions));
    }

    /**
     * @param  array<string, mixed>  $matching
     * @param  array<string, mixed>  $other
     */
    #[DataProvider('filters')]
    public function test_filter_works_on_the_home_page_and_in_a_category(array $matching, array $other, string $query): void
    {
        $promo = $this->createPromo($matching);
        $this->createPromo($other);

        foreach ([route('main'), $this->url()] as $url) {
            $this->assertSame([$promo->id], $this->listedIds($this->get("{$url}?{$query}")->assertOk()->inertiaProps('promos')));
        }
    }

    public function test_filter_without_matches_gives_an_empty_list(): void
    {
        $this->createPromo();

        $page = $this->get($this->url(['search' => 'нет такой акции']))->assertOk();

        $this->assertSame([], $page->inertiaProps('promos'));
        $this->assertNull($page->inertiaProps('nextCursor'));
    }

    public function test_category_shows_promos_of_its_subcategories(): void
    {
        $child = $this->createCategory($this->category);
        $grandchild = $this->createCategory($child);
        $promo = $this->createPromo();
        $promo->categories()->sync([$grandchild->id]);

        $this->assertSame([[$promo->id]], $this->readPortions());
        $this->assertSame([], $this->get(route('categories.promos', $this->createCategory()))->assertOk()->inertiaProps('promos'));
    }

    /**
     * @param  string|array<int, string>  $cursor
     */
    #[DataProvider('foreignCursors')]
    public function test_foreign_cursor_is_refused(string|array $cursor): void
    {
        $this->createPromo();

        $this->from($this->url())
            ->get($this->url(['cursor' => $cursor]))
            ->assertRedirect($this->url())
            ->assertSessionHasErrors('cursor');
    }

    /**
     * The first portion replaces the list, so a change of a filter never mixes two of them.
     */
    public function test_browser_adds_only_the_next_portion_to_its_list(): void
    {
        foreach (range(1, 13) as $ignored) {
            $this->createPromo();
        }

        $url = $this->url(['search' => 'акция']);
        $this->get($url)->assertOk();
        $headers = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => Inertia::getVersion(),
            'X-Inertia-Partial-Component' => 'Category/CategoryPromosPage',
            'X-Inertia-Partial-Data' => 'promos,nextCursor',
        ];

        $first = $this->withHeaders($headers)->get($url)->assertOk()->assertJsonCount(12, 'props.promos')->assertJsonMissingPath('mergeProps');
        $this->withHeaders($headers)->get($this->url(['search' => 'акция', 'cursor' => $first->json('props.nextCursor')]))
            ->assertOk()
            ->assertJsonCount(1, 'props.promos')
            ->assertJsonPath('mergeProps', ['promos'])
            ->assertJsonPath('matchPropsOn', ['promos.id'])
            ->assertJsonPath('url', $first->json('url'))
            ->assertJsonMissingPath('props.categories');
    }

    public function test_browser_with_old_assets_opens_the_list_from_its_beginning(): void
    {
        $this->createPromo();
        $cursor = new Cursor(['listed_at' => now()->toDateTimeString(), 'id' => 1])->encode();

        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => 'old'])
            ->get($this->url(['search' => 'promo', 'cursor' => $cursor]))
            ->assertConflict()
            ->assertHeader('X-Inertia-Location', $this->url(['search' => 'promo']));
    }

    public function test_home_page_shows_a_selection_of_the_newest_promos(): void
    {
        $promos = collect(range(1, 26))->map(fn (int $minutes): Promo => $this->createPromo(['created_at' => now()->subMinutes($minutes)]));
        $this->createPromo(['show_on_home' => false]);

        $page = $this->get(route('main'))->assertOk();

        $this->assertSame($promos->take(24)->pluck('id')->all(), $this->listedIds($page->inertiaProps('promos')));
    }

    public function test_card_has_the_cover_and_nothing_that_the_list_does_not_show(): void
    {
        $withCover = $this->createPromo(['img' => 'promos/cover.jpg', 'created_at' => now()]);
        $withPhotos = $this->createPromo(['img' => null, 'created_at' => now()->subMinute()]);
        $withoutPhotos = $this->createPromo(['img' => '', 'created_at' => now()->subMinutes(2)]);

        foreach ([$withCover, $withPhotos] as $promo) {
            $promo->photos()->create(['path' => "promos/{$promo->id}-second.jpg", 'sort_order' => 2]);
            $promo->photos()->create(['path' => "promos/{$promo->id}-first.jpg", 'sort_order' => 1]);
        }

        /** @var list<array<string, mixed>> $cards */
        $cards = $this->get($this->url())->assertOk()->inertiaProps('promos');

        $this->assertSame(['id', 'name', 'img', 'type', 'promoTypeIcon'], array_keys($cards[0]));
        $this->assertSame(
            [$withCover->id => 'promos/cover.jpg', $withPhotos->id => "promos/{$withPhotos->id}-first.jpg", $withoutPhotos->id => null],
            array_column($cards, 'img', 'id'),
        );
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function url(array $query = []): string
    {
        return route('categories.promos', ['category' => $this->category, ...$query]);
    }

    private function createCategory(?Category $parent = null): Category
    {
        /** @var Category $category */
        $category = Category::factory()->create(['parent_id' => $parent?->id]);

        return $category;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPromo(array $attributes = [], ?City $city = null): Promo
    {
        $promo = Promo::factory()->active()->createOne(['name' => 'Синтетическая акция', 'user_id' => $this->owner->id, 'show_on_home' => true, ...$attributes]);
        $promo->categories()->attach($this->category);

        if ($city !== null) {
            $promo->cities()->attach($city);
        }

        return $promo;
    }

    /**
     * Presses the button until the list ends.
     *
     * @param  array<string, mixed>  $filters
     * @return list<list<int>>
     */
    private function readPortions(array $filters = []): array
    {
        $portions = [];
        $cursor = null;

        do {
            $page = $this->get($this->url([...$filters, 'cursor' => $cursor]))->assertOk();
            $portions[] = $this->listedIds($page->inertiaProps('promos'));
            $cursor = $page->inertiaProps('nextCursor');
        } while ($cursor !== null && count($portions) < 10);

        return $portions;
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
