<?php

declare(strict_types=1);

namespace App\Filament\Resources\Permissions\Tables;

use App\Enums\PermissionType;
use App\Filament\Components\Actions\RecordDeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Permission;

final class PermissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Название права')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('guard_name')
                    ->label('Область входа')
                    ->badge()
                    ->color('success'),
                TextColumn::make('roles.name')
                    ->label('Назначенные роли')
                    ->badge()
                    ->color('info'),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->checkIfRecordIsSelectableUsing(static fn (Permission $record): bool => PermissionType::tryFrom($record->name) === null)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RecordDeleteBulkAction::make(),
                ]),
            ]);
    }
}
