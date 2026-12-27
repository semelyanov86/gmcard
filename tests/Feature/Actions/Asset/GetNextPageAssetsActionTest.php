<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Asset;

use App\Actions\Asset\GetNextPageAssetsAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\TestCase;

class GetNextPageAssetsActionTest extends TestCase
{
    use RefreshDatabase;

    private string $publicPath;

    /**
     * A small build of its own, because the tests run without the built assets of the project.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->publicPath = sys_get_temp_dir() . '/assets-' . Str::random(12);
        File::ensureDirectoryExists($this->publicPath . '/build');
        File::put($this->publicPath . '/build/manifest.json', (string) json_encode([
            'resources/js/app.ts' => ['file' => 'assets/app.js', 'src' => 'resources/js/app.ts', 'isEntry' => true, 'dynamicImports' => [
                'resources/js/pages/MainPage.vue',
                'resources/js/pages/Category/CategoryPromosPage.vue',
                'resources/js/pages/Promo/ShowPromo.vue',
                'resources/js/pages/auth/AuthPage.vue',
                'resources/js/pages/landing/UserLanding.vue',
                'resources/js/pages/Promo/CreatePromo.vue',
            ]],
            '_shared.js' => ['file' => 'assets/shared.js', 'imports' => ['resources/js/app.ts']],
            '_gallery.js' => ['file' => 'assets/gallery.js', 'imports' => ['resources/js/app.ts'], 'css' => ['assets/gallery.css']],
            '_gallery.css' => ['file' => 'assets/gallery.css', 'src' => '_gallery.css'],
            'resources/js/pages/MainPage.vue' => $this->pageChunk('MainPage', ['_shared.js']),
            'resources/js/pages/Category/CategoryPromosPage.vue' => $this->pageChunk('Category/CategoryPromosPage', ['_shared.js']),
            'resources/js/pages/Promo/ShowPromo.vue' => $this->pageChunk('Promo/ShowPromo', ['_shared.js', '_gallery.js'], ['resources/js/lib/photoViewer.ts']),
            'resources/js/pages/auth/AuthPage.vue' => $this->pageChunk('auth/AuthPage', []),
            'resources/js/pages/landing/UserLanding.vue' => $this->pageChunk('landing/UserLanding', []),
            'resources/js/pages/Promo/CreatePromo.vue' => $this->pageChunk('Promo/CreatePromo', ['_shared.js'], ['resources/js/components/Promo/RichTextEditor.vue']),
            'resources/js/lib/photoViewer.ts' => ['file' => 'assets/photoViewer.js', 'src' => 'resources/js/lib/photoViewer.ts', 'isDynamicEntry' => true],
            'resources/js/components/Promo/RichTextEditor.vue' => ['file' => 'assets/RichTextEditor.js', 'src' => 'resources/js/components/Promo/RichTextEditor.vue', 'isDynamicEntry' => true],
        ], JSON_THROW_ON_ERROR));

        $this->withVite();
        $this->app->usePublicPath($this->publicPath);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    public function test_home_page_gets_in_advance_only_the_missing_files_of_the_next_pages(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $this->assertEqualsCanonicalizing([
            '/build/assets/CategoryPromosPage.js',
            '/build/assets/ShowPromo.js',
            '/build/assets/gallery.js',
            '/build/assets/gallery.css',
            '/build/assets/AuthPage.js',
        ], $this->prefetchedFiles($response));
        $this->assertStringNotContainsString('ShowPromo', (string) $response->headers->get('Link'));
    }

    public function test_heavy_libraries_and_unrelated_pages_are_not_mentioned_on_the_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('assets/MainPage.js')
            ->assertDontSee('RichTextEditor')
            ->assertDontSee('photoViewer')
            ->assertDontSee('assets/CreatePromo.js')
            ->assertDontSee('assets/UserLanding.js');
    }

    public function test_page_without_usual_next_pages_gets_nothing_in_advance(): void
    {
        $response = $this->get('/user-landing');

        $response->assertOk();
        $this->assertSame([], $this->prefetchedFiles($response));
    }

    /**
     * A missing page would break the current one, because Vite fails on an unknown file.
     */
    public function test_every_named_page_exists(): void
    {
        foreach (GetNextPageAssetsAction::NEXT_PAGES as $page => $nextPages) {
            foreach ([$page, ...$nextPages] as $name) {
                $this->assertFileExists(resource_path("js/pages/{$name}.vue"));
            }
        }
    }

    /**
     * @param  list<string>  $imports
     * @param  list<string>  $dynamicImports
     * @return array<string, mixed>
     */
    private function pageChunk(string $page, array $imports, array $dynamicImports = []): array
    {
        return [
            'file' => 'assets/' . basename($page) . '.js',
            'src' => "resources/js/pages/{$page}.vue",
            'isDynamicEntry' => true,
            'imports' => ['resources/js/app.ts', ...$imports],
            'dynamicImports' => $dynamicImports,
        ];
    }

    /**
     * @param  TestResponse<\Symfony\Component\HttpFoundation\Response>  $response
     * @return list<string>
     */
    private function prefetchedFiles(TestResponse $response): array
    {
        preg_match_all('/<link rel="prefetch" href="([^"]+)">/', (string) $response->getContent(), $matches);

        return array_map(static fn (string $address): string => (string) parse_url($address, PHP_URL_PATH), $matches[1]);
    }
}
