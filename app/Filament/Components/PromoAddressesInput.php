<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Models\Address;
use App\Models\Promo;
use App\ValueObjects\PhoneNumberValueObject;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/**
 * The same address blocks as in the form on the site, with the same limits.
 */
final class PromoAddressesInput
{
    private const int MAX_ADDRESSES = 4;

    private const int TEXT_MAX_LENGTH = 255;

    private const int PHONE_MAX_LENGTH = 20;

    public static function make(string $name = 'addresses'): Repeater
    {
        return Repeater::make($name)
            ->label('Адреса')
            ->helperText('Адрес, который используют другие акции или организации, у них не изменится.')
            ->schema([
                Hidden::make('id'),
                TextInput::make('address')
                    ->label('Адрес')
                    ->maxLength(self::TEXT_MAX_LENGTH)
                    ->columnSpanFull(),
                TextInput::make('schedule')
                    ->label('Часы работы')
                    ->placeholder('пн-пт 10-20')
                    ->maxLength(self::TEXT_MAX_LENGTH),
                self::phone('phone', 'Телефон'),
                self::phone('phone2', 'Второй телефон'),
            ])
            ->columns(3)
            ->defaultItems(0)
            ->maxItems(static fn (?Promo $record): int => max(self::MAX_ADDRESSES, $record?->addresses->count() ?? 0))
            ->reorderableWithButtons()
            ->addActionLabel('Добавить адрес');
    }

    private static function phone(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->tel()
            ->telRegex('/.*/')
            ->maxLength(self::PHONE_MAX_LENGTH)
            ->rule(static fn (mixed $livewire): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($livewire): void {
                if (blank($value) || (is_string($value) && PhoneNumberValueObject::from($value)?->isPossible()) || in_array($value, self::storedPhones($livewire), true)) {
                    return;
                }

                $fail(__('promo.incomplete_phone'));
            });
    }

    /**
     * An incomplete number of an old promo does not stop other changes.
     *
     * @return list<string>
     */
    private static function storedPhones(mixed $livewire): array
    {
        $promo = is_object($livewire) && method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null;

        return $promo instanceof Promo
            ? array_values(array_filter($promo->addresses
                ->flatMap(static fn (Address $address): array => [$address->phone?->toE164(), $address->phone_secondary?->toE164()])
                ->all()))
            : [];
    }
}
