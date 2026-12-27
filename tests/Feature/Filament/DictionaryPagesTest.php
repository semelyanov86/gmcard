<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\PlanFeatures\Pages\ListPlanFeatures;
use App\Models\Category;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Override;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class DictionaryPagesTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->createActor('an admin'));
    }

    public function test_new_subcategory_gets_its_parent_from_the_list(): void
    {
        $parent = Category::query()->create(['name' => 'Еда']);

        Livewire::test(ListCategories::class)
            ->assertActionHasUrl(TestAction::make('createChild')->table($parent), CategoryResource::getUrl('create', ['parent' => $parent->id]));
        Livewire::withQueryParams(['parent' => $parent->id])->test(CreateCategory::class)
            ->assertFormSet(['parent_id' => $parent->id])
            ->fillForm(['name' => 'Пицца'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($parent->id, Category::query()->where('name', 'Пицца')->sole()->parent_id);
    }

    public function test_features_of_tariffs_can_be_added_from_the_list(): void
    {
        Livewire::test(ListPlanFeatures::class)->assertActionVisible(CreateAction::class);
    }
}
