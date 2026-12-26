<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffRequests;

use App\Enums\TariffRequestStatus;
use App\Filament\Resources\TariffRequests\Pages\ListTariffRequests;
use App\Filament\Resources\TariffRequests\Tables\TariffRequestsTable;
use App\Models\TariffRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class TariffRequestResource extends Resource
{
    protected static ?string $model = TariffRequest::class;

    protected static ?string $navigationLabel = 'Заявки на тариф';

    protected static ?string $modelLabel = 'заявка на тариф';

    protected static ?string $pluralModelLabel = 'заявки на тариф';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|Htmlable|null $navigationBadgeTooltip = 'Ждут решения';

    #[Override]
    public static function table(Table $table): Table
    {
        return TariffRequestsTable::configure($table);
    }

    #[Override]
    public static function getNavigationBadge(): ?string
    {
        $pending = TariffRequest::isTableReady()
            ? TariffRequest::query()->where('status', TariffRequestStatus::PENDING)->count()
            : 0;

        return $pending === 0 ? null : (string) $pending;
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListTariffRequests::route('/'),
        ];
    }
}
