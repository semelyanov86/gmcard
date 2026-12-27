<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPromoCodes\Schemas;

use App\Enums\TariffPeriod;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * A change of a code does not touch the requests that are already sent with it.
 */
final class TariffPromoCodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Код')
                    ->helperText('Пользователь может вводить его любыми буквами, большими и маленькими.')
                    ->required()
                    ->maxLength(40)
                    ->regex('/^[A-Z0-9_-]+$/')
                    ->validationMessages(['regex' => 'Только заглавные латинские буквы, цифры, дефис и подчёркивание.'])
                    ->unique(ignoreRecord: true),
                TextInput::make('discount_percent')
                    ->label('Скидка')
                    ->helperText('От стоимости всего срока: месяца или года.')
                    ->suffix('%')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(100)
                    ->required(),
                DateTimePicker::make('starts_at')
                    ->label('Начало действия (по Москве)')
                    ->helperText('Пусто — действует сразу.'),
                DateTimePicker::make('ends_at')
                    ->label('Окончание действия (по Москве)')
                    ->helperText('Пусто — бессрочно.')
                    ->after('starts_at'),
                TextInput::make('max_uses')
                    ->label('Общий лимит применений')
                    ->helperText('Пусто — без ограничения. Отклонённые и отменённые заявки применение возвращают.')
                    ->integer()
                    ->minValue(1)
                    // The largest number of the column in PostgreSQL.
                    ->maxValue(2_147_483_647),
                Select::make('period')
                    ->label('Срок тарифа')
                    ->placeholder('Любой')
                    ->options(TariffPeriod::options()),
                CheckboxList::make('plans')
                    ->label('Тарифы')
                    ->helperText('Код принимается только для отмеченных тарифов. Для нового тарифа отметьте его здесь.')
                    ->relationship(titleAttribute: 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('tariff_plans.id'))
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('once_per_user')
                    ->label('Один раз на пользователя')
                    ->default(true),
                Toggle::make('is_active')
                    ->label('Включён')
                    ->default(true),
            ]);
    }
}
