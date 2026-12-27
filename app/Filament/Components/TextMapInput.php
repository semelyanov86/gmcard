<?php

declare(strict_types=1);

namespace App\Filament\Components;

use Filament\Forms\Components\KeyValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Rows "title → text" of a JSON column. The form of the previous release saved a line of text into such a column. The
 * line is shown as one row, and the next save puts it back into the common format.
 */
final class TextMapInput
{
    /**
     * @param  string  $lineTitle  Title of the row for a line of the previous release
     */
    public static function make(string $name, string $lineTitle): KeyValue
    {
        return KeyValue::make($name)
            // The state of the field has already lost a line that is not JSON, so the record is read once more.
            ->formatStateUsing(static fn (mixed $state, ?Model $record): array => self::toMap($record?->getAttribute($name) ?? $state, $lineTitle))
            ->dehydrateStateUsing(static fn (mixed $state): ?array => self::toMap($state, $lineTitle) ?: null);
    }

    /**
     * @return array<string, string>
     */
    public static function toMap(mixed $value, string $lineTitle): array
    {
        if (is_string($value) && json_validate($value)) {
            $value = json_decode($value, true);
        }

        if (is_string($value)) {
            $value = [$lineTitle => $value];
        }

        $map = [];

        foreach (Arr::wrap($value) as $title => $text) {
            if (is_scalar($text) && mb_trim((string) $text) !== '') {
                $map[mb_trim((string) $title)] = mb_trim((string) $text);
            }
        }

        return $map;
    }
}
