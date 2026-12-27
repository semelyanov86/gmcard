<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffRequests\Tables;

use App\Enums\TariffRequestStatus;
use App\Filament\Components\Actions\TariffRequestConnectAction;
use App\Filament\Components\Actions\TariffRequestRejectAction;
use App\Filament\Components\Columns\UserColumn;
use App\Filament\Resources\TariffRequests\Pages\ListTariffRequests;
use App\Models\TariffRequest;
use App\ValueObjects\MoneyValueObject;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class TariffRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['user.tariffPlan', 'user.roles', 'processor']))
            ->columns([
                TextColumn::make('id')
                    ->label('№')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Отправлена')
                    ->dateTime()
                    ->sortable(),
                UserColumn::make(),
                TextColumn::make('plan_name')
                    ->label('Тариф')
                    ->formatStateUsing(static fn (TariffRequest $record): string => $record->isPending()
                        ? ($record->user->tariffPlan->name ?? 'не назначен') . " → {$record->plan_name}"
                        : $record->plan_name)
                    ->description(static fn (TariffRequest $record): ?string => match (true) {
                        $record->promo_code === null => null,
                        $record->discount_percent === null => "промокод {$record->promo_code}",
                        default => "промокод {$record->promo_code}, скидка {$record->discount_percent}%",
                    })
                    ->wrap()
                    ->searchable(['plan_name', 'promo_code']),
                TextColumn::make('total')
                    ->label('К оплате')
                    ->formatStateUsing(static fn (int $state): string => MoneyValueObject::fromCents($state)->toDisplayValue())
                    ->description(static fn (TariffRequest $record): ?string => $record->period?->label())
                    ->placeholder('цена не указана')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Состояние')
                    ->badge()
                    ->formatStateUsing(static fn (TariffRequestStatus $state): string => $state->label())
                    ->color(static fn (TariffRequestStatus $state): string => $state->color())
                    ->tooltip(static fn (TariffRequest $record): ?string => $record->rejection_reason)
                    // Every other tab holds the requests of one state.
                    ->visible(static fn (mixed $livewire): bool => ! $livewire instanceof ListTariffRequests || $livewire->activeTab === 'all'),
                TextColumn::make('processor.name')
                    ->label('Решение принял')
                    ->description(static fn (TariffRequest $record): ?string => $record->processed_at?->timezone(FilamentTimezone::get())->format('d.m.Y H:i'))
                    ->placeholder('—')
                    ->visible(static fn (mixed $livewire): bool => ! $livewire instanceof ListTariffRequests || $livewire->activeTab !== TariffRequestStatus::PENDING->value),
                TextColumn::make('rejection_reason')
                    ->label('Причина отказа')
                    ->wrap()
                    ->visible(static fn (mixed $livewire): bool => $livewire instanceof ListTariffRequests && $livewire->activeTab === TariffRequestStatus::REJECTED->value),
            ])
            ->recordActions([
                TariffRequestConnectAction::make(),
                TariffRequestRejectAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
