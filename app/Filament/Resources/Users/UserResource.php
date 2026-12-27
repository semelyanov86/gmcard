<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Filament\Components\UserSelect;
use App\Filament\Resources\Users\RelationManagers\OrganisationsRelationManager;
use App\Filament\Resources\Users\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Users\RelationManagers\PromosRelationManager;
use App\Filament\Resources\Users\RelationManagers\TariffRequestsRelationManager;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class UserResource extends PanelResource
{
    protected static ?string $model = User::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'пользователя';

    protected static ?string $pluralModelLabel = 'Пользователи';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::CLIENTS;

    protected static ?int $navigationSort = 10;

    protected static bool $isGloballySearchable = true;

    #[Override]
    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof User ? mb_trim("{$record->name} {$record->last_name}") : self::getModelLabel();
    }

    /**
     * @return list<string>
     */
    #[Override]
    public static function getGloballySearchableAttributes(): array
    {
        return UserSelect::SEARCH_COLUMNS;
    }

    /**
     * @param  User  $record
     * @return array<string, string>
     */
    #[Override]
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Email' => $record->email];
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            PromosRelationManager::class,
            PaymentsRelationManager::class,
            OrganisationsRelationManager::class,
            TariffRequestsRelationManager::class,
        ];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
