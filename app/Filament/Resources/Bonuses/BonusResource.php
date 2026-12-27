<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bonuses;

use App\Filament\Resources\Bonuses\Pages\CreateBonus;
use App\Filament\Resources\Bonuses\Pages\EditBonus;
use App\Filament\Resources\Bonuses\Pages\ListBonuses;
use App\Filament\Resources\Bonuses\Schemas\BonusForm;
use App\Filament\Resources\Bonuses\Tables\BonusesTable;
use App\Models\Bonus;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Override;

class BonusResource extends PanelResource
{
    protected static ?string $model = Bonus::class;

    protected static ?string $modelLabel = 'бонус';

    protected static ?string $pluralModelLabel = 'Бонусы';

    /** Nothing in the application fills this table, so the section opens only by its address. */
    protected static bool $shouldRegisterNavigation = false;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return BonusForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return BonusesTable::configure($table);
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
            'index' => ListBonuses::route('/'),
            'create' => CreateBonus::route('/create'),
            'edit' => EditBonus::route('/{record}/edit'),
        ];
    }
}
