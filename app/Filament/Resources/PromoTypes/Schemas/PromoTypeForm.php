<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoTypes\Schemas;

use App\Models\PromoType;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PromoTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Код')
                    ->helperText(static fn (?PromoType $record): string => $record?->isSystem()
                        ? 'Это системный тип, его код связан с правилами акций и не меняется.'
                        : 'Уникальный код')
                    ->disabled(static fn (?PromoType $record): bool => $record?->isSystem() ?? false)
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50)
                    ->columnSpanFull(),
                TextInput::make('name')
                    ->label('Название')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Описание')
                    ->rows(3)
                    ->columnSpanFull(),
                FileUpload::make('icon')
                    ->label('Иконка типа промо')
                    ->image()
                    ->directory('promo-types')
                    ->disk('public')
                    ->visibility('public')
                    ->nullable()
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->label('Порядок сортировки')
                    ->numeric()
                    ->default(0)
                    ->minValue(0),
                Toggle::make('is_active')
                    ->label('Активен')
                    ->default(true)
                    ->required(),
            ]);
    }
}
