<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPromoCodes;

use App\Filament\Resources\TariffPromoCodes\Pages\CreateTariffPromoCode;
use App\Filament\Resources\TariffPromoCodes\Pages\EditTariffPromoCode;
use App\Filament\Resources\TariffPromoCodes\Pages\ListTariffPromoCodes;
use App\Filament\Resources\TariffPromoCodes\Schemas\TariffPromoCodeForm;
use App\Filament\Resources\TariffPromoCodes\Tables\TariffPromoCodesTable;
use App\Models\TariffPromoCode;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class TariffPromoCodeResource extends Resource
{
    protected static ?string $model = TariffPromoCode::class;

    protected static ?string $navigationLabel = 'Промокоды на тарифы';

    protected static ?string $modelLabel = 'промокод на тариф';

    protected static ?string $pluralModelLabel = 'промокоды на тарифы';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return TariffPromoCodeForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return TariffPromoCodesTable::configure($table);
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListTariffPromoCodes::route('/'),
            'create' => CreateTariffPromoCode::route('/create'),
            'edit' => EditTariffPromoCode::route('/{record}/edit'),
        ];
    }
}
