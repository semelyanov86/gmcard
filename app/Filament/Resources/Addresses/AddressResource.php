<?php

declare(strict_types=1);

namespace App\Filament\Resources\Addresses;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Addresses\Pages\CreateAddress;
use App\Filament\Resources\Addresses\Pages\EditAddress;
use App\Filament\Resources\Addresses\Pages\ListAddresses;
use App\Filament\Resources\Addresses\Schemas\AddressForm;
use App\Filament\Resources\Addresses\Tables\AddressesTable;
use App\Models\Address;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class AddressResource extends PanelResource
{
    protected static ?string $model = Address::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'адрес';

    protected static ?string $pluralModelLabel = 'Адреса';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::CLIENTS;

    protected static ?int $navigationSort = 30;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return AddressForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return AddressesTable::configure($table);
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
            'index' => ListAddresses::route('/'),
            'create' => CreateAddress::route('/create'),
            'edit' => EditAddress::route('/{record}/edit'),
        ];
    }
}
