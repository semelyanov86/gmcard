<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoTypeData;
use App\Enums\PromoTypeSizeEnum;
use App\Models\PromoType;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static PromoTypeData[] run(?int $currentId = null)
 */
final readonly class GetPromoTypesAction
{
    use AsAction;

    /**
     * @param  int|null  $currentId  Type of the edited promo, it is listed even when it is switched off
     * @return PromoTypeData[]
     */
    public function handle(?int $currentId = null): array
    {
        $types = PromoType::query()
            ->available($currentId)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (PromoType $type) => new PromoTypeData(
                id: $type->id,
                code: $type->code,
                title: $type->name,
                description: $type->description ?? '',
                size: $type->systemType()?->size() ?? PromoTypeSizeEnum::SMALL,
                fields: $type->fields(),
                icon: $type->icon,
            ))
            ->all();

        /** @var PromoTypeData[] $types */
        return $types;
    }
}
