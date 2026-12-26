<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPromoCodes\Pages;

use App\Filament\Resources\TariffPromoCodes\TariffPromoCodeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditTariffPromoCode extends EditRecord
{
    protected static string $resource = TariffPromoCodeResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription('Отправленные заявки сохранят скидку. Чтобы код перестал приниматься, его достаточно выключить.'),
        ];
    }

    #[Override]
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
