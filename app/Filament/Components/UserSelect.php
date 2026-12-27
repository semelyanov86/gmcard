<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;

/**
 * Finds a user by the name, the last name and the email. The users are not loaded before the search.
 */
final class UserSelect
{
    public const array SEARCH_COLUMNS = ['name', 'last_name', 'email'];

    public static function make(string $name = 'user_id'): Select
    {
        return self::searchByWords(Select::make($name)
            ->label('Пользователь')
            ->relationship('user', 'name')
            ->getOptionLabelFromRecordUsing(self::label(...))
            ->searchable(self::SEARCH_COLUMNS));
    }

    public static function filter(string $name = 'user_id'): SelectFilter
    {
        return SelectFilter::make($name)
            ->label('Пользователь')
            ->relationship('user', 'name')
            ->getOptionLabelFromRecordUsing(self::label(...))
            ->searchable(self::SEARCH_COLUMNS)
            ->modifyFormFieldUsing(self::searchByWords(...));
    }

    public static function label(User $record): string
    {
        return UserResource::getRecordTitle($record) . " · {$record->email}";
    }

    /**
     * "Анна Найденова" is in no single column, so every word is looked for on its own.
     */
    private static function searchByWords(Select $field): Select
    {
        return $field->getSearchResultsUsing(static function (Select $component, string $search): array {
            $query = User::query()->orderBy('name')->orderBy('id')->limit($component->getOptionsLimit());

            foreach (preg_split('/\s+/u', $search, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                $component->applySearchConstraint($query, $word);
            }

            return $query->get()->mapWithKeys(static fn (User $user): array => [$user->id => self::label($user)])->all();
        });
    }
}
