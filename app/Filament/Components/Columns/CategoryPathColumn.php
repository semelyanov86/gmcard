<?php

declare(strict_types=1);

namespace App\Filament\Components\Columns;

use App\Models\Category;
use Filament\Tables\Columns\TextColumn;

/**
 * The categories above this one, from the section down. The table has to load "ancestors".
 */
final class CategoryPathColumn
{
    public static function make(string $name = 'path'): TextColumn
    {
        return TextColumn::make($name)
            ->label('Путь')
            ->state(self::pathOf(...))
            ->placeholder('Раздел');
    }

    public static function pathOf(Category $record): string
    {
        return $record->ancestors->sortBy('_lft')->pluck('name')->implode(' / ');
    }
}
