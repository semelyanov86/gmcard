<?php

declare(strict_types=1);

namespace App\Filament\Components\Columns;

use App\Models\Category;
use Filament\Tables\Columns\TextColumn;

/**
 * The name with an indent by the level in the tree. The table has to load "ancestors".
 */
final class CategoryNameColumn
{
    public static function make(string $name = 'name'): TextColumn
    {
        return TextColumn::make($name)
            ->label('Название')
            ->formatStateUsing(static fn (string $state, Category $record): string => str_repeat('— ', $record->ancestors->count()) . $state)
            ->searchable();
    }
}
