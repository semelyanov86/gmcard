<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPromoCodes;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\TariffPromoCodes\Pages\CreateTariffPromoCode;
use App\Filament\Resources\TariffPromoCodes\Pages\EditTariffPromoCode;
use App\Filament\Resources\TariffPromoCodes\Pages\ListTariffPromoCodes;
use App\Filament\Resources\TariffPromoCodes\Schemas\TariffPromoCodeForm;
use App\Filament\Resources\TariffPromoCodes\Tables\TariffPromoCodesTable;
use App\Models\TariffPromoCode;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class TariffPromoCodeResource extends PanelResource
{
    protected static ?string $model = TariffPromoCode::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'промокод на тариф';

    protected static ?string $pluralModelLabel = 'Промокоды на тарифы';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::FINANCES;

    protected static ?int $navigationSort = 50;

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
