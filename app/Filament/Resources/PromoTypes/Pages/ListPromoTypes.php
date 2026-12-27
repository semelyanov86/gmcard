<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoTypes\Pages;

use App\Filament\Resources\PromoTypes\PromoTypeResource;
use App\Filament\Components\Actions\LastPlaceCreateAction;
use App\Models\PromoType;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListPromoTypes extends ListRecords
{
    protected static string $resource = PromoTypeResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            LastPlaceCreateAction::make(PromoType::class),
        ];
    }
}
