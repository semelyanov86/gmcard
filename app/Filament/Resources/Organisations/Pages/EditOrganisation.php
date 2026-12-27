<?php

declare(strict_types=1);

namespace App\Filament\Resources\Organisations\Pages;

use App\Filament\Components\Actions\RecordDeleteAction;
use App\Filament\Resources\Organisations\OrganisationResource;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditOrganisation extends EditRecord
{
    protected static string $resource = OrganisationResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            RecordDeleteAction::make(),
        ];
    }
}
