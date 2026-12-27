<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentType;
use App\Filament\Components\Actions\PaymentCompensateAction;
use App\Filament\Components\Columns\UserColumn;
use App\Filament\Components\Filters\PeriodFilter;
use App\Filament\Components\UserSelect;
use App\Models\Payment;
use App\ValueObjects\MoneyValueObject;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;

final class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['compensation', 'author', 'user.roles']))
            ->defaultSort(static fn (Builder $query): Builder => $query->latest('payment_date')->orderByDesc('id'))
            ->columns([
                TextColumn::make('id')
                    ->label('№')
                    ->sortable(),
                TextColumn::make('payment_date')
                    ->label('Дата платежа')
                    ->dateTime()
                    ->sortable(),
                UserColumn::make(),
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->color(static fn (PaymentType $state): string => $state->color()),
                TextColumn::make('amount')
                    ->label('Сумма')
                    ->formatStateUsing(static fn (Payment $record): string => $record->type->sign() . $record->amount->toDisplayValue())
                    ->alignment(Alignment::End)
                    ->sortable()
                    ->summarize(Summarizer::make('total')
                        ->label('Поступления минус списания')
                        ->using(self::sumWithSigns(...))
                        ->formatStateUsing(static fn (int $state): string => MoneyValueObject::fromCents($state)->toDisplayValue())),
                TextColumn::make('description')
                    ->label('Описание')
                    ->description(static fn (Payment $record): ?string => match (true) {
                        $record->compensates_payment_id !== null => "отменяет платёж №{$record->compensates_payment_id}",
                        $record->compensation !== null => "отменён платежом №{$record->compensation->id}",
                        default => null,
                    })
                    ->wrap()
                    ->searchable(),
                TextColumn::make('transaction_id')
                    ->label('ID транзакции')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('author.name')
                    ->label('Провёл')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(PaymentType::options()),
                UserSelect::filter(),
                PeriodFilter::make('payment_date', 'Дата платежа'),
            ])
            ->recordActions([
                PaymentCompensateAction::make()
                    ->iconButton()
                    ->tooltip('Компенсировать'),
            ]);
    }

    /**
     * A cancelled payment and its compensation give zero together, so they do not change the total.
     */
    private static function sumWithSigns(QueryBuilder $query): int
    {
        $sum = static fn (PaymentType $type): int => (int) $query->clone()->where('type', $type->value)->sum('amount');

        return $sum(PaymentType::INCOMING) - $sum(PaymentType::OUTGOING);
    }
}
