<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\TariffRequestStatus;
use App\Filament\Resources\TariffRequests\TariffRequestResource;
use App\Models\TariffRequest;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Override;

class LatestTariffRequestsWidget extends TableWidget
{
    private const int LIMIT = 5;

    protected static ?int $sort = 60;

    #[Override]
    public static function canView(): bool
    {
        return TariffRequestResource::canAccess();
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->heading('Последние заявки на тариф')
            ->query(TariffRequest::query()->with('user')->latest('id')->limit(self::LIMIT))
            ->paginated(false)
            ->columns([
                TextColumn::make('user.name')
                    ->label('Пользователь')
                    ->description(static fn (TariffRequest $record): ?string => $record->user?->email),
                TextColumn::make('plan_name')
                    ->label('Нужен тариф')
                    ->description(static fn (TariffRequest $record): string => $record->created_at->diffForHumans()),
                TextColumn::make('status')
                    ->label('Состояние')
                    ->badge()
                    ->formatStateUsing(static fn (TariffRequestStatus $state): string => $state->label())
                    ->color(static fn (TariffRequestStatus $state): string => $state->color()),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('Все заявки')
                    ->link()
                    ->url(TariffRequestResource::getUrl('index', ['tab' => 'all'])),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInboxArrowDown)
            ->emptyStateHeading('Заявок пока нет')
            ->emptyStateDescription('Здесь появятся новые заявки пользователей.');
    }
}
