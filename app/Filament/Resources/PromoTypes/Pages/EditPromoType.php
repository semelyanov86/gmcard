<?php

declare(strict_types=1);

namespace App\Filament\Resources\PromoTypes\Pages;

use App\Filament\Resources\PromoTypes\PromoTypeResource;
use App\Models\PromoType;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditPromoType extends EditRecord
{
    protected static string $resource = PromoTypeResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(static fn (PromoType $record): bool => $record->isSystem()),
        ];
    }
}
