<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffRequests\Tables;

use App\Enums\TariffPeriod;
use App\Enums\TariffRequestStatus;
use App\Filament\Components\Actions\TariffRequestConnectAction;
use App\Filament\Components\Actions\TariffRequestRejectAction;
use App\Models\TariffRequest;
use App\ValueObjects\MoneyValueObject;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class TariffRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['user.tariffPlan', 'processor']))
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Отправлена')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Пользователь')
                    ->description(static fn (TariffRequest $record): ?string => $record->user?->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('user.tariffPlan.name')
                    ->label('Тариф сейчас')
                    ->placeholder('не назначен'),
                TextColumn::make('plan_name')
                    ->label('Нужен тариф')
                    ->searchable(),
                TextColumn::make('period')
                    ->label('Срок')
                    ->formatStateUsing(static fn (TariffPeriod $state): string => $state->label())
                    ->placeholder('—'),
                TextColumn::make('total')
                    ->label('К оплате')
                    ->formatStateUsing(static fn (int $state): string => MoneyValueObject::fromCents($state)->toDisplayValue())
                    ->placeholder('цена не указана')
                    ->sortable(),
                TextColumn::make('promo_code')
                    ->label('Промокод')
                    ->description(static fn (TariffRequest $record): ?string => $record->discount_percent === null ? null : "скидка {$record->discount_percent}%")
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Состояние')
                    ->badge()
                    ->formatStateUsing(static fn (TariffRequestStatus $state): string => $state->label())
                    ->color(static fn (TariffRequestStatus $state): string => $state->color())
                    ->tooltip(static fn (TariffRequest $record): ?string => $record->rejection_reason),
                TextColumn::make('processor.name')
                    ->label('Решение принял')
                    ->placeholder('—'),
                TextColumn::make('processed_at')
                    ->label('Обработана')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Состояние')
                    ->options(TariffRequestStatus::options()),
            ])
            ->recordActions([
                TariffRequestConnectAction::make(),
                TariffRequestRejectAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
