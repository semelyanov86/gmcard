<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Tables;

use App\Filament\Components\Actions\RecordDeleteAction;
use Filament\Tables\Columns\ToggleColumn;
use App\Filament\Resources\Menus\MenuResource;
use App\Models\Menu;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('url')
                    ->label('URL')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('URL скопирован'),
                ToggleColumn::make('is_active')
                    ->label('Активен')
                    ->disabled(static fn (Menu $record): bool => ! MenuResource::canEdit($record)),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Обновлено')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Статус')
                    ->options([
                        '1' => 'Активные',
                        '0' => 'Неактивные',
                    ]),
            ])
            ->defaultSort('order')
            ->reorderable('order')
            ->paginatedWhileReordering(false)
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Изменить'),
                RecordDeleteAction::make()
                    ->iconButton()
                    ->tooltip('Удалить'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
