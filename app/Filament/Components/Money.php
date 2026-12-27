<?php

declare(strict_types=1);

namespace App\Filament\Components;

use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use App\ValueObjects\MoneyValueObject;
use Closure;
use InvalidArgumentException;

class Money
{
    /** The kopecks of a longer sum may not fit the column or the integers of PHP. */
    private const int MAX_DIGITS = 10;

    /**
     * @param  bool  $nullable  Save an empty input as "not specified" instead of zero
     */
    public static function input(?string $name = null, bool $nullable = false): TextInput
    {
        return TextInput::make($name)
            ->formatStateUsing(fn (mixed $state) => self::formatMoneyState($state))
            ->dehydrateStateUsing(fn (mixed $state) => $nullable && blank($state) ? null : self::dehydrateMoneyState($state))
            ->suffix('₽')
            ->inputMode('decimal')
            ->rule('regex:/^\d+(?:[\.,]\d{1,2})?$/')
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if (is_scalar($value) && preg_match('/^0*[1-9]\d{' . self::MAX_DIGITS . '}/', (string) $value) === 1) {
                    $fail('Слишком большая сумма.');
                }
            })
            ->extraInputAttributes([
                'pattern' => '[0-9]*[.,]?[0-9]*',
                'inputmode' => 'decimal',
            ]);
    }

    public static function column(?string $name = null): TextColumn
    {
        return TextColumn::make($name)
            ->formatStateUsing(fn (mixed $state) => self::formatMoneyState($state));
    }

    private static function formatMoneyState(mixed $state): string
    {
        if (is_object($state) && method_exists($state, 'toDisplayValue')) {
            return $state->toDisplayValue();
        }

        if (is_object($state) && method_exists($state, 'toString')) {
            return $state->toString();
        }

        if (is_scalar($state) || $state === null) {
            return (string) $state;
        }

        return '';
    }

    private static function dehydrateMoneyState(mixed $state): mixed
    {
        if ($state === null || $state === '') {
            return MoneyValueObject::fromString('0');
        }

        if (is_string($state)) {
            try {
                return MoneyValueObject::fromString($state);
            } catch (InvalidArgumentException) {
                return MoneyValueObject::fromString('0');
            }
        }

        if (is_numeric($state)) {
            return MoneyValueObject::fromString((string) $state);
        }

        if ($state instanceof MoneyValueObject) {
            return $state;
        }

        return MoneyValueObject::fromString('0');
    }
}
