<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\Address;
use App\Models\Promo;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

/**
 * The buttons of the public page lead only to the site that the owner entered for the promo.
 */
class PromoSiteUrlTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{array<array-key, mixed>|null, string|null}>
     */
    public static function storedLinks(): array
    {
        return [
            'list of the form' => [['web' => ['https://shop.example/sale'], 'vk' => ['https://vk.com/shop']], 'https://shop.example/sale'],
            'text of an old promo' => [['web' => ' http://shop.example '], 'http://shop.example'],
            'only social networks' => [['vk' => ['https://vk.com/shop']], null],
            'another scheme' => [['web' => ['javascript:alert(1)']], null],
            'without a scheme' => [['web' => ['shop.example']], null],
            'emptied' => [['web' => []], null],
            'without names' => [['https://shop.example'], null],
            'nothing' => [null, null],
        ];
    }

    /**
     * @param  array<array-key, mixed>|null  $links
     */
    #[DataProvider('storedLinks')]
    public function test_only_the_site_of_the_promo_is_the_destination(?array $links, ?string $siteUrl): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create(['smm_links' => $links]);
        $promo->addresses()->attach(Address::factory()->createOne(['website' => 'https://office.example']));

        $page = $this->get(route('promo.show', $promo))->assertOk();

        $this->assertSame($siteUrl, $page->inertiaProps('promo.siteUrl'));
        $this->assertSame('https://office.example', $page->inertiaProps('promo.addresses.0.website'));
    }

    /**
     * A page that takes the first link of a network would get the first letter of a text.
     */
    public function test_link_of_an_old_promo_is_shown_whole(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create(['smm_links' => ['vk' => 'https://vk.com/shop']]);

        $page = $this->get(route('promo.show', $promo))->assertOk();

        $this->assertSame(['vk' => ['https://vk.com/shop']], $page->inertiaProps('promo.socialLinks'));
    }
}
