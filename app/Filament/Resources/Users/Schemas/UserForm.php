<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use App\Filament\Components\RolesSelect;
use App\Filament\Components\Money;
use App\Filament\Resources\TariffPlans\Schemas\TariffPlanForm;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use App\Enums\GenderType;
use App\Enums\JobStatusType;
use App\Filament\Components\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Имя')
                    ->required(),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required(),
                DateTimePicker::make('email_verified_at')
                    ->label('Email подтвержден'),
                Password::make(),
                TextInput::make('last_name')
                    ->label('Фамилия'),
                TextInput::make('age')
                    ->label('Возраст')
                    ->required()
                    ->numeric()
                    ->default(0),
                Money::input('balance')
                    ->label('Баланс'),
                TextInput::make('bonus_balance')
                    ->label('Бонусный баланс')
                    ->numeric()
                    ->default(0),
                TextInput::make('job')
                    ->label('Работа'),
                Select::make('job_status')
                    ->label('Статус работы')
                    ->options(JobStatusType::options()),
                TextInput::make('city')
                    ->label('Город')
                    ->numeric(),
                TextInput::make('country')
                    ->label('Страна'),
                Select::make('tariff_plan_id')
                    ->label('Тарифный план')
                    ->relationship('tariffPlan', 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm(static fn (Schema $schema): Schema => TariffPlanForm::configure($schema))
                    ->placeholder('Выберите тарифный план'),
                DatePicker::make('birth_date')
                    ->label('Дата рождения'),
                RolesSelect::make(),
                Select::make('gender')
                    ->label('Пол')
                    ->options(GenderType::options()),
                TextInput::make('code')
                    ->label('Код'),
            ]);
    }
}
