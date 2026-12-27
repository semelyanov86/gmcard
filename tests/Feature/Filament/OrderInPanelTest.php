<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Enums\MenuType;
use App\Filament\Resources\DiscountFilterOptions\Pages\ListDiscountFilterOptions;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Models\DiscountFilterOption;
use App\Models\Menu;
use Filament\Actions\CreateAction;
use Livewire\Livewire;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class OrderInPanelTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    /**
     * The places are unique in the database, also in the middle of the change.
     */
    public function test_discount_thresholds_are_dragged_into_another_order(): void
    {
        $this->actingAs($this->createActor('an admin'));
        DiscountFilterOption::query()->delete();
        [$five, $ten, $fifty] = array_map(
            static fn (int $percent, int $place): DiscountFilterOption => DiscountFilterOption::factory()->createOne(['min_percent' => $percent, 'sort_order' => $place]),
            [5, 10, 50],
            [1, 2, 7],
        );

        $list = Livewire::test(ListDiscountFilterOptions::class)
            ->loadTable()
            ->call('reorderTable', [(string) $fifty->id, (string) $five->id, (string) $ten->id], (string) $fifty->id);
        $this->assertSame([50 => 1, 5 => 2, 10 => 3], $this->places());

        // A part of the list, as it is on one page of it.
        $list->call('reorderTable', [(string) $ten->id, (string) $five->id], (string) $ten->id);
        $this->assertSame([50 => 1, 10 => 2, 5 => 3], $this->places());

        $list->callAction(CreateAction::class, ['min_percent' => 70])->assertHasNoFormErrors();
        $this->assertSame([50 => 1, 10 => 2, 5 => 3, 70 => 4], $this->places());
    }

    public function test_moderator_does_not_change_the_order(): void
    {
        $this->actingAs($this->createActor('a moderator'));

        Livewire::test(ListDiscountFilterOptions::class)->assertForbidden();
    }

    public function test_items_are_dragged_within_their_menu(): void
    {
        $this->actingAs($this->createActor('an admin'));
        Menu::query()->delete();
        $navbar = Menu::factory()->createOne(['type' => MenuType::NAVBAR, 'order' => 1]);
        [$first, $second] = array_map(
            static fn (int $order): Menu => Menu::factory()->createOne(['type' => MenuType::SIDEBAR, 'order' => $order]),
            [1, 2],
        );

        $list = Livewire::test(ListMenus::class)
            ->set('activeTab', MenuType::SIDEBAR->value)
            ->loadTable()
            ->assertCanSeeTableRecords([$first, $second], inOrder: true)
            ->assertCanNotSeeTableRecords([$navbar])
            ->call('reorderTable', [(string) $second->id, (string) $first->id], (string) $second->id);
        $this->assertSame([1, 2, 1], [$second->refresh()->order, $first->refresh()->order, $navbar->refresh()->order]);

        $list->mountAction(CreateAction::class)
            ->assertSchemaStateSet(['type' => MenuType::SIDEBAR->value])
            ->setActionData(['label' => 'Новый пункт', 'url' => '/new'])
            ->callMountedAction()
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('menus', ['label' => 'Новый пункт', 'type' => MenuType::SIDEBAR->value, 'order' => 3]);
    }

    public function test_item_is_switched_off_from_the_list(): void
    {
        $this->actingAs($this->createActor('an admin'));
        $item = Menu::factory()->createOne(['type' => MenuType::NAVBAR]);

        Livewire::test(ListMenus::class)->loadTable()->call('updateTableColumnState', 'is_active', (string) $item->id, false);

        $this->assertFalse($item->refresh()->is_active);
    }

    /**
     * @return array<int, int>
     */
    private function places(): array
    {
        return DiscountFilterOption::query()->orderBy('sort_order')->get()
            ->mapWithKeys(static fn (DiscountFilterOption $option): array => [$option->min_percent => $option->sort_order])
            ->all();
    }
}
