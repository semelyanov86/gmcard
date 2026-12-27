<?php

declare(strict_types=1);

namespace App\Filament\Resources\Permissions;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Permissions\Pages\CreatePermission;
use App\Filament\Resources\Permissions\Pages\EditPermission;
use App\Filament\Resources\Permissions\Pages\ListPermissions;
use App\Filament\Resources\Permissions\Schemas\PermissionForm;
use App\Filament\Resources\Permissions\Tables\PermissionsTable;
use Spatie\Permission\Models\Permission;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class PermissionResource extends PanelResource
{
    protected static ?string $model = Permission::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'право доступа';

    protected static ?string $pluralModelLabel = 'Права доступа';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::SYSTEM;

    protected static ?int $navigationSort = 30;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return PermissionForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return PermissionsTable::configure($table);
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
            'index' => ListPermissions::route('/'),
            'create' => CreatePermission::route('/create'),
            'edit' => EditPermission::route('/{record}/edit'),
        ];
    }
}
