<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffRequests;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Enums\TariffRequestStatus;
use App\Filament\Resources\TariffRequests\Pages\ListTariffRequests;
use App\Filament\Resources\TariffRequests\Tables\TariffRequestsTable;
use App\Models\TariffRequest;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class TariffRequestResource extends PanelResource
{
    protected static ?string $model = TariffRequest::class;

    protected static ?string $modelLabel = 'заявку на тариф';

    protected static ?string $pluralModelLabel = 'Заявки на тариф';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::FINANCES;

    protected static ?int $navigationSort = 10;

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
