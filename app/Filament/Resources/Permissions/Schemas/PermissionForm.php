<?php

declare(strict_types=1);

namespace App\Filament\Resources\Permissions\Schemas;

use App\Enums\PermissionType;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Permission;

class PermissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название права')
                    ->disabled(self::isSystem(...))
                    ->helperText(static fn (?Permission $record): ?string => self::isSystem($record)
                        ? 'Это системное право: код сайта находит его по названию. Изменить можно только список ролей.'
                        : null)
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('guard_name')
                    ->label('Область входа (guard)')
                    ->default('web')
                    ->disabled(self::isSystem(...))
                    ->required(),
                CheckboxList::make('roles')
                    ->label('Назначить ролям')
                    ->relationship('roles', 'name')
                    ->columns(2),
            ]);
    }

    private static function isSystem(?Permission $record): bool
    {
        return $record !== null && PermissionType::tryFrom($record->name) !== null;
    }
}
