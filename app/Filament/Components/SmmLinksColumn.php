<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Models\Promo;
use Filament\Tables\Columns\TextColumn;

final class SmmLinksColumn
{
    public static function make(string $name): TextColumn
    {
        return TextColumn::make($name)
            ->state(static fn (Promo $record): array => self::describe($record))
            ->placeholder('-')
            ->tooltip(static fn (Promo $record): ?string => implode("\n", self::describe($record)) ?: null);
    }

    /**
     * @return list<string>
     */
    private static function describe(Promo $promo): array
    {
        $rows = [];

        foreach (array_filter($promo->socialLinks()) as $network => $links) {
            $rows[] = $network . ': ' . implode(', ', $links);
        }

        return $rows;
    }
}
