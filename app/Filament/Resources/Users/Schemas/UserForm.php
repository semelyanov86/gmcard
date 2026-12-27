<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use App\Filament\Components\RolesSelect;
use App\Filament\Resources\TariffPlans\Schemas\TariffPlanForm;
use App\Filament\Resources\TariffPlans\TariffPlanResource;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use App\Data\PromoPaymentData;
use App\Enums\GenderType;
use App\Enums\JobStatusType;
use App\Filament\Components\Password;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;

class UserForm
{
    private const int MAX_INTEGER = 2_147_483_647;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Профиль')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Имя')
                            ->required(),
                        TextInput::make('last_name')
                            ->label('Фамилия'),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required(),
                        DatePicker::make('birth_date')
                            ->label('Дата рождения'),
                        TextInput::make('age')
                            ->label('Возраст')
                            ->required()
                            ->numeric()
                            ->default(0),
                        Select::make('gender')
                            ->label('Пол')
                            ->options(GenderType::options()),
                        Select::make('city')
                            ->label('Город')
                            ->relationship('homeCity', 'name')
                            // Nothing in the database stops the deletion of a city that accounts still name.
                            ->formatStateUsing(static fn (?User $record): ?int => $record?->homeCity?->id)
                            ->searchable(),
                        TextInput::make('country')
                            ->label('Страна'),
                        TextInput::make('code')
                            ->label('Код'),
                        TextInput::make('job')
                            ->label('Работа'),
                        Select::make('job_status')
                            ->label('Статус работы')
                            ->options(JobStatusType::options()),
                    ]),
                Section::make('Доступ')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        RolesSelect::make(),
                        Password::make(),
                        DateTimePicker::make('email_verified_at')
                            ->label('Email подтверждён')
                            ->helperText('Пустая дата означает, что email не подтверждён.'),
                    ]),
                Section::make('Тариф и баланс')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('tariff_plan_id')
                            ->label('Тарифный план')
                            ->relationship('tariffPlan', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm(static fn (Schema $schema): Schema => TariffPlanForm::configure($schema))
                            ->createOptionAction(static fn (Action $action): Action => $action->authorize(TariffPlanResource::canCreate(...)))
                            ->placeholder('Выберите тарифный план'),
                        // The edit page saves it through SetBonusBalanceAction.
                        TextInput::make('bonus_balance')
                            ->label('Бонусный баланс')
                            ->helperText('Целое число бонусов, 1 бонус = 1 ₽.')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(self::MAX_INTEGER)
                            ->default(0)
                            ->dehydrateStateUsing(static fn (mixed $state): int => is_numeric($state) ? (int) $state : 0),
                        TextEntry::make('balance')
                            ->label('Баланс')
                            ->state(static fn (?User $record): string => ($record->balance ?? MoneyValueObject::fromCents(0))->toDisplayValue())
                            ->helperText('Меняется только платежами.')
                            ->hiddenOn(Operation::Create),
                        TextEntry::make('reserve')
                            ->label('В резерве за размещение акций')
                            ->state(static fn (?User $record): string => $record === null
                                ? ''
                                : new PromoPaymentData($record->reservedBonuses(), $record->reservedBalance())->toDisplayValue())
                            ->helperText('Входит в баланс, но до решения модератора не может быть потрачено.')
                            ->hiddenOn(Operation::Create),
                    ]),
            ]);
    }
}
