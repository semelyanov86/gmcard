<?php

declare(strict_types=1);

namespace App\Filament\Resources\Organisations\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Filament\Components\Columns\UserColumn;
use App\Filament\Components\UserSelect;
use App\Models\Organisation;
use App\Filament\Components\Actions\RecordDeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class OrganisationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['address', 'user']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->description(static fn (Organisation $record): ?string => $record->address?->name)
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('inn')
                    ->label('ИНН и ОГРН')
                    ->description(static fn (Organisation $record): ?string => blank($record->ogrn) ? null : "ОГРН {$record->ogrn}")
                    ->placeholder('—')
                    ->searchable(['inn', 'ogrn']),
                TextColumn::make('contact_fio')
                    ->label('Контакт')
                    ->description(static fn (Organisation $record): ?string => $record->contact)
                    ->placeholder('—')
                    ->wrap()
                    ->searchable(['contact_fio', 'contact']),
                UserColumn::make(),
                TextColumn::make('owner_role')
                    ->label('Роль владельца')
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
                UserSelect::filter(),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Изменить'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RecordDeleteBulkAction::make(),
                ]),
            ]);
    }
}
