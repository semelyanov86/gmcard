<?php

declare(strict_types=1);

namespace App\Filament\Resources\PlanFeatures;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\PlanFeatures\Pages\CreatePlanFeature;
use App\Filament\Resources\PlanFeatures\Pages\EditPlanFeature;
use App\Filament\Resources\PlanFeatures\Pages\ListPlanFeatures;
use App\Filament\Resources\PlanFeatures\Schemas\PlanFeatureForm;
use App\Filament\Resources\PlanFeatures\Tables\PlanFeaturesTable;
use App\Models\PlanFeature;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class PlanFeatureResource extends PanelResource
{
    protected static ?string $model = PlanFeature::class;

    protected static ?string $recordTitleAttribute = 'display_name';

    protected static ?string $modelLabel = 'возможность тарифа';

    protected static ?string $pluralModelLabel = 'Возможности тарифов';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::FINANCES;

    protected static ?int $navigationSort = 40;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return PlanFeatureForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return PlanFeaturesTable::configure($table);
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
            'index' => ListPlanFeatures::route('/'),
            'create' => CreatePlanFeature::route('/create'),
            'edit' => EditPlanFeature::route('/{record}/edit'),
        ];
    }
}
