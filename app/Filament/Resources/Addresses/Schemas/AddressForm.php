<?php

declare(strict_types=1);

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Forms\Components\TextInput;
use App\Filament\Components\Phone;
use App\Models\Address;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AddressForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Адрес')
                    ->required(),
                Textarea::make('open_hours')
                    ->label('Часы работы')
                    ->formatStateUsing(static fn (?Address $record): ?string => $record?->openHoursList() === null
                        ? null
                        : implode("\n", $record->openHoursList()))
                    ->maxLength(255)
                    ->columnSpanFull(),
                Phone::input('phone')
                    ->label('Телефон'),
                Phone::input('phone_secondary')
                    ->label('Дополнительный телефон'),
                TextInput::make('website')
                    ->label('Веб-сайт'),
            ]);
    }
}
