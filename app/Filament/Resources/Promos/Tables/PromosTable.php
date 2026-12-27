<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Tables;

use App\Actions\Promo\DeletePromoAction;
use App\Filament\Components\Actions\PromoApproveAction;
use App\Filament\Components\Actions\PromoRejectAction;
use App\Filament\Components\DaysAvailabilityColumn;
use App\Filament\Components\Filters\PeriodFilter;
use App\Filament\Components\Money;
use App\Filament\Components\SmmLinksColumn;
use App\Filament\Components\UserSelect;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Filament\Resources\Promos\Schemas\PromoTerm;
use App\Filament\Resources\Users\UserResource;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\Models\PromoType;
use Carbon\CarbonImmutable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class PromosTable
{
    private const int COVER_SIZE = 48;

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['user', 'promoType', 'photos']))
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('cover')
                    ->label('')
                    ->state(static function (Promo $record): ?string {
                        $path = $record->coverPath();

                        return $path === null ? null : PromoPhoto::url($path);
                    })
                    ->checkFileExistence(false)
                    ->imageSize(self::COVER_SIZE)
                    ->square(),
                TextColumn::make('name')
                    ->label('Название')
                    ->description(static fn (Promo $record): string => UserResource::getRecordTitle($record->user))
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('promoType.name')
                    ->label('Тип')
                    ->wrap()
                    ->default(static fn (Promo $record): ?string => $record->typeName()),
                // The state depends on the dates too, so there is no column to sort it by. The tabs separate the states.
                TextColumn::make('state')
                    ->label('Статус')
                    ->state(static fn (Promo $record): string => $record->state()->label())
                    ->badge()
                    ->color(static fn (Promo $record): string => $record->state()->color())
                    ->visible(static fn (mixed $livewire): bool => ! $livewire instanceof ListPromos || $livewire->activeTab === 'all'),
                TextColumn::make('available_till')
                    ->label('Срок действия')
                    ->state(static fn (Promo $record): ?string => PromoTerm::describeEnd($record))
                    ->description(static fn (Promo $record): ?string => PromoTerm::describeStart($record))
                    ->placeholder('не начата')
                    ->sortable(),
                IconColumn::make('show_on_home')
                    ->label('На главной')
                    ->boolean()
                    ->falseIcon(Heroicon::Minus)
                    ->falseColor('gray')
                    ->sortable(),
                ...array_map(static fn (Column $column): Column => $column->toggleable(isToggledHiddenByDefault: true), self::additionalColumns()),
            ])
            ->filters([
                SelectFilter::make('promo_type_id')
                    ->label('Тип')
                    ->options(static fn (): array => PromoType::query()->pluck('name', 'id')->all())
                    ->query(self::keepType(...)),
                UserSelect::filter()
                    ->label('Владелец'),
                SelectFilter::make('organisation_id')
                    ->label('Организация')
                    ->relationship('organisation', 'name')
                    ->searchable(),
                TernaryFilter::make('show_on_home')
                    ->label('На главной'),
                PeriodFilter::using('term', 'Действует', static function (Builder $query, ?CarbonImmutable $from, ?CarbonImmutable $to): void {
                    $query
                        ->when($from ?? $to, static fn (Builder $query) => $query->whereNotNull('started_at'))
                        ->when($from, static fn (Builder $query) => $query->where('available_till', '>', $from))
                        ->when($to, static fn (Builder $query) => $query->where('started_at', '<', $to));
                }),
            ])
            ->recordActions([
                PromoApproveAction::make(),
                PromoRejectAction::make(),
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Изменить'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->using(static function (Collection $records): void {
                            foreach ($records as $promo) {
                                assert($promo instanceof Promo);
                                DeletePromoAction::run($promo);
                            }
                        }),
                ]),
            ]);
    }

    /**
     * @return list<Column>
     */
    private static function additionalColumns(): array
    {
        return [
            TextColumn::make('id')
                ->label('ID')
                ->sortable(),
            TextColumn::make('organisation.name')
                ->label('Организация')
                ->searchable(),
            TextColumn::make('discount')
                ->label('Скидка'),
            TextColumn::make('code')
                ->label('Промокод')
                ->searchable(),
            Money::column('amount')
                ->label('Сумма'),
            Money::column('sales_order_from')
                ->label('Минимальная сумма заказа'),
            IconColumn::make('free_delivery')
                ->label('Бесплатная доставка')
                ->boolean()
                ->sortable(),
            Money::column('free_delivery_from')
                ->label('Бесплатная доставка от'),
            DaysAvailabilityColumn::make()
                ->label('Дни доступности'),
            TextColumn::make('daily_start_time')
                ->label('Часы действия')
                ->state(static fn (Promo $record): ?string => $record->schedule()->hoursToDisplayValue()),
            TextColumn::make('availabe_from')
                ->label('Дата начала доступности')
                ->date()
                ->sortable(),
            TextColumn::make('started_at')
                ->label('Начата')
                ->dateTime()
                ->sortable(),
            TextColumn::make('raise_on_top_hours')
                ->label('Поднимать, часов')
                ->numeric()
                ->sortable(),
            TextColumn::make('restart_after_finish_days')
                ->label('Перезапуск, дней')
                ->numeric()
                ->sortable(),
            TextColumn::make('approved_at')
                ->label('Одобрена')
                ->dateTime()
                ->sortable(),
            TextColumn::make('approving_notes')
                ->label('Заметка об одобрении')
                ->wrap(),
            TextColumn::make('video_link')
                ->label('Ссылка на видео'),
            SmmLinksColumn::make('smm_links')
                ->label('Ссылки на соцсети'),
            TextColumn::make('advCampaign.name')
                ->label('Рекламная кампания'),
            TextColumn::make('crmid')
                ->label('ID в CRM')
                ->searchable(),
            TextColumn::make('created_at')
                ->label('Создана')
                ->dateTime()
                ->sortable(),
        ];
    }

    /**
     * A promo of the previous release may have only the name of its type, the scope of the site finds it too.
     *
     * @param  Builder<Promo>  $query
     * @param  array<string, mixed>  $data
     */
    private static function keepType(Builder $query, array $data): void
    {
        $typeId = $data['value'] ?? null;

        if (is_numeric($typeId)) {
            $query->ofType((int) $typeId);
        }
    }
}
