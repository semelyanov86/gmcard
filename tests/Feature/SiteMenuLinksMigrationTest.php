<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MenuType;
use App\Models\Menu;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteMenuLinksMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRATION = '2026_12_27_131103_correct_links_of_site_menus';

    private const array SEEDED = [
        ['navbar', 'Главная', '/'],
        ['navbar', 'Кэшбэк', '/#popular'],
        ['navbar', 'GM', '/help/about-gm1lp'],
        ['navbar', '₽', '/help/about-discounts-service'],
        ['promo_sidebar', 'Личный кабинет', '/profile'],
        ['promo_sidebar', 'Мои акции', '/profile'],
        ['promo_sidebar', 'Мои акции с купонами', '/profile'],
        ['promo_sidebar', 'Мои купоны', '/profile'],
        ['promo_sidebar', 'Мои черновики', '/profile'],
    ];

    public function test_seeded_links_get_the_pages_that_they_name(): void
    {
        $this->storeMenu(self::SEEDED);

        $this->runMigration();

        $this->assertSame([
            ['Главная', '/', true],
            ['Кэшбэк', '/?promo_type=cashback', true],
            ['О GM', '/help/about-gm1lp', true],
            ['О скидках', '/help/about-discounts-service', true],
            ['Личный кабинет', '/profile', true],
            ['Мои акции', '/profile?tab=active', true],
            ['Мои акции с купонами', '/profile', false],
            ['Мои купоны', '/profile', false],
            ['Мои черновики', '/profile?tab=drafts', true],
        ], $this->storedMenu());
    }

    public function test_links_corrected_by_an_administrator_stay(): void
    {
        $corrected = [
            ['navbar', 'Кэшбэк', '/categories/5/promos'],
            ['navbar', 'GM', '/help/our-story'],
            ['navbar', 'Рубли', '/help/about-discounts-service'],
            ['promo_sidebar', 'Мои акции', '/profile?tab=completed'],
            ['promo_sidebar', 'Купоны', '/profile'],
            ['sidebar', 'Мои черновики', '/profile'],
        ];
        $this->storeMenu($corrected);

        $this->runMigration();

        $this->assertSame(array_map(static fn (array $item): array => [$item[1], $item[2], true], $corrected), $this->storedMenu());
    }

    public function test_a_new_installation_gets_the_same_links(): void
    {
        $this->storeMenu(self::SEEDED);
        $this->runMigration();
        $migrated = $this->activeLinks();

        Menu::query()->delete();
        $this->seed(MenuSeeder::class);

        $this->assertSame([], array_diff_assoc($migrated, $this->activeLinks()));
        $this->assertArrayNotHasKey('Мои купоны', $this->activeLinks());
    }

    private function runMigration(): void
    {
        DB::table('migrations')->where('migration', self::MIGRATION)->delete();
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
    }

    /**
     * @param  list<array{string, string, string}>  $items
     */
    private function storeMenu(array $items): void
    {
        foreach ($items as $order => [$type, $label, $url]) {
            DB::table('menus')->insert(['type' => $type, 'label' => $label, 'url' => $url, 'order' => $order, 'is_active' => true]);
        }
    }

    /**
     * @return list<array{string, string, bool}>
     */
    private function storedMenu(): array
    {
        return array_values(DB::table('menus')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $item): array => [$item->label, $item->url, (bool) $item->is_active])
            ->all());
    }

    /**
     * @return array<string, string>
     */
    private function activeLinks(): array
    {
        return Menu::query()
            ->where('is_active', true)
            ->where('type', '!=', MenuType::SIDEBAR)
            ->get()
            ->mapWithKeys(static fn (Menu $item): array => [$item->label => $item->url])
            ->all();
    }
}
