<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Organisations\OrganisationResource;

class OrganisationsRelationManager extends UserRecordsRelationManager
{
    protected static string $relationship = 'organisations';

    protected static ?string $relatedResource = OrganisationResource::class;

    protected static ?string $title = 'Организации';
}
