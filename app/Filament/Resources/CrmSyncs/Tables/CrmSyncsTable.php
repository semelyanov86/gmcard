<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmSyncs\Tables;

use App\Enums\CrmSyncStatus;
use App\Filament\Components\Actions\CrmSyncRepeatAction;
use App\Models\CrmSync;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class CrmSyncsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user'))
            ->columns([
                TextColumn::make('user_id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Пользователь')
                    ->description(static fn (CrmSync $record): ?string => $record->user?->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('status')
                    ->label('Состояние')
                    ->badge()
                    ->formatStateUsing(static fn (CrmSyncStatus $state): string => $state->label())
                    ->color(static fn (CrmSyncStatus $state): string => $state->color()),
                TextColumn::make('last_error')
                    ->label('Причина')
                    ->description(static fn (CrmSync $record): ?string => match (true) {
                        $record->last_error === null => null,
                        $record->contact_id === null => 'на шаге «Контакт»',
                        default => 'на шаге «Сделка»',
                    })
                    ->placeholder('—'),
                TextColumn::make('attempts')
                    ->label('Попыток'),
                TextColumn::make('contact_id')
                    ->label('Контакт в CRM')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deal_id')
                    ->label('Сделка в CRM')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Создана')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Изменена')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Состояние')
                    ->options(CrmSyncStatus::options()),
            ])
            ->recordActions([
                CrmSyncRepeatAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
