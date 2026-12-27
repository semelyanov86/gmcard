<?php

declare(strict_types=1);

namespace App\Filament\Components\Columns;

use App\Filament\Components\UserSelect;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * The user of a record: the full name with the email below. It leads to the user for those who may open it.
 */
final class UserColumn
{
    public static function make(string $relationship = 'user'): TextColumn
    {
        return TextColumn::make("{$relationship}.name")
            ->label('Пользователь')
            ->formatStateUsing(static fn (Model $record): string => UserResource::getRecordTitle(self::getUser($record, $relationship)))
            ->description(static fn (Model $record): ?string => self::getUser($record, $relationship)?->email)
            ->url(static function (Model $record) use ($relationship): ?string {
                $user = self::getUser($record, $relationship);

                return $user !== null && UserResource::canEdit($user) ? UserResource::getUrl('edit', ['record' => $user]) : null;
            })
            ->searchable(UserSelect::SEARCH_COLUMNS);
    }

    private static function getUser(Model $record, string $relationship): ?User
    {
        $user = $record->getAttribute($relationship);

        return $user instanceof User ? $user : null;
    }
}
