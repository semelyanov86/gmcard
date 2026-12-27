<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Promo;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Override;

class EndingPromosWidget extends TableWidget
{
    private const int DAYS = 7;

    protected static ?int $sort = 70;

    #[Override]
    public static function canView(): bool
    {
        return PromoResource::canAccess();
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->heading('Закончатся в ближайшие ' . self::DAYS . ' дней')
            ->query(Promo::query()
                ->with('user')
                ->active()
                ->where('available_till', '<=', now()->addDays(self::DAYS)))
            ->defaultSort('available_till')
            ->paginated([5])
            ->columns([
                TextColumn::make('name')
                    ->label('Акция')
                    ->description(static fn (Promo $record): string => UserResource::getRecordTitle($record->user))
                    ->wrap(),
                TextColumn::make('available_till')
                    ->label('Действует до')
                    ->dateTime()
                    ->description(static fn (Promo $record): ?string => $record->available_till?->diffForHumans()),
            ])
            ->recordUrl(static fn (Promo $record): string => PromoResource::getUrl('edit', ['record' => $record]))
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('Ничего не заканчивается')
            ->emptyStateDescription('У действующих акций впереди больше времени.');
    }
}
