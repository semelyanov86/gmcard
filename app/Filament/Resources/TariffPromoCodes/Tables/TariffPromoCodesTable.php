<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPromoCodes\Tables;

use App\Enums\TariffPeriod;
use App\Models\TariffPromoCode;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class TariffPromoCodesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('plans')->withCount('uses'))
            ->columns([
                TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('discount_percent')
                    ->label('Скидка')
                    ->suffix('%')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Включён')
                    ->boolean(),
                TextColumn::make('uses_count')
                    ->label('Применений')
                    ->formatStateUsing(static fn (int $state, TariffPromoCode $record): string => $record->max_uses === null ? (string) $state : "{$state} из {$record->max_uses}"),
                TextColumn::make('plans.name')
                    ->label('Тарифы')
                    ->badge()
                    ->placeholder('ни одного'),
                TextColumn::make('period')
                    ->label('Срок тарифа')
                    ->formatStateUsing(static fn (TariffPeriod $state): string => $state->label())
                    ->placeholder('любой'),
                TextColumn::make('starts_at')
                    ->label('Начало')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—'),
                TextColumn::make('ends_at')
                    ->label('Окончание')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—'),
                IconColumn::make('once_per_user')
                    ->label('Один раз на пользователя')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
