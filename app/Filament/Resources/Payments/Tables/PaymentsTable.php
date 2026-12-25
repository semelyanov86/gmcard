<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments\Tables;

use App\Filament\Components\Actions\PaymentCompensateAction;
use App\Models\Payment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Filament\Components\Money;
use Illuminate\Database\Eloquent\Builder;

final class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['compensation', 'author']))
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('payment_date')
                    ->label('Дата платежа')
                    ->dateTime()
                    ->sortable(),
                Money::column('amount')
                    ->label('Сумма'),
                TextColumn::make('type')
                    ->label('Тип'),
                TextColumn::make('description')
                    ->label('Описание')
                    ->searchable(),
                TextColumn::make('transaction_id')
                    ->label('ID транзакции')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Пользователь')
                    ->searchable(),
                TextColumn::make('compensation_state')
                    ->label('Компенсация')
                    ->state(static fn (Payment $record): ?string => match (true) {
                        $record->compensates_payment_id !== null => "отменяет №{$record->compensates_payment_id}",
                        $record->compensation !== null => "отменён платежом №{$record->compensation->id}",
                        default => null,
                    })
                    ->placeholder('—'),
                TextColumn::make('author.name')
                    ->label('Провёл')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                PaymentCompensateAction::make(),
            ]);
    }
}
