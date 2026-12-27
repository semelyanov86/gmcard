<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Services\Category\CategoryPictures;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class CategoriesInPanelTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    private const string COMMON_PICTURE = '/images/svg/12icons/zoo.svg';

    private const int COMMON_NUMBER = 11;

    private const string SECTION_PICTURE = '/images/auto/2.png';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->createActor('an admin'));
    }

    public function test_list_goes_through_the_tree_and_opens_one_branch(): void
    {
        $auto = $this->createCategory('Авто');
        $food = $this->createCategory('Еда');
        $wheels = $this->createCategory('Шины', $auto);
        $winter = $this->createCategory('Зимние', $wheels);

        Livewire::test(ListCategories::class)
            ->loadTable()
            ->assertCanSeeTableRecords([$auto, $wheels, $winter, $food], inOrder: true)
            ->assertTableColumnStateSet('path', 'Авто / Шины', $winter)
            ->filterTable('branch', $wheels->id)
            ->assertCanSeeTableRecords([$wheels, $winter], inOrder: true)
            ->assertCanNotSeeTableRecords([$auto, $food]);
    }

    public function test_number_of_queries_does_not_depend_on_the_number_of_categories(): void
    {
        $section = $this->createCategory('Авто');
        $this->createCategory('Шины', $section);
        // The first page of the test also reads the roles, which are kept in memory after that.
        $this->countListQueries();
        $few = $this->countListQueries();

        foreach (range(1, 6) as $number) {
            $this->createCategory("Вложенная {$number}", $this->createCategory("Подкатегория {$number}", $section));
        }

        $this->assertSame($few, $this->countListQueries());
    }

    /**
     * The menu refers to the common set by a number and to the pictures of a section by a path.
     */
    #[TestWith([self::COMMON_PICTURE, null, self::COMMON_NUMBER])]
    #[TestWith([self::SECTION_PICTURE, self::SECTION_PICTURE, null])]
    #[TestWith([CategoryPictures::NONE, null, null])]
    public function test_chosen_picture_is_stored_as_the_menu_reads_it(string $choice, ?string $icon, ?int $number): void
    {
        $section = $this->createCategory('Авто');
        $category = $this->createCategory('Шины', $section, '/images/auto/1.png');

        Livewire::test(EditCategory::class, ['record' => $category->id])
            ->assertFormSet(['picture' => '/images/auto/1.png'])
            ->fillForm(['picture' => $choice])
            ->call('save')
            ->assertHasNoFormErrors();
        Livewire::withQueryParams(['parent' => $section->id])->test(CreateCategory::class)
            ->fillForm(['name' => 'Масла', 'picture' => $choice])
            ->call('create')
            ->assertHasNoFormErrors();

        foreach (['Шины', 'Масла'] as $name) {
            $this->assertDatabaseHas('categories', ['name' => $name, 'icon' => $icon, 'icon_index' => $number]);
        }
    }

    public function test_picture_without_a_file_stays_until_another_one_is_chosen(): void
    {
        $missing = '/images/auto/no-such-file.png';
        $category = $this->createCategory('Шины', $this->createCategory('Авто'), $missing);

        Livewire::test(EditCategory::class, ['record' => $category->id])
            ->assertFormSet(['picture' => null])
            ->assertSee('Файла нынешней картинки нет')
            ->fillForm(['name' => 'Шины и диски'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Шины и диски', 'icon' => $missing]);
    }

    public function test_picture_from_outside_the_offered_sets_does_not_block_other_changes(): void
    {
        $picture = '/images/svg/12icons/man.svg';
        $category = $this->createCategory('Шины', $this->createCategory('Авто'), $picture);

        Livewire::test(EditCategory::class, ['record' => $category->id])
            ->assertFormSet(['picture' => $picture])
            ->fillForm(['name' => 'Шины и диски'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Шины и диски', 'icon' => $picture]);
    }

    public function test_deeper_categories_have_no_picture(): void
    {
        $subcategory = $this->createCategory('Шины', $this->createCategory('Авто'));

        Livewire::test(EditCategory::class, ['record' => $subcategory->id])->assertFormFieldVisible('picture');
        Livewire::test(EditCategory::class, ['record' => $this->createCategory('Зимние', $subcategory)->id])->assertFormFieldHidden('picture');
    }

    private function createCategory(string $name, ?Category $parent = null, ?string $icon = null): Category
    {
        return Category::query()->create(['name' => $name, 'parent_id' => $parent?->id, 'icon' => $icon]);
    }

    private function countListQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(ListCategories::class)->loadTable();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
