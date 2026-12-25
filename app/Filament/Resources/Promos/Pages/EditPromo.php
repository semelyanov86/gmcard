<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Pages;

use App\Actions\Promo\LoadPromoTypesAction;
use App\Enums\PromoTypeField;
use App\Filament\Resources\Promos\PromoResource;
use App\Models\Promo;
use App\Models\PromoType;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Override;

class EditPromo extends EditRecord
{
    protected static string $resource = PromoResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $schedule = $this->getPromo()->schedule();

        return [
            ...$data,
            'promo_type_id' => $this->getStoredTypeId(),
            'daily_start_time' => $schedule->start,
            'daily_end_time' => $schedule->end,
        ];
    }

    /**
     * @param  array{promo_type_id: int|string, daily_start_time: string|null, daily_end_time: string|null, ...}  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $type = PromoType::query()->findOrFail($data['promo_type_id']);

        return [
            ...Arr::except($data, ['daily_start_time', 'daily_end_time']),
            'type' => $type->systemType(),
            ...$this->getDiscountChanges($type),
            ...$this->getPromo()->schedule()->hourChanges($data['daily_start_time'], $data['daily_end_time']),
        ];
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * The form hides the discount of a type that has none, so a change to such a type clears it.
     *
     * @return array<string, null>
     */
    private function getDiscountChanges(PromoType $type): array
    {
        $hasDiscount = $type->hasField(PromoTypeField::DISCOUNT) || $type->hasField(PromoTypeField::CASHBACK);

        return $hasDiscount || $type->id === $this->getStoredTypeId()
            ? []
            : ['discount' => null, 'discount_amount' => null, 'discount_currency' => null];
    }

    private function getStoredTypeId(): ?int
    {
        $promo = $this->getPromo();
        LoadPromoTypesAction::run(new Collection([$promo]));

        return $promo->promoType?->id;
    }

    private function getPromo(): Promo
    {
        $promo = $this->getRecord();
        assert($promo instanceof Promo);

        return $promo;
    }
}
