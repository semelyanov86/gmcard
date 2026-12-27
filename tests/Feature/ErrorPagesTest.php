<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        Route::any('/broken/{status}', static fn (int $status) => abort($status, headers: ['Retry-After' => '60']));
        Route::any('/admin/broken/{status}', static fn (int $status) => abort($status));
        Route::get('/crash', static fn () => throw new RuntimeException('secret reason'));
        Route::middleware('web')->put('/expired', static fn () => throw new TokenMismatchException());
    }

    /**
     * @return list<array{int, string, bool}>
     */
    public static function errors(): array
    {
        return [
            [403, 'Нет доступа', true],
            [404, 'Страница не найдена', true],
            [419, 'Страница устарела', false],
            [429, 'Слишком много запросов', false],
            [500, 'Что-то сломалось', false],
            [503, 'Сайт обновляется', false],
        ];
    }

    /**
     * There is no database in this test and no built frontend, so a page that asks for them would fail.
     */
    #[DataProvider('errors')]
    public function test_error_has_a_page_of_the_site(int $status, string $title, bool $hasSearch): void
    {
        config(['database.default' => 'missing']);

        $page = $this->get("/broken/{$status}")->assertStatus($status)->assertHeader('Retry-After', '60');

        $page->assertSeeHtml("<h1>{$title}</h1>")->assertSeeHtml('href="/"')->assertDontSee('/build/');
        $this->assertSame($hasSearch, str_contains((string) $page->getContent(), 'name="search"'));
    }

    public function test_unexpected_error_does_not_show_its_reason(): void
    {
        Exceptions::fake();

        $this->get('/crash')->assertInternalServerError()->assertSee('Что-то сломалось')->assertDontSee('secret reason');
    }

    public function test_developers_keep_the_page_of_the_framework(): void
    {
        config(['app.debug' => true]);
        Exceptions::fake();

        // The page of the framework quotes this file, so the title is looked for together with its unescaped tag.
        $this->get('/crash')->assertInternalServerError()->assertDontSeeHtml('<h1>Что-то сломалось</h1>');
    }

    public function test_scripts_and_the_admin_panel_keep_their_answers(): void
    {
        $this->getJson('/broken/404')->assertNotFound()->assertHeader('Content-Type', 'application/json');
        $this->get('/admin/broken/404')->assertNotFound()->assertDontSee('Страница не найдена');
        $this->withHeader('X-Livewire', 'true')->post('/broken/419')->assertStatus(419)->assertDontSee('Страница устарела');
    }

    public function test_visit_from_another_page_opens_the_error_as_a_whole_page(): void
    {
        $this->withHeader('X-Inertia', 'true')->get('/broken/404?from=menu')
            ->assertConflict()
            ->assertHeader('X-Inertia-Location', url('/broken/404?from=menu'));
    }

    public function test_answer_to_a_part_of_a_page_keeps_its_status(): void
    {
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'MainPage'])->get('/broken/404')->assertNotFound();
        $this->withHeader('X-Inertia', 'true')->post('/broken/403')->assertForbidden()->assertSee('Нет доступа');
    }

    public function test_expired_form_stays_open_with_a_message(): void
    {
        $this->from('/settings/password')
            ->withHeader('X-Inertia', 'true')
            ->put('/expired')
            ->assertStatus(303)
            ->assertRedirect('/settings/password')
            ->assertSessionHas('error')
            ->assertSessionHasErrors('page');
    }
}
