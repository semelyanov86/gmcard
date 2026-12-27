<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Pages;

use App\Actions\Promo\SavePromoInPanelAction;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\Promos\Schemas\PromoForm;
use App\Models\Promo;
use App\Models\PromoType;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Override;

class CreatePromo extends CreateRecord
{
    protected static string $resource = PromoResource::class;

    /**
     * @param  array{promo_type_id: int|string, discount?: string|null, daily_start_time: string|null, daily_end_time: string|null, placement_days: int|null, ...}  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Empty days are left to the default of the column, which does not exist yet during a deploy.
        if ($data['placement_days'] === null) {
            unset($data['placement_days']);
        }

        return [
            ...Arr::except($data, ['daily_start_time', 'daily_end_time']),
            ...PromoForm::getDiscountColumns($data),
            'type' => PromoType::query()->findOrFail($data['promo_type_id'])->systemType(),
            ...(new Promo())->schedule()->hourChanges($data['daily_start_time'], $data['daily_end_time']),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordCreation(array $data): Promo
    {
        return SavePromoInPanelAction::run(new Promo(), $data);
    }
}
