<?php

declare(strict_types=1);

namespace App\Filament\Resources\Organisations;

use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Organisations\Pages\CreateOrganisation;
use App\Filament\Resources\Organisations\Pages\EditOrganisation;
use App\Filament\Resources\Organisations\Pages\ListOrganisations;
use App\Filament\Resources\Organisations\Schemas\OrganisationForm;
use App\Filament\Resources\Organisations\Tables\OrganisationsTable;
use App\Models\Organisation;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class OrganisationResource extends PanelResource
{
    protected static ?string $model = Organisation::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'организацию';

    protected static ?string $pluralModelLabel = 'Организации';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::CLIENTS;

    protected static ?int $navigationSort = 20;

    protected static bool $isGloballySearchable = true;

    /**
     * @return list<string>
     */
    #[Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'inn'];
    }

    /**
     * @param  Organisation  $record
     * @return array<string, string>
     */
    #[Override]
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return $record->inn === null ? [] : ['ИНН' => $record->inn];
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return OrganisationForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return OrganisationsTable::configure($table);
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
            'index' => ListOrganisations::route('/'),
            'create' => CreateOrganisation::route('/create'),
            'edit' => EditOrganisation::route('/{record}/edit'),
        ];
    }
}
