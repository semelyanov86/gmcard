<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Schemas;

use App\Filament\Resources\Users\UserResource;
use App\Models\Address;
use App\Models\Promo;
use App\Models\PromoPhoto;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Illuminate\Support\Str;

/**
 * Everything that visitors will see and what the owner has ordered. A moderator reads it before the decision.
 */
final class PromoContent
{
    private const int PHOTO_HEIGHT = 120;

    /**
     * @return list<Component>
     */
    public static function components(): array
    {
        return [
            Section::make()
                ->columns(2)
                ->schema([
                    TextEntry::make('name')
                        ->hiddenLabel()
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->columnSpanFull(),
                    ImageEntry::make('gallery')
                        ->label('Фото, первое — обложка')
                        ->state(static fn (Promo $record): array => $record->galleryPhotos()
                            ->map(static fn (PromoPhoto $photo): string => PromoPhoto::url($photo->path))
                            ->all())
                        ->imageHeight(self::PHOTO_HEIGHT)
                        ->checkFileExistence(false)
                        ->placeholder('Фото нет')
                        ->columnSpanFull(),
                    TextEntry::make('owner')
                        ->label('Владелец')
                        ->state(static fn (Promo $record): string => UserResource::getRecordTitle($record->user)),
                    TextEntry::make('type_name')
                        ->label('Тип акции')
                        ->state(static fn (Promo $record): ?string => $record->typeName())
                        ->placeholder('Не указан'),
                    TextEntry::make('description')
                        ->label('Описание')
                        ->html()
                        ->prose()
                        ->columnSpanFull(),
                    TextEntry::make('extra_conditions')
                        ->label('Дополнительные условия')
                        ->html()
                        ->prose()
                        ->hidden(static fn (Promo $record): bool => blank($record->extra_conditions))
                        ->columnSpanFull(),
                ]),
            Section::make('Условия')
                ->columns(2)
                ->schema([
                    self::text('discount', 'Скидка или кэшбэк', static fn (Promo $record): ?string => $record->discount),
                    self::text('code', 'Промокод', static fn (Promo $record): ?string => $record->code),
                    self::text('button', 'Текст кнопки', static fn (Promo $record): ?string => $record->simpleActionButton?->title),
                    self::text('minimum', 'Минимальная сумма заказа', static fn (Promo $record): ?string => $record->sales_order_from?->toDisplayValue()),
                    self::text('delivery', 'Доставка', self::describeDelivery(...)),
                    self::text('schedule', 'Когда действует', static fn (Promo $record): ?string => $record->schedule()->toDisplayValue()),
                ]),
            Section::make('Где действует')
                ->schema([
                    TextEntry::make('categories.name')
                        ->label('Категории')
                        ->badge()
                        ->color('gray')
                        ->placeholder('Не выбраны'),
                    TextEntry::make('cities.name')
                        ->label('Города')
                        ->badge()
                        ->color('gray')
                        ->placeholder('Не выбраны'),
                    TextEntry::make('address_list')
                        ->label('Адреса')
                        ->state(static fn (Promo $record): array => $record->addresses->map(self::describeAddress(...))->all())
                        ->listWithLineBreaks()
                        ->placeholder('Не указаны'),
                    TextEntry::make('links')
                        ->label('Ссылки')
                        ->state(static fn (Promo $record): array => array_values(array_filter([
                            $record->video_link,
                            ...array_merge(...array_values($record->socialLinks())),
                        ])))
                        ->listWithLineBreaks()
                        ->url(static fn (?string $state): ?string => $state !== null && Str::startsWith($state, ['http://', 'https://']) ? $state : null)
                        ->openUrlInNewTab()
                        ->placeholder('Не указаны'),
                ]),
            Section::make('Размещение')
                ->columns(2)
                ->schema([
                    self::text('days', 'Срок', self::describeTerm(...)),
                    self::text('home', 'На главной', static fn (Promo $record): string => $record->show_on_home ? 'Да' : 'Нет'),
                ]),
        ];
    }

    /**
     * @param  callable(Promo): (string|null)  $state
     */
    private static function text(string $name, string $label, callable $state): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->state(static fn (Promo $record): ?string => $state($record))
            ->hidden(static fn (Promo $record): bool => blank($state($record)));
    }

    private static function describeAddress(Address $address): string
    {
        return implode(', ', array_filter([
            $address->name,
            implode(' ', $address->openHoursList() ?? []),
            (string) $address->phone,
            (string) $address->phone_secondary,
        ], filled(...)));
    }

    private static function describeDelivery(Promo $record): ?string
    {
        $minimum = $record->free_delivery_from;

        return match (true) {
            ! $record->free_delivery => null,
            $minimum === null || $minimum->toCents() === 0 => 'Бесплатная',
            default => "Бесплатная от {$minimum->toDisplayValue()}",
        };
    }

    private static function describeTerm(Promo $record): ?string
    {
        if ($record->started_at !== null) {
            return PromoTerm::describe($record);
        }

        $days = $record->placementDays();

        return $days === null ? null : trans_choice('{1} :count день|[2,4] :count дня|[5,*] :count дней', $days) . ' после одобрения';
    }
}
