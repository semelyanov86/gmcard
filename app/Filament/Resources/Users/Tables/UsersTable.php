<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Enums\RoleType;
use App\Filament\Components\UserSelect;
use App\Filament\Resources\Users\UserResource;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use App\Actions\User\DeleteUserAction;
use App\Exceptions\UserHasRelatedDataException;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Components\Money;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;
use Illuminate\Database\Eloquent\Collection;

final class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Пользователь')
                    ->formatStateUsing(static fn (User $record): string => UserResource::getRecordTitle($record))
                    ->description(static fn (User $record): string => $record->email)
                    ->icon(static fn (User $record): ?Heroicon => $record->email_verified_at === null ? Heroicon::ExclamationCircle : null)
                    ->iconColor('warning')
                    ->iconPosition(IconPosition::After)
                    ->tooltip(static fn (User $record): ?string => $record->email_verified_at === null ? 'Email не подтверждён' : null)
                    ->searchable(UserSelect::SEARCH_COLUMNS)
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Роли')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(static fn (string $state): string => RoleType::labelOf($state))
                    ->placeholder('—'),
                TextColumn::make('tariffPlan.name')
                    ->label('Тариф')
                    ->badge()
                    ->color('info')
                    ->placeholder('не выбран'),
                Money::column('balance')
                    ->label('Баланс')
                    ->placeholder('—')
                    ->alignment(Alignment::End)
                    ->sortable(),
                TextColumn::make('bonus_balance')
                    ->label('Бонусы')
                    ->numeric()
                    ->alignment(Alignment::End)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Регистрация')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email_verified_at')
                    ->label('Email подтверждён')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('homeCity.name')
                    ->label('Город')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('country')
                    ->label('Страна')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('birth_date')
                    ->label('Дата рождения')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gender')
                    ->label('Пол')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('job')
                    ->label('Работа')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('job_status')
                    ->label('Статус работы')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Обновлено')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label('Роль')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(static fn (Role $record): string => RoleType::labelOf($record->name))
                    ->multiple()
                    ->preload(),
                SelectFilter::make('tariff_plan_id')
                    ->label('Тариф')
                    ->relationship('tariffPlan', 'name')
                    ->multiple()
                    ->preload(),
                TernaryFilter::make('email_verified_at')
                    ->label('Email подтверждён')
                    ->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords()
                        ->using(self::deleteUsers(...)),
                ]),
            ]);
    }

    /**
     * @param  Collection<int, User>  $records
     */
    private static function deleteUsers(DeleteBulkAction $action, Collection $records): void
    {
        foreach ($records as $user) {
            try {
                DeleteUserAction::run($user->id);
            } catch (UserHasRelatedDataException $e) {
                $action->reportBulkProcessingFailure("user-{$user->id}", "{$user->email}: {$e->getMessage()}");
            }
        }
    }
}
