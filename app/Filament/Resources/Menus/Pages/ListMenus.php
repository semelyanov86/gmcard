<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Pages;

use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Components\Tabs\Tab;
use App\Enums\MenuType;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Components\Actions\LastPlaceCreateAction;
use App\Models\Menu;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    /**
     * Every menu has its own order, so the menus are not mixed in one list.
     *
     * @return array<string, Tab>
     */
    #[Override]
    public function getTabs(): array
    {
        $tabs = [];

        foreach (MenuType::cases() as $type) {
            $tabs[$type->value] = Tab::make($type->getLabel())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('type', $type));
        }

        return $tabs;
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            LastPlaceCreateAction::make(Menu::class, 'order'),
        ];
    }
}
