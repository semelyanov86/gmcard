<?php

declare(strict_types=1);

namespace App\Filament\Resources\DiscountFilterOptions;

use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\DiscountFilterOptions\Pages\CreateDiscountFilterOption;
use App\Filament\Resources\DiscountFilterOptions\Pages\EditDiscountFilterOption;
use App\Filament\Resources\DiscountFilterOptions\Pages\ListDiscountFilterOptions;
use App\Filament\Resources\DiscountFilterOptions\Schemas\DiscountFilterOptionForm;
use App\Filament\Resources\DiscountFilterOptions\Tables\DiscountFilterOptionsTable;
use App\Models\DiscountFilterOption;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class DiscountFilterOptionResource extends PanelResource
{
    protected static ?string $model = DiscountFilterOption::class;

    protected static ?string $recordTitleAttribute = 'min_percent';

    protected static ?string $modelLabel = 'порог скидки';

    protected static ?string $pluralModelLabel = 'Порог скидки';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::DICTIONARIES;

    protected static ?int $navigationSort = 50;

    #[Override]
    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof DiscountFilterOption ? "порог {$record->min_percent}%" : self::getModelLabel();
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return DiscountFilterOptionForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return DiscountFilterOptionsTable::configure($table);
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
            'index' => ListDiscountFilterOptions::route('/'),
            'create' => CreateDiscountFilterOption::route('/create'),
            'edit' => EditDiscountFilterOption::route('/{record}/edit'),
        ];
    }
}
