<?php

declare(strict_types=1);

namespace App\Filament\Resources\Cities;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Cities\Pages\CreateCity;
use App\Filament\Resources\Cities\Pages\EditCity;
use App\Filament\Resources\Cities\Pages\ListCities;
use App\Filament\Resources\Cities\Schemas\CityForm;
use App\Filament\Resources\Cities\Tables\CitiesTable;
use App\Models\City;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class CityResource extends PanelResource
{
    protected static ?string $model = City::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'город';

    protected static ?string $pluralModelLabel = 'Города';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::DICTIONARIES;

    protected static ?int $navigationSort = 20;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return CityForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return CitiesTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListCities::route('/'),
            'create' => CreateCity::route('/create'),
            'edit' => EditCity::route('/{record}/edit'),
        ];
    }
}
