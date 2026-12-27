<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPlans;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\TariffPlans\Pages\CreateTariffPlan;
use App\Filament\Resources\TariffPlans\Pages\EditTariffPlan;
use App\Filament\Resources\TariffPlans\Pages\ListTariffPlans;
use App\Filament\Resources\TariffPlans\Schemas\TariffPlanForm;
use App\Filament\Resources\TariffPlans\Tables\TariffPlanTable;
use App\Models\TariffPlan;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class TariffPlanResource extends PanelResource
{
    protected static ?string $model = TariffPlan::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'тарифный план';

    protected static ?string $pluralModelLabel = 'Тарифные планы';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::FINANCES;

    protected static ?int $navigationSort = 30;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return TariffPlanForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return TariffPlanTable::configure($table);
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
            'index' => ListTariffPlans::route('/'),
            'create' => CreateTariffPlan::route('/create'),
            'edit' => EditTariffPlan::route('/{record}/edit'),
        ];
    }
}
