<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ProfileTab;
use App\Models\Category;
use App\Models\HelpPost;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\PromoDatabaseTestCase;

/**
 * Checks the answer itself: search engines may read it without running scripts.
 */
class PageMetaTest extends PromoDatabaseTestCase
{
    public function test_every_page_has_its_own_title(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create(['name' => 'Пицца в подарок']);
        /** @var Promo $draft */
        $draft = Promo::factory()->create(['user_id' => $user->id]);

        $guestPages = array_map(route(...), [
            'main', 'user.landing', 'business.landing', 'tarif.plans', 'help', 'login', 'register', 'password.request', 'two-factor.login',
        ]);
        $userPages = [
            ...array_map(route(...), ['promos.create', 'profile.edit', 'password.edit', 'two-factor.settings', 'appearance', 'password.confirm']),
            ...array_map(static fn (ProfileTab $tab): string => route('profile', ['tab' => $tab->value]), [ProfileTab::PROFILE, ...ProfileTab::OWN_PROMOS]),
            route('promos.edit', $draft),
            route('promo.show', $promo),
        ];

        $titles = array_map($this->titleOf(...), $guestPages);
        $this->actingAs($user);
        $titles = [...$titles, ...array_map($this->titleOf(...), $userPages)];

        $this->assertSame([], array_diff_assoc($titles, array_unique($titles)));
        $this->assertNotContains(config('app.name'), $titles);
    }

    public function test_public_pages_describe_what_they_show(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create([
            'name' => 'Пицца & паста',
            'description' => '<p>Вторая пицца</p><p>в подарок. ' . str_repeat('Каждый день. ', 30) . '</p>',
        ]);
        /** @var Category $category */
        $category = Category::factory()->create(['name' => 'Кафе']);
        /** @var HelpPost $post */
        $post = HelpPost::factory()->create(['title' => 'Правила', 'content' => '<p>Будьте вежливы.</p>']);

        $promoPage = (string) $this->get(route('promo.show', $promo))->assertOk()->getContent();
        $this->assertStringContainsString('<title data-inertia="">Пицца &amp; паста — ', $promoPage);
        $description = $this->descriptionOf($promoPage);
        $this->assertStringStartsWith('Вторая пицца в подарок. Каждый день.', $description);
        $this->assertLessThanOrEqual(161, mb_strlen($description));

        $categoryPage = (string) $this->get(route('categories.promos', $category))->assertOk()->getContent();
        $this->assertStringContainsString('Кафе: акции и скидки', $this->titleIn($categoryPage));
        $this->assertStringContainsString('«Кафе»', $this->descriptionOf($categoryPage));

        $this->assertSame('Будьте вежливы.', $this->descriptionOf((string) $this->get(route('help.post', $post->slug))->assertOk()->getContent()));
        $this->assertNotSame('', $this->descriptionOf((string) $this->get(route('main'))->getContent()));
        $this->assertStringNotContainsString('name="description"', (string) $this->get(route('password.request'))->getContent());
    }

    private function titleOf(string $url): string
    {
        return $this->titleIn((string) $this->get($url)->assertOk()->getContent());
    }

    private function titleIn(string $html): string
    {
        return Str::match('/<title data-inertia="">(.+)<\/title>/u', $html);
    }

    private function descriptionOf(string $html): string
    {
        return Str::match('/<meta name="description" content="([^"]*)" data-inertia="description">/u', $html);
    }
}
