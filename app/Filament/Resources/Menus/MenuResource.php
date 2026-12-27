<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Resources\Menus\Schemas\MenuForm;
use App\Filament\Resources\Menus\Tables\MenusTable;
use App\Models\Menu;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class MenuResource extends PanelResource
{
    protected static ?string $model = Menu::class;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?string $modelLabel = 'пункт меню';

    protected static ?string $pluralModelLabel = 'Меню сайта';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::SITE;

    protected static ?int $navigationSort = 10;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return MenuForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return MenusTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'create' => CreateMenu::route('/create'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
