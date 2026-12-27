<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoUsages;

use App\Filament\Resources\PromoUsages\Pages\CreatePromoUsage;
use App\Filament\Resources\PromoUsages\Pages\EditPromoUsage;
use App\Filament\Resources\PromoUsages\Pages\ListPromoUsages;
use App\Filament\Resources\PromoUsages\Schemas\PromoUsageForm;
use App\Filament\Resources\PromoUsages\Tables\PromoUsagesTable;
use App\Models\PromoUsage;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Override;

class PromoUsageResource extends PanelResource
{
    protected static ?string $model = PromoUsage::class;

    protected static ?string $modelLabel = 'использование акции';

    protected static ?string $pluralModelLabel = 'Использование акций';

    /** Nothing in the application fills this table, so the section opens only by its address. */
    protected static bool $shouldRegisterNavigation = false;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return PromoUsageForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return PromoUsagesTable::configure($table);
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
            'index' => ListPromoUsages::route('/'),
            'create' => CreatePromoUsage::route('/create'),
            'edit' => EditPromoUsage::route('/{record}/edit'),
        ];
    }
}
