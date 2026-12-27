<?php

declare(strict_types=1);

namespace App\Filament\Resources\Addresses\Pages;

use App\Filament\Components\Actions\RecordDeleteAction;
use App\Filament\Resources\Addresses\AddressResource;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditAddress extends EditRecord
{
    protected static string $resource = AddressResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            RecordDeleteAction::make(),
        ];
    }
}
