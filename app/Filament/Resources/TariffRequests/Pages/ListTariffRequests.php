<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffRequests\Pages;

use App\Filament\Resources\TariffRequests\TariffRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListTariffRequests extends ListRecords
{
    protected static string $resource = TariffRequestResource::class;
}
