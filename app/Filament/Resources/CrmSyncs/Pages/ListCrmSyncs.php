<?php

declare(strict_types=1);

namespace App\Filament\Resources\CrmSyncs\Pages;

use App\Filament\Resources\CrmSyncs\CrmSyncResource;
use Filament\Resources\Pages\ListRecords;

class ListCrmSyncs extends ListRecords
{
    protected static string $resource = CrmSyncResource::class;
}
