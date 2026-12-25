<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Address;
use App\Models\Promo;
use App\Models\PromoType;
use Spatie\LaravelData\Data;

final class PromoShowData extends Data
{
    /**
     * @param array<int, array{
     *     id: int,
     *     name: string,
     *     openHours: ?array<string, string>,
     *     phone: ?string,
     *     phoneSecondary: ?string,
     *     website: ?string
     * }> $addresses
     * @param  array<int, string>  $photos
     * @param  array<string, mixed>|null  $socialLinks
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $description,
        public ?string $availableTill,
        public ?string $img,
        public array $photos,
        public ?string $promoTypeIcon,
        public ?int $promoTypeId,
        public ?string $simpleActionButtonTitle,
        public ?string $extraConditions,
        public ?int $salesOrderFrom,
        public ?bool $hasFreeDeliveryBadge,
        public ?array $socialLinks,
        public array $addresses,
        public ?string $promoCode,
        public ?string $schedule,
    ) {}

    public static function fromPromo(Promo $promo): self
    {
        $promo->loadMissing(['photos:id,promo_id,path,sort_order', 'simpleActionButton:id,title']);
        $resolvedPromoType = $promo->promoType ?? PromoType::where('name', $promo->type->value)->first();
        $salesOrderFrom = $promo->sales_order_from;

        return new self(
            id: $promo->id,
            name: $promo->name,
            description: $promo->description,
            availableTill: $promo->available_till?->toIso8601String(),
            img: $promo->img,
            photos: $promo->photos()->pluck('path')->map(
                static fn (mixed $path): string => is_scalar($path) ? (string) $path : '',
            )->values()->all(),
            promoTypeIcon: $resolvedPromoType?->icon,
            promoTypeId: $promo->promo_type_id,
            simpleActionButtonTitle: $promo->simpleActionButton?->title,
            extraConditions: $promo->extra_conditions,
            salesOrderFrom: $salesOrderFrom !== null ? (int) round($salesOrderFrom->toFloat()) : null,
            hasFreeDeliveryBadge: (bool) $promo->free_delivery,
            socialLinks: $promo->smm_links,
            addresses: $promo->addresses->map(self::mapAddress(...))->values()->all(),
            promoCode: $promo->code,
            schedule: $promo->schedule()->toDisplayValue(),
        );
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     openHours: ?array<string, string>,
     *     phone: ?string,
     *     phoneSecondary: ?string,
     *     website: ?string
     * }
     */
    private static function mapAddress(Address $address): array
    {
        return [
            'id' => $address->id,
            'name' => $address->name,
            'openHours' => $address->openHoursList(),
            'phone' => $address->phone ? (string) $address->phone : null,
            'phoneSecondary' => $address->phone_secondary ? (string) $address->phone_secondary : null,
            'website' => $address->website,
        ];
    }
}
