<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPlans\Schemas;

use App\Enums\PlanFeatureCategory;
use App\Filament\Components\Money;
use App\Models\PlanFeature;
use App\Models\TariffPlan;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * The limits of the numbers are the limits of the columns, not commercial rules.
 */
class TariffPlanForm
{
    private const int MAX_INTEGER = 2_147_483_647;

    private const int MAX_TINY_INTEGER = 255;

    private const float MAX_PERCENT = 99.9;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Слаг')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Описание')
                    ->rows(3)
                    ->columnSpanFull(),
                Money::input('price')
                    ->label('Цена подписки за месяц')
                    ->helperText('0 означает «бесплатно» только у тарифа free. У остальных тарифов 0 — цена не указана.')
                    ->required(),
                Money::input('yearly_monthly_price', nullable: true)
                    ->label('Цена подписки за месяц при оплате за год')
                    ->helperText('Оставьте пустым, если оплаты за год нет. Скидка считается сама.')
                    // The column appears a few minutes after the code of the release, so an empty value is not written.
                    ->dehydrated(static fn (mixed $state, ?TariffPlan $record): bool => filled($state) || $record?->yearlyMonthlyPrice() !== null),
                Money::input('extra_ad_price')
                    ->label('Цена акции сверх лимита за день')
                    ->required(),
                Money::input('banner_price')
                    ->label('Цена размещения в баннере за день')
                    ->required(),
                TextInput::make('ads_count')
                    ->label('Количество объявлений')
                    ->helperText('Сколько акций можно запускать одновременно бесплатно.')
                    ->integer()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(self::MAX_INTEGER)
                    ->required(),
                TextInput::make('banner_slots_total')
                    ->label('Мест под акции в баннере всего')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(self::MAX_TINY_INTEGER)
                    ->required(),
                TextInput::make('own_banner_slots_total')
                    ->label('Мест под свои акции в баннере')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(self::MAX_TINY_INTEGER)
                    ->required(),
                TextInput::make('cashback_bonus_percent')
                    ->label('Кешбэк с кешбэк-акций')
                    ->suffix('%')
                    ->numeric()
                    ->step(0.1)
                    ->minValue(0)
                    ->maxValue(self::MAX_PERCENT)
                    ->rule('decimal:0,1')
                    ->validationMessages(['decimal' => 'Укажите не больше одного знака после запятой.'])
                    ->required(),
                Toggle::make('auto_schedule_enabled')
                    ->label('Автопланирование акций по дням и часам')
                    ->required(),
                Toggle::make('auto_restart_enabled')
                    ->label('Автоперезапуск акции по истечении времени')
                    ->required(),
                Toggle::make('auto_bump_enabled')
                    ->label('Автоподъём акции на первое место')
                    ->required(),
                self::features(),
            ]);
    }

    /**
     * A link with is_included = false means the same as no link, so it is shown unchecked.
     */
    private static function features(): CheckboxList
    {
        return CheckboxList::make('features')
            ->label('Возможности тарифа')
            ->helperText('Цены, лимиты и автоматические опции берутся из полей тарифа, поэтому в списке их нет.')
            ->relationship(
                titleAttribute: 'display_name',
                modifyQueryUsing: static fn (Builder $query): Builder => $query
                    ->whereNotIn('plan_features.system_name', PlanFeature::PLAN_COLUMN_ROWS)
                    ->orderBy('plan_features.id'),
            )
            ->pivotData(['is_included' => true])
            ->loadStateFromRelationshipsUsing(static function (CheckboxList $component, TariffPlan $record): void {
                $component->state(
                    $record->features()
                        ->wherePivot('is_included', true)
                        ->whereNotIn('plan_features.system_name', PlanFeature::PLAN_COLUMN_ROWS)
                        ->get()
                        ->map(static fn (PlanFeature $feature): string => (string) $feature->id)
                        ->all(),
                );
            })
            ->getOptionLabelFromRecordUsing(static fn (PlanFeature $record): string => $record->display_name)
            ->getOptionDescriptionFromRecordUsing(static fn (PlanFeature $record): string => sprintf(
                '%s, %s',
                PlanFeatureCategory::tryFrom($record->category)?->label() ?? $record->category,
                $record->system_name,
            ))
            ->searchable()
            ->columns(2)
            ->columnSpanFull();
    }
}
