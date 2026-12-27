<?php

declare(strict_types=1);

namespace App\Filament\Resources\PlanFeatures\Tables;

use Filament\Tables\Filters\SelectFilter;
use App\Models\PlanFeature;
use App\Enums\PlanFeatureCategory;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class PlanFeaturesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')
                    ->label('Название')
                    ->description(static fn (PlanFeature $record): string => $record->system_name)
                    ->wrap()
                    ->searchable(['display_name', 'system_name'])
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Где показывать')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(static fn (string $state): string => PlanFeatureCategory::tryFrom($state)?->label() ?? $state)
                    ->sortable(),
                TextColumn::make('tariffPlans.name')
                    ->label('Тарифы')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('description')
                    ->label('Описание')
                    ->limit(80)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('category')
                    ->label('Где показывать')
                    ->options(PlanFeatureCategory::options()),
                SelectFilter::make('tariffPlans')
                    ->label('Тариф')
                    ->relationship('tariffPlans', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'asc');
    }
}
