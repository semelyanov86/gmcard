<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPromoCodes\Pages;

use App\Filament\Resources\TariffPromoCodes\TariffPromoCodeResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateTariffPromoCode extends CreateRecord
{
    protected static string $resource = TariffPromoCodeResource::class;

    #[Override]
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
