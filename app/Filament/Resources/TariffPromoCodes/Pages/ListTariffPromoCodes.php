<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPromoCodes\Pages;

use App\Filament\Resources\TariffPromoCodes\TariffPromoCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListTariffPromoCodes extends ListRecords
{
    protected static string $resource = TariffPromoCodeResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Создать промокод'),
        ];
    }
}
