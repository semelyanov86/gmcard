<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffRequests\Pages;

use App\Enums\TariffRequestStatus;
use App\Filament\Resources\TariffRequests\TariffRequestResource;
use App\Models\TariffRequest;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ListTariffRequests extends ListRecords
{
    protected static string $resource = TariffRequestResource::class;

    #[Override]
    public function getTabs(): array
    {
        $tabs = [];

        foreach (TariffRequestStatus::cases() as $status) {
            $count = TariffRequest::query()->where('status', $status)->count();
            $tabs[$status->value] = Tab::make($status->pluralLabel())
                ->badge($count)
                ->badgeColor($count === 0 ? 'gray' : $status->color())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('status', $status));
        }

        return [...$tabs, 'all' => Tab::make('Все')];
    }

    #[Override]
    public function getDefaultActiveTab(): string
    {
        return TariffRequestStatus::PENDING->value;
    }
}
