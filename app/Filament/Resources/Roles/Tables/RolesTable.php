<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Tables;

use App\Enums\RoleType;
use App\Filament\Components\Actions\RecordDeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

final class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('guard_name')
                    ->label('Область входа')
                    ->badge()
                    ->color('success'),
                TextColumn::make('permissions_count')
                    ->label('Количество прав')
                    ->counts('permissions')
                    ->badge()
                    ->color('info'),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->checkIfRecordIsSelectableUsing(static fn (Role $record): bool => RoleType::tryFrom($record->name) === null)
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
