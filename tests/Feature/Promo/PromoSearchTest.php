<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType;
use App\Models\City;
use App\Models\Promo;
use Tests\PromoDatabaseTestCase;

class PromoSearchTest extends PromoDatabaseTestCase
{
    public function test_search_on_the_home_page_looks_through_all_published_promos(): void
    {
        $onHomePage = Promo::factory()->active()->createOne(['name' => 'Пицца в подарок', 'show_on_home' => true]);
        $notPaid = Promo::factory()->active()->createOne(['name' => 'Пицца за полцены', 'show_on_home' => false]);
        Promo::factory()->active()->create(['name' => 'Кофе за рубль', 'show_on_home' => true]);
        Promo::factory()->pending()->create(['name' => 'Пицца на модерации', 'show_on_home' => true]);

        $found = $this->get(route('main', ['search' => 'Пицца']))->assertOk();

        $this->assertEqualsCanonicalizing([$onHomePage->id, $notPaid->id], array_column((array) $found->inertiaProps('promos'), 'id'));
        $this->assertNotContains($notPaid->id, array_column((array) $this->get(route('main'))->inertiaProps('promos'), 'id'));
    }

    public function test_filters_look_through_all_published_promos_too(): void
    {
        /** @var City $city */
        $city = City::factory()->create();
        $promo = Promo::factory()->active()->createOne(['show_on_home' => false]);
        $promo->cities()->attach($city);
        Promo::factory()->active()->create(['show_on_home' => true]);

        $this->assertSame([$promo->id], array_column((array) $this->get(route('main', ['city' => $city->id]))->assertOk()->inertiaProps('promos'), 'id'));
    }

    public function test_nothing_found_gives_an_empty_list_and_the_query(): void
    {
        Promo::factory()->active()->create(['name' => 'Кофе за рубль', 'show_on_home' => true]);

        $page = $this->get(route('main', ['search' => ' нет такого ']))->assertOk();

        $this->assertSame([], $page->inertiaProps('promos'));
        $this->assertNull($page->inertiaProps('nextCursor'));
        $this->assertSame('нет такого', $page->inertiaProps('filters.search'));
    }

    public function test_zero_is_a_query_too(): void
    {
        $promo = Promo::factory()->active()->createOne(['name' => 'Рассрочка 0%', 'show_on_home' => false]);

        $this->assertSame([$promo->id], array_column((array) $this->get(route('main', ['search' => '0']))->assertOk()->inertiaProps('promos'), 'id'));
    }

    public function test_results_of_a_search_come_in_portions(): void
    {
        Promo::factory()->active()->count(13)->create(['name' => 'Пицца', 'show_on_home' => false]);

        $first = $this->get(route('main', ['search' => 'Пицца']))->assertOk();
        $second = $this->get(route('main', ['search' => 'Пицца', 'cursor' => $first->inertiaProps('nextCursor')]))->assertOk();

        $ids = array_column([...(array) $first->inertiaProps('promos'), ...(array) $second->inertiaProps('promos')], 'id');
        $this->assertCount(12, (array) $first->inertiaProps('promos'));
        $this->assertCount(13, array_unique($ids));
        $this->assertNull($second->inertiaProps('nextCursor'));
    }

    public function test_link_of_the_menu_names_the_type_by_its_code(): void
    {
        $cashback = Promo::factory()->active()->createOne(['promo_type_id' => $this->type(PromoType::CASHBACK)->id, 'show_on_home' => false]);
        Promo::factory()->active()->create(['promo_type_id' => $this->type(PromoType::GIFT)->id, 'show_on_home' => true]);

        $page = $this->get(route('main', ['promo_type' => 'cashback']))->assertOk();

        $this->assertSame([$cashback->id], array_column((array) $page->inertiaProps('promos'), 'id'));
        $this->assertSame($this->type(PromoType::CASHBACK)->id, $page->inertiaProps('filters.promo_type'));
    }
}
