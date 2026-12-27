<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPlans\Tables;

use App\Models\TariffPlan;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Components\Money;
use Filament\Tables\Table;

final class TariffPlanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->description(static fn (TariffPlan $record): string => $record->slug)
                    ->searchable(['name', 'slug'])
                    ->sortable(),
                Money::column('price')
                    ->label('Цена за месяц'),
                Money::column('yearly_monthly_price')
                    ->label('За месяц при оплате за год')
                    ->placeholder('—'),
                Money::column('extra_ad_price')
                    ->label('Акция сверх лимита, день'),
                Money::column('banner_price')
                    ->label('Баннер, день')
                    ->placeholder('не указана'),
                TextColumn::make('ads_count')
                    ->label('Акций бесплатно')
                    ->numeric()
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
                EditAction::make(),
            ])
            ->defaultSort('price');
    }
}
