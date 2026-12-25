<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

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
                // Changed only by payments.
                TextEntry::make('balance')
                    ->label('Баланс')
                    ->state(static fn (?User $record): string => ($record->balance ?? MoneyValueObject::fromCents(0))->toDisplayValue())
                    ->hiddenOn(Operation::Create),
                TextEntry::make('reserve')
                    ->label('В резерве за размещение акций')
                    ->state(static fn (?User $record): string => $record === null
                        ? ''
                        : new PromoPaymentData($record->reservedBonuses(), $record->reservedBalance())->toDisplayValue())
                    ->helperText('Входит в баланс, но до решения модератора не может быть потрачено.')
                    ->hiddenOn(Operation::Create),
                // The edit page saves it through SetBonusBalanceAction.
                TextInput::make('bonus_balance')
                    ->label('Бонусный баланс')
                    ->helperText('Целое число бонусов, 1 бонус = 1 ₽.')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(self::MAX_INTEGER)
                    ->default(0)
                    ->dehydrateStateUsing(static fn (mixed $state): int => is_numeric($state) ? (int) $state : 0),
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
                    ->createOptionAction(static fn (Action $action): Action => $action->authorize(TariffPlanResource::canCreate(...)))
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
