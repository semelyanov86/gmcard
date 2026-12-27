<?php

declare(strict_types=1);

namespace App\Filament\Components;

use Filament\Forms\Components\KeyValue;
use Illuminate\Support\Arr;

/**
 * Shows the links of every network in one row. The form on the site stores several links of a network as a list.
 */
final class SmmLinksInput
{
    public static function make(string $name): KeyValue
    {
        return KeyValue::make($name)
            ->keyLabel('Соцсеть')
            ->valueLabel('Ссылка')
            ->helperText('Несколько ссылок одной соцсети разделите пробелом.')
            ->formatStateUsing(static fn (mixed $state): array => array_map(
                static fn (mixed $links): string => implode(' ', array_filter(Arr::wrap($links), is_string(...))),
                Arr::wrap($state),
            ))
            ->dehydrateStateUsing(static fn (mixed $state): array => array_map(
                static fn (mixed $links): array => is_string($links) ? preg_split('/\s+/u', $links, flags: PREG_SPLIT_NO_EMPTY) ?: [] : [],
                Arr::wrap($state),
            ));
    }
}
