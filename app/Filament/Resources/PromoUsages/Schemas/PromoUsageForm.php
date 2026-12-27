<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoUsages\Schemas;

use App\Filament\Components\UserSelect;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PromoUsageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('promo_id')
                    ->label('Акция')
                    ->relationship('promo', 'name')
                    ->required(),
                DateTimePicker::make('used_at')
                    ->label('Использовано')
                    ->required(),
                UserSelect::make(),
                TextInput::make('ip')
                    ->label('IP-адрес')
                    ->required(),
            ]);
    }
}
