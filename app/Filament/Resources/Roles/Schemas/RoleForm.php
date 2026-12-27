<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\RoleType;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название роли')
                    ->disabled(self::isSystem(...))
                    ->helperText(static fn (?Role $record): ?string => self::isSystem($record)
                        ? 'Это системная роль: код сайта находит её по названию. Изменить можно только список прав.'
                        : null)
                    ->unique(ignoreRecord: true)
                    ->required(),
                TextInput::make('guard_name')
                    ->label('Область входа (guard)')
                    ->default('web')
                    ->disabled(self::isSystem(...))
                    ->placeholder('web')
                    ->required(),
                Select::make('permissions')
                    ->label('Права доступа')
                    ->multiple()
                    ->relationship('permissions', 'name')
                    ->preload(),
            ]);
    }

    private static function isSystem(?Role $record): bool
    {
        return $record !== null && RoleType::tryFrom($record->name) !== null;
    }
}
