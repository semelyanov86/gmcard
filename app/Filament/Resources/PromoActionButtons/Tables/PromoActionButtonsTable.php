<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoActionButtons\Tables;

use App\Filament\Components\Actions\RecordDeleteAction;
use Filament\Tables\Columns\ToggleColumn;
use App\Filament\Resources\PromoActionButtons\PromoActionButtonResource;
use App\Models\PromoActionButton;
use App\Filament\Components\Actions\RecordDeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class PromoActionButtonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginatedWhileReordering(false)
            ->columns([
                TextColumn::make('title')
                    ->label('Текст кнопки')
                    ->searchable()
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Активен')
                    ->disabled(static fn (PromoActionButton $record): bool => ! PromoActionButtonResource::canEdit($record)),
                TextColumn::make('promos_count')
                    ->label('Акций')
                    ->counts('promos')
                    ->sortable(),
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
                    RecordDeleteBulkAction::make(),
                ]),
            ]);
    }
}
