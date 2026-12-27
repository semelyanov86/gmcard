<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use App\Filament\Components\DaysAvailabilitySelect;
use App\Filament\Components\Money;
use App\Filament\Components\RichTextEditor;
use App\Filament\Components\SmmLinksInput;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\PromoTypeField;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Models\Promo;
use App\Models\PromoType;
use App\Services\Content\RichText;
use App\ValueObjects\PromoDiscountValueObject;
use Closure;
use Illuminate\Database\Eloquent\Builder;

class PromoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->maxLength(64)
                    ->required(),
                Select::make('user_id')
                    ->label('Пользователь')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('promo_type_id')
                    ->label('Тип акции')
                    ->relationship('promoType', 'name')
                    ->live()
                    ->required(),
                TextInput::make('discount')
                    ->label(static fn (Get $get): string => self::typeHas($get, PromoTypeField::CASHBACK) ? 'Кэшбэк' : 'Скидка')
                    ->maxLength(255)
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (is_string($value) && PromoDiscountValueObject::fromStored($value)?->fitsColumns() === false) {
                            $fail('Слишком большое число.');
                        }
                    })
                    ->helperText('Например, 10% или 500₽. Число без знака считается процентами. По нему акцию находит фильтр скидок.')
                    ->visible(self::visibleWith(PromoTypeField::DISCOUNT, PromoTypeField::CASHBACK)),
                Select::make('simple_action_button_id')
                    ->label('Текст кнопки')
                    ->relationship('simpleActionButton', 'title', static fn (Builder $query, ?Promo $record): Builder => $query
                        ->where(static fn (Builder $query): Builder => $query
                            ->where('is_active', true)
                            ->orWhere('id', $record?->simple_action_button_id)))
                    ->helperText('Если текст не выбран, на кнопке будет «Получить промокод».')
                    ->visible(self::visibleWith(PromoTypeField::ACTION_BUTTON)),
                TextInput::make('code')
                    ->label('Код')
                    ->maxLength(255)
                    ->visible(self::visibleWith(PromoTypeField::PROMO_CODE)),
                TextInput::make('img')
                    ->label('Изображение')
                    ->maxLength(255),
                Money::input('amount', nullable: true)
                    ->label('Сумма'),
                RichTextEditor::make('description')
                    ->label('Описание')
                    ->required()
                    ->columnSpanFull(),
                RichTextEditor::make('extra_conditions')
                    ->label('Дополнительные условия')
                    // An empty editor gives an empty paragraph, which the page of the promo would show as conditions.
                    ->mutateDehydratedStateUsing(static fn (?string $state): ?string => $state === null || resolve(RichText::class)->toPlainText($state) === ''
                        ? null
                        : $state)
                    ->columnSpanFull(),
                TextInput::make('video_link')
                    ->label('Ссылка на видео')
                    ->maxLength(2083),
                SmmLinksInput::make('smm_links')
                    ->label('Ссылки на соцсети')
                    ->columnSpanFull(),
                DaysAvailabilitySelect::make()
                    ->label('Дни доступности'),
                TimePicker::make('daily_start_time')
                    // Hours on the clock have no timezone, so they are not moved to the time of Moscow.
                    ->timezone(config()->string('app.timezone'))
                    ->label('Часы действия, с')
                    ->seconds(false)
                    ->helperText(static fn (?Promo $record): ?string => $record?->schedule()->hasUnknownStart()
                        ? 'Время начала не сохранилось, известно только окончание.'
                        : null)
                    ->requiredWith(static fn (Get $get, ?Promo $record): ?string => $record?->schedule()->mayKeepUnknownStart($get('daily_end_time'))
                        ? null
                        : 'daily_end_time')
                    ->validationMessages(['required_with' => 'Укажите время начала.']),
                TimePicker::make('daily_end_time')
                    ->timezone(config()->string('app.timezone'))
                    ->label('Часы действия, до')
                    ->seconds(false)
                    ->helperText('Если окончание раньше начала, акция действует до этого времени следующего дня.')
                    ->requiredWith('daily_start_time')
                    ->different('daily_start_time')
                    ->validationMessages([
                        'required_with' => 'Укажите время окончания.',
                        'different' => 'Время начала и окончания не должно совпадать. Чтобы акция действовала весь день, очистите оба поля.',
                    ]),
                DatePicker::make('availabe_from')
                    ->label('Дата начала доступности'),
                TextInput::make('placement_days')
                    ->label('Срок размещения, дней')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(365)
                    ->helperText('При первом одобрении акция начнётся сразу и продлится это число дней. У начатой акции новые дни считаются от даты начала. Дата «Доступно до», изменённая вручную, важнее. Деньги не списываются и не возвращаются.'),
                DateTimePicker::make('started_at')
                    ->label('Начато')
                    ->helperText('Если указать начало до одобрения, акция будет действовать по датам «Начато» и «Доступно до».')
                    // A form opened before the approval has no start yet, and it does not change the stored one.
                    // Without the start, a placement that is already paid would be charged once more.
                    ->required(static fn (?Promo $record, mixed $livewire): bool => ($record?->moderation_status === PromoModerationStatus::APPROVED || $record?->placement_id !== null)
                        && $livewire instanceof EditPromo
                        && $livewire->shownTerm['started_at'] !== null),
                DateTimePicker::make('available_till')
                    ->label('Доступно до')
                    ->helperText('Пока нет начала, это предварительная дата.')
                    ->after(static fn (Get $get): ?string => filled($get('started_at')) ? 'started_at' : null)
                    ->validationMessages(['after' => 'Окончание должно быть позже начала.'])
                    ->required(),
                Toggle::make('show_on_home')
                    ->label('Показывать на главной')
                    ->default(false)
                    ->required(),
                TextInput::make('raise_on_top_hours')
                    ->label('Поднимать на первое место каждые, часов')
                    ->helperText('0 — не поднимать. Работает, пока опция есть в тарифе владельца.')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(Promo::MAX_RAISE_HOURS)
                    ->required()
                    ->default(0),
                TextInput::make('restart_after_finish_days')
                    ->label('Автоперезапуск после завершения, на дней')
                    ->helperText('0 — не перезапускать. Работает, пока опция есть в тарифе владельца и у него есть бесплатное место.')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(Promo::MAX_PLACEMENT_DAYS)
                    ->required()
                    ->default(0),
                Money::input('sales_order_from', nullable: true)
                    ->label('Минимальная сумма заказа'),
                Money::input('free_delivery_from')
                    ->label('Бесплатная доставка от')
                    ->visible(self::visibleWith(PromoTypeField::FREE_DELIVERY)),
                Toggle::make('free_delivery')
                    ->label('Бесплатная доставка')
                    ->default(false)
                    ->required()
                    ->visible(self::visibleWith(PromoTypeField::FREE_DELIVERY)),
                DateTimePicker::make('approved_at')
                    ->label('Одобрено')
                    ->disabled(),
                Textarea::make('approving_notes')
                    ->label('Заметки об одобрении')
                    ->disabled()
                    ->columnSpanFull(),
                TextInput::make('crmid')
                    ->label('ID в CRM')
                    ->maxLength(255),
                Select::make('adv_campaign_id')
                    ->label('Рекламная кампания')
                    ->relationship('advCampaign', 'name'),
                Select::make('organisation_id')
                    ->label('Организация')
                    ->relationship('organisation', 'name'),
            ]);
    }

    /**
     * The text of the discount is for reading, the filters of the lists compare the columns.
     *
     * @param  array{discount?: string|null, ...}  $data
     * @return array{discount_amount?: float|null, discount_currency?: string|null}
     */
    public static function getDiscountColumns(array $data): array
    {
        if (! array_key_exists('discount', $data)) {
            return [];
        }

        return PromoDiscountValueObject::fromStored($data['discount'])?->filterAttributes()
            ?? ['discount_amount' => null, 'discount_currency' => null];
    }

    /**
     * The same fields as in the form on the site, see App\Enums\PromoType::fields().
     *
     * @return Closure(Get): bool
     */
    private static function visibleWith(PromoTypeField ...$fields): Closure
    {
        return static fn (Get $get): bool => self::typeHas($get, ...$fields);
    }

    private static function typeHas(Get $get, PromoTypeField ...$fields): bool
    {
        $type = PromoType::query()->whereKey($get('promo_type_id'))->first();

        return $type !== null && array_any($fields, $type->hasField(...));
    }
}
