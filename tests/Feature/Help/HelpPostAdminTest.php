<?php

declare(strict_types=1);

namespace Tests\Feature\Help;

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
            ->assertHasFormErrors(['slug' => 'Слаг не может содержать знак «/».']);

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
}
