<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Promos\Concerns\RemembersShownPromo;
use App\Filament\Resources\Promos\PromoResource;

class PromosRelationManager extends UserRecordsRelationManager
{
    use RemembersShownPromo;

    protected static string $relationship = 'promos';

    protected static ?string $relatedResource = PromoResource::class;

    protected static ?string $title = 'Акции';
}
