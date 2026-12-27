<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoTypes\Tables;

use App\Filament\Components\Actions\RecordDeleteAction;
use Filament\Tables\Columns\ToggleColumn;
use App\Filament\Resources\PromoTypes\PromoTypeResource;
use App\Models\PromoType;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class PromoTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Описание')
                    ->limit(50)
                    ->wrap()
                    ->visibleFrom('md'),
                ToggleColumn::make('is_active')
                    ->label('Активен')
                    ->disabled(static fn (PromoType $record): bool => ! PromoTypeResource::canEdit($record)),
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
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginatedWhileReordering(false)
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Изменить'),
                RecordDeleteAction::make()
                    ->hidden(static fn (PromoType $record): bool => $record->isSystem())
                    ->iconButton()
                    ->tooltip('Удалить'),
            ]);
    }
}
