<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Schemas;

use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Enums\MenuType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('label')
                    ->label('Название')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Главная'),
                TextInput::make('url')
                    ->label('Ссылка')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('/')
                    ->helperText('Путь на сайте, например /help, или полная ссылка https://…'),
                Select::make('type')
                    ->label('Тип меню')
                    ->options(MenuType::options())
                    ->default(static fn (mixed $livewire): ?string => $livewire instanceof ListMenus ? $livewire->activeTab : null)
                    ->required()
                    ->native(false),
                Toggle::make('is_active')
                    ->label('Активен')
                    ->default(true)
                    ->inline(false),
            ]);
    }
}
