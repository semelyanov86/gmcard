<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\CrmSyncStatus;
use App\Enums\Promo\PromoState;
use App\Enums\TariffRequestStatus;
use App\Filament\Resources\CrmSyncs\CrmSyncResource;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\TariffRequests\TariffRequestResource;
use App\Models\CrmSync;
use App\Models\Promo;
use App\Models\TariffRequest;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Override;

/**
 * What waits for a decision. Every card opens the list with exactly these records.
 */
class AttentionWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Требует внимания';

    protected ?string $pollingInterval = null;

    #[Override]
    public static function canView(): bool
    {
        return PromoResource::canAccess() || TariffRequestResource::canAccess() || CrmSyncResource::canAccess();
    }

    #[Override]
    protected function getStats(): array
    {
        $stats = [];

        if (PromoResource::canAccess()) {
            $stats[] = $this->createStat(
                'Акции на модерации',
                Promo::query()->pending()->count(),
                'Ждут решения модератора',
                'warning',
                PromoResource::getUrl('index', ['tab' => PromoState::MODERATION->value]),
            );
        }

        if (TariffRequestResource::canAccess()) {
            $stats[] = $this->createStat(
                'Заявки на тариф',
                TariffRequest::query()->where('status', TariffRequestStatus::PENDING)->count(),
                'Ждут подключения или отказа',
                'warning',
                TariffRequestResource::getUrl('index', ['tab' => TariffRequestStatus::PENDING->value]),
            );
        }

        if (CrmSyncResource::canAccess()) {
            $stats[] = $this->createStat(
                'Ошибки отправки в CRM',
                CrmSync::query()->where('status', CrmSyncStatus::FAILED)->count(),
                'Сами не повторятся',
                'danger',
                CrmSyncResource::getUrl('index', ['filters' => ['status' => ['value' => CrmSyncStatus::FAILED->value]]]),
            );
        }

        return $stats;
    }

    private function createStat(string $label, int $count, string $reason, string $color, string $url): Stat
    {
        return Stat::make($label, $count)
            ->description($count === 0 ? 'Всё разобрано' : $reason)
            ->descriptionIcon($count === 0 ? Heroicon::CheckCircle : Heroicon::ExclamationCircle)
            ->color($count === 0 ? 'gray' : $color)
            ->url($url);
    }
}
