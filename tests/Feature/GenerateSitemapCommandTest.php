<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Sitemap\GenerateSitemapAction;
use App\Models\Category;
use App\Models\HelpPost;
use App\Models\Promo;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use SimpleXMLElement;
use Symfony\Component\Finder\SplFileInfo;
use Tests\PromoDatabaseTestCase;

class GenerateSitemapCommandTest extends PromoDatabaseTestCase
{
    private const array STATIC_PAGES = [
        'https://cards.test/',
        'https://cards.test/user-landing',
        'https://cards.test/business-landing',
        'https://cards.test/tariff/plans',
        'https://cards.test/help',
    ];

    private string $publicPath;

    /**
     * The command writes to a folder of the test, never to the public folder of the project.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->publicPath = sys_get_temp_dir() . '/sitemap-' . Str::random(12);
        File::makeDirectory($this->publicPath);
        $this->app->usePublicPath($this->publicPath);

        config(['app.url' => 'https://cards.test']);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function unusableSiteAddresses(): iterable
    {
        yield 'missing' => [null];
        yield 'empty' => [''];
        yield 'without a scheme' => ['cards.test'];
    }

    public function test_lists_only_public_pages_with_active_promos_and_their_categories(): void
    {
        $root = $this->createCategory();
        $branch = $this->createCategory($root);
        $this->createCategory($root);
        $other = $this->createCategory();
        HelpPost::factory()->create(['slug' => 'payments']);
        $active = Promo::factory()->active()->hasAttached($branch)->create();
        Promo::factory()->completed()->hasAttached($other)->create();
        Promo::factory()->scheduled()->hasAttached($other)->create();
        Promo::factory()->pending()->hasAttached($other)->create();
        Promo::factory()->hasAttached($other)->create();

        $this->generate()->assertSuccessful()->run();

        $this->assertEqualsCanonicalizing([
            ...self::STATIC_PAGES,
            'https://cards.test/help/payments',
            "https://cards.test/categories/{$root->id}/promos",
            "https://cards.test/categories/{$branch->id}/promos",
            "https://cards.test/promo/show/{$active->id}",
        ], array_keys($this->sitemap()));
    }

    public function test_every_listed_page_opens_for_a_guest_under_its_canonical_address(): void
    {
        HelpPost::factory()->create(['slug' => 'payments']);
        Promo::factory()->active()->hasAttached(Category::factory())->create();

        $this->generate()->assertSuccessful()->run();

        $addresses = array_keys($this->sitemap());
        $this->assertCount(8, $addresses);

        foreach ($addresses as $address) {
            $this->get($address)
                ->assertOk()
                ->assertHeaderMissing('X-Robots-Tag')
                ->assertSeeHtml('<link rel="canonical" href="' . mb_rtrim($address, '/') . '">');
        }
    }

    public function test_lists_the_static_pages_when_the_catalog_is_empty(): void
    {
        $this->generate()->assertSuccessful()->run();

        $this->assertSame(array_fill_keys(self::STATIC_PAGES, null), $this->sitemap());
    }

    public function test_gives_the_date_of_the_last_change_only_when_it_is_known(): void
    {
        $this->travelTo('2026-05-10 12:00:00');
        HelpPost::factory()->create(['slug' => 'payments', 'updated_at' => '2026-05-01 08:30:00']);
        $edited = Promo::factory()->active()->create(['started_at' => '2026-05-02 00:00:00', 'updated_at' => '2026-05-03 09:00:00']);
        $approvedInAdvance = Promo::factory()->active()->create(['started_at' => '2026-05-09 00:00:00', 'updated_at' => '2026-05-04 09:00:00']);
        $category = $this->createCategory();
        $category->promos()->attach($edited);

        $this->generate()->assertSuccessful()->run();

        $this->assertEquals([
            ...array_fill_keys(self::STATIC_PAGES, null),
            'https://cards.test/help/payments' => '2026-05-01T08:30:00+00:00',
            "https://cards.test/categories/{$category->id}/promos" => null,
            "https://cards.test/promo/show/{$edited->id}" => '2026-05-03T09:00:00+00:00',
            "https://cards.test/promo/show/{$approvedInAdvance->id}" => '2026-05-09T00:00:00+00:00',
        ], $this->sitemap());
    }

    public function test_escapes_special_characters_of_an_address(): void
    {
        HelpPost::factory()->create(['slug' => 'скидки & <бонусы> "gm"']);

        $this->generate()->assertSuccessful()->run();

        $this->assertContains(
            'https://cards.test/help/%D1%81%D0%BA%D0%B8%D0%B4%D0%BA%D0%B8%20&%20%3C%D0%B1%D0%BE%D0%BD%D1%83%D1%81%D1%8B%3E%20%22gm%22',
            array_keys($this->sitemap()),
        );
    }

    public function test_lists_every_page_of_a_catalog_that_is_read_in_several_portions(): void
    {
        $rows = array_map(static fn (int $number): array => ['title' => "Post {$number}", 'slug' => "post-{$number}", 'content' => ''], range(1, 1_201));
        foreach (array_chunk($rows, 300) as $portion) {
            HelpPost::query()->insert($portion);
        }

        $this->generate()->assertSuccessful()->run();

        $addresses = array_keys($this->sitemap());
        $this->assertCount(count(self::STATIC_PAGES) + 1_201, $addresses);
        $this->assertContains('https://cards.test/help/post-1201', $addresses);
    }

    public function test_a_repeated_run_replaces_the_file_and_leaves_no_other_files(): void
    {
        $promo = Promo::factory()->active()->create();
        $this->generate()->assertSuccessful()->run();
        $this->assertArrayHasKey("https://cards.test/promo/show/{$promo->id}", $this->sitemap());

        $this->travelTo($promo->available_till);
        $this->generate()->assertSuccessful()->run();

        $this->assertSame(self::STATIC_PAGES, array_keys($this->sitemap()));
        $this->assertSame(['sitemap.xml'], $this->publicFiles());
    }

    public function test_keeps_the_previous_file_when_the_generation_fails_halfway(): void
    {
        Promo::factory()->active()->create();
        File::put($this->publicPath . '/sitemap.xml', 'previous');
        Promo::retrieved(static fn (): never => throw new RuntimeException('The database is gone.'));

        $this->assertGenerationFails('The database is gone.');
    }

    #[DataProvider('unusableSiteAddresses')]
    public function test_keeps_the_previous_file_when_the_address_of_the_site_is_not_set(?string $siteAddress): void
    {
        config(['app.url' => $siteAddress]);
        File::put($this->publicPath . '/sitemap.xml', 'previous');

        $this->assertGenerationFails('The sitemap needs the full address of the site in APP_URL.');
    }

    public function test_the_newest_promos_stay_when_the_limit_of_a_sitemap_is_reached(): void
    {
        [, $older, $newest] = Promo::factory()->active()->count(3)->create()->all();
        $path = $this->publicPath . '/sitemap.xml';

        $count = GenerateSitemapAction::run($path, count(self::STATIC_PAGES) + 2);

        $this->assertSame(7, $count);
        $this->assertSame([
            ...self::STATIC_PAGES,
            "https://cards.test/promo/show/{$newest->id}",
            "https://cards.test/promo/show/{$older->id}",
        ], array_keys($this->sitemap()));
    }

    public function test_the_schedule_updates_the_file_every_hour_and_creates_a_missing_one_at_once(): void
    {
        $this->travelTo('2026-05-10 12:07:00');
        $this->assertSame(1, $this->dueRuns());

        File::put($this->publicPath . '/sitemap.xml', 'previous');
        $this->assertSame(0, $this->dueRuns());

        $this->travelTo('2026-05-10 13:00:00');
        $this->assertSame(1, $this->dueRuns());
    }

    private function createCategory(?Category $parent = null): Category
    {
        /** @var Category $category */
        $category = Category::factory()->create(['parent_id' => $parent?->id]);

        return $category;
    }

    private function generate(): PendingCommand
    {
        $command = $this->artisan('sitemap:generate');
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }

    /**
     * The failure goes on as an exception and so gets into the log, because nobody sees the output of the schedule.
     */
    private function assertGenerationFails(string $message): void
    {
        try {
            $this->generate()->run();
            $this->fail('The failure is not reported.');
        } catch (RuntimeException $exception) {
            $this->assertSame($message, $exception->getMessage());
        }

        $this->assertSame('previous', File::get($this->publicPath . '/sitemap.xml'));
        $this->assertSame(['sitemap.xml'], $this->publicFiles());
    }

    /**
     * @return array<string, string|null> Dates of the last change by the addresses
     */
    private function sitemap(): array
    {
        $xml = new SimpleXMLElement(File::get($this->publicPath . '/sitemap.xml'));
        $this->assertSame(['' => 'http://www.sitemaps.org/schemas/sitemap/0.9'], $xml->getDocNamespaces());
        $pages = [];

        foreach ($xml->url as $url) {
            $this->assertArrayNotHasKey((string) $url->loc, $pages);
            $pages[(string) $url->loc] = isset($url->lastmod) ? CarbonImmutable::parse((string) $url->lastmod)->toAtomString() : null;
        }

        return $pages;
    }

    /**
     * @return array<int, string>
     */
    private function publicFiles(): array
    {
        return array_map(static fn (SplFileInfo $file): string => $file->getFilename(), File::files($this->publicPath, hidden: true));
    }

    private function dueRuns(): int
    {
        $runs = array_filter(
            resolve(Schedule::class)->events(),
            fn (Event $event): bool => str_contains((string) $event->command, 'sitemap:generate') && $event->isDue($this->app) && $event->filtersPass($this->app),
        );

        return count($runs);
    }
}
