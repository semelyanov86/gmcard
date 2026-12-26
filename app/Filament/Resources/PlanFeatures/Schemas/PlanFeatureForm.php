<?php

declare(strict_types=1);

namespace App\Filament\Resources\PlanFeatures\Schemas;

use App\Enums\PlanFeatureCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PlanFeatureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('system_name')
                    ->label('Системное имя')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('display_name')
                    ->label('Отображаемое название')
                    ->required()
                    ->maxLength(255),
                Select::make('category')
                    ->label('Где показывать')
                    ->helperText('Новая строка таблицы сравнения показывает, есть ли эта возможность в тарифе.')
                    ->options(PlanFeatureCategory::options())
                    ->default(PlanFeatureCategory::INCLUDED->value)
                    ->required(),
                Textarea::make('description')
                    ->label('Описание')
                    ->helperText('Для строки таблицы сравнения его открывает знак вопроса. Без описания знака нет.')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
