<?php

declare(strict_types=1);

namespace Tests\Feature\Help;

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use App\Filament\Resources\HelpPosts\Pages\CreateHelpPost;
use App\Filament\Resources\HelpPosts\Pages\EditHelpPost;
use App\Models\HelpPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Override;
use Tests\CreatesActors;
use Tests\TestCase;

class HelpPostAdminTest extends TestCase
{
    use CreatesActors;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->createActor('an admin'));
    }

    public function test_slug_with_a_slash_is_rejected_because_its_page_cannot_be_opened(): void
    {
        Livewire::test(CreateHelpPost::class)
            ->fillForm(['title' => 'Возврат', 'slug' => 'rules/returns', 'content' => 'Текст'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'В адресе страницы не должно быть знака «/».']);

        $this->assertDatabaseEmpty('help_posts');
    }

    public function test_page_of_an_accepted_slug_opens(): void
    {
        Livewire::test(CreateHelpPost::class)
            ->fillForm(['title' => 'Возврат', 'slug' => 'rules-returns', 'content' => 'Текст'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get(route('help.post', HelpPost::query()->sole()->slug))->assertOk();
    }

    public function test_slug_saved_with_a_slash_earlier_does_not_block_other_changes(): void
    {
        $post = HelpPost::factory()->createOne(['slug' => 'rules/returns']);

        Livewire::test(EditHelpPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['title' => 'Новый заголовок'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['Новый заголовок', 'rules/returns'], [$post->refresh()->title, $post->slug]);

        Livewire::test(EditHelpPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['slug' => 'rules/exchange'])
            ->call('save')
            ->assertHasFormErrors(['slug']);
        $this->assertSame('rules/returns', $post->refresh()->slug);
    }

    public function test_text_of_a_post_keeps_its_formatting_and_nothing_else(): void
    {
        Livewire::test(CreateHelpPost::class)
            ->fillForm(['title' => 'Возврат', 'slug' => 'returns', 'content' => '<h2>Срок</h2><p><strong>14 дней</strong></p><script>alert(1)</script>'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get(route('help.post', 'returns'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('post.content', '<h2>Срок</h2><p><strong>14 дней</strong></p>'));
    }

    /**
     * Posts were plain text with line breaks before the editor appeared.
     */
    public function test_earlier_plain_text_keeps_its_lines(): void
    {
        $post = HelpPost::factory()->createOne(['slug' => 'delivery']);
        DB::table('help_posts')->where('id', $post->id)->update(['content' => "Первый абзац\n\nВторой <абзац>\nс новой строки"]);

        $this->get(route('help.post', 'delivery'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('post.content', '<p>Первый абзац<br /><br />Второй &lt;абзац&gt;<br />с новой строки</p>'));
    }
}
