<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmSyncs;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Enums\CrmSyncStatus;
use App\Filament\Resources\CrmSyncs\Pages\ListCrmSyncs;
use App\Filament\Resources\CrmSyncs\Tables\CrmSyncsTable;
use App\Models\CrmSync;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class CrmSyncResource extends PanelResource
{
    protected static ?string $model = CrmSync::class;

    protected static ?string $modelLabel = 'отправку в CRM';

    protected static ?string $pluralModelLabel = 'Отправки в CRM';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::SYSTEM;

    protected static ?int $navigationSort = 10;

    protected static string|Htmlable|null $navigationBadgeTooltip = 'Закончились ошибкой';

    #[Override]
    public static function table(Table $table): Table
    {
        return CrmSyncsTable::configure($table);
    }

    #[Override]
    public static function getNavigationBadge(): ?string
    {
        $failed = CrmSync::isTableReady()
            ? CrmSync::query()->where('status', CrmSyncStatus::FAILED)->count()
            : 0;

        return $failed === 0 ? null : (string) $failed;
    }

    #[Override]
    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListCrmSyncs::route('/'),
        ];
    }
}
