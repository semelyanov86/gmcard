<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffPlans\Pages;

use App\Filament\Components\Actions\RecordDeleteAction;
use App\Filament\Resources\TariffPlans\TariffPlanResource;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditTariffPlan extends EditRecord
{
    protected static string $resource = TariffPlanResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            RecordDeleteAction::make(),
        ];
    }

    #[Override]
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    #[Override]
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Тарифный план успешно обновлен';
    }
}
