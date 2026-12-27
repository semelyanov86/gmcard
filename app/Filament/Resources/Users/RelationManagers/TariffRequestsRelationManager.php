<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\TariffRequests\TariffRequestResource;

class TariffRequestsRelationManager extends UserRecordsRelationManager
{
    protected static string $relationship = 'tariffRequests';

    protected static ?string $relatedResource = TariffRequestResource::class;

    protected static ?string $title = 'Заявки на тариф';
}
