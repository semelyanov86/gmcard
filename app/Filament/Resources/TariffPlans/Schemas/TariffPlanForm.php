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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Closure;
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
            ->columns(1)
            ->components([
                Section::make('Тариф')
                    ->columns(2)
                    ->schema([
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
                    ]),
                Section::make('Цены')
                    ->columns(2)
                    ->schema([
                        Money::input('price')
                            ->label('Цена подписки за месяц')
                            ->helperText('0 означает «бесплатно» только у тарифа free. У остальных тарифов 0 — цена не указана.')
                            ->required(),
                        Money::input('yearly_monthly_price', nullable: true)
                            ->label('Цена подписки за месяц при оплате за год')
                            ->helperText('Оставьте пустым, если оплаты за год нет. Скидка считается сама.'),
                        Money::input('extra_ad_price')
                            ->label('Цена акции сверх лимита за день')
                            ->required(),
                        Money::input('banner_price')
                            ->label('Цена размещения в баннере за день')
                            ->required(),
                    ]),
                Section::make('Лимиты')
                    ->columns(2)
                    ->schema([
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
                    ]),
                Section::make('Автоматика')
                    ->schema([
                        Toggle::make('auto_schedule_enabled')
                            ->label('Автопланирование акций по дням и часам')
                            ->required(),
                        Toggle::make('auto_restart_enabled')
                            ->label('Автоперезапуск акции по истечении времени')
                            ->required(),
                        Toggle::make('auto_bump_enabled')
                            ->label('Автоподъём акции на первое место')
                            ->required(),
                    ]),
                self::features(),
            ]);
    }

    /**
     * Every plan has its own points in the list of the page, and points of different plans have the same titles. The
     * points of other plans are kept apart, so that nobody takes them for the points of this one.
     */
    private static function features(): Section
    {
        return Section::make('Возможности')
            ->description('Цены, лимиты и автоматические опции берутся из полей выше, поэтому здесь их нет.')
            ->schema([
                self::featureList('features', PlanFeatureCategory::INCLUDED, self::selectOwn(...))
                    ->label('Список «Что входит»')
                    ->getOptionDescriptionFromRecordUsing(static fn (PlanFeature $record): string => $record->system_name),
                self::featureList('compared_features', PlanFeatureCategory::DETAILED)
                    ->label('Таблица сравнения')
                    ->getOptionDescriptionFromRecordUsing(static fn (PlanFeature $record): string => $record->system_name),
                Section::make('Пункты других тарифов')
                    ->description('Названия совпадают, но это другие записи. Отметьте пункт, если он нужен и в этом тарифе.')
                    ->compact()
                    ->collapsed()
                    ->schema([
                        self::featureList('other_features', PlanFeatureCategory::INCLUDED, self::selectOfOtherPlans(...))
                            ->hiddenLabel()
                            ->getOptionDescriptionFromRecordUsing(static fn (PlanFeature $record): string => sprintf(
                                '%s, %s',
                                $record->tariffPlans->pluck('name')->implode(', '),
                                $record->system_name,
                            )),
                    ]),
            ]);
    }

    /**
     * Several lists save one relationship, each of them only the features that it shows. A link with
     * is_included = false means the same as no link, so it is shown unchecked.
     *
     * @param  (Closure(Builder<PlanFeature>, TariffPlan|null): Builder<PlanFeature>)|null  $select
     */
    private static function featureList(string $name, PlanFeatureCategory $category, ?Closure $select = null): CheckboxList
    {
        $modifyQuery = static function (Builder $query, ?TariffPlan $record) use ($category, $select): Builder {
            /** @var Builder<PlanFeature> $query */
            $query
                ->where('plan_features.category', $category)
                ->whereNotIn('plan_features.system_name', PlanFeature::PLAN_COLUMN_ROWS)
                ->orderBy('plan_features.id');

            return $select === null ? $query : $select($query, $record);
        };

        return CheckboxList::make($name)
            ->relationship('features', 'display_name', $modifyQuery)
            ->pivotData(['is_included' => true])
            ->loadStateFromRelationshipsUsing(static function (CheckboxList $component, TariffPlan $record) use ($modifyQuery): void {
                $included = $record->features()->wherePivot('is_included', true);
                $modifyQuery($included->getQuery(), $record);
                $component->state($included->get()->map(static fn (PlanFeature $feature): string => (string) $feature->id)->all());
            })
            ->getOptionLabelFromRecordUsing(static fn (PlanFeature $record): string => $record->display_name)
            ->columns(2);
    }

    /**
     * @param  Builder<PlanFeature>  $query
     * @return Builder<PlanFeature>
     */
    private static function selectOwn(Builder $query, ?TariffPlan $plan): Builder
    {
        return $query->where(static fn (Builder $query): Builder => $query
            ->whereDoesntHave('tariffPlans', static fn (Builder $plans): Builder => $plans->where('is_included', true))
            ->orWhereHas('tariffPlans', static fn (Builder $plans): Builder => $plans->where('is_included', true)->whereKey($plan?->id)));
    }

    /**
     * @param  Builder<PlanFeature>  $query
     * @return Builder<PlanFeature>
     */
    private static function selectOfOtherPlans(Builder $query, ?TariffPlan $plan): Builder
    {
        return $query
            ->whereHas('tariffPlans', static fn (Builder $plans): Builder => $plans->where('is_included', true))
            ->whereDoesntHave('tariffPlans', static fn (Builder $plans): Builder => $plans->where('is_included', true)->whereKey($plan?->id));
    }
}
