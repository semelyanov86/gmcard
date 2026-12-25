<?php

declare(strict_types=1);

namespace App\Data;

use App\Actions\Promo\LoadPromoTypesAction;
use App\Enums\Promo\PromoState;
use App\Enums\PromoTypeField;
use App\Models\Address;
use App\Models\Promo;
use Illuminate\Database\Eloquent\Collection;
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
     * @param  bool  $isCompleted  The page is an archive: it has neither a promo code nor an action button
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $description,
        public ?string $availableTill,
        public ?string $img,
        public array $photos,
        public ?string $promoTypeIcon,
        public ?string $promoTypeCode,
        public ?string $simpleActionButtonTitle,
        public ?string $extraConditions,
        public ?int $salesOrderFrom,
        public ?bool $hasFreeDeliveryBadge,
        public ?array $socialLinks,
        public array $addresses,
        public ?string $promoCode,
        public ?string $schedule,
        public bool $isCompleted,
    ) {}

    public static function fromPromo(Promo $promo): self
    {
        $promo->loadMissing(['photos:id,promo_id,path,sort_order', 'simpleActionButton:id,title']);
        LoadPromoTypesAction::run(new Collection([$promo]));
        $salesOrderFrom = $promo->sales_order_from;
        $isCompleted = $promo->state() === PromoState::COMPLETED;

        return new self(
            id: $promo->id,
            name: $promo->name,
            description: $promo->description,
            availableTill: $promo->available_till?->toIso8601String(),
            img: $promo->img,
            photos: $promo->photos()->pluck('path')->map(
                static fn (mixed $path): string => is_scalar($path) ? (string) $path : '',
            )->values()->all(),
            promoTypeIcon: $promo->promoType?->icon,
            promoTypeCode: $promo->promoType?->code,
            simpleActionButtonTitle: ! $isCompleted && $promo->systemType()?->hasField(PromoTypeField::ACTION_BUTTON)
                ? $promo->simpleActionButton?->title
                : null,
            extraConditions: $promo->extra_conditions,
            salesOrderFrom: $salesOrderFrom !== null ? (int) round($salesOrderFrom->toFloat()) : null,
            hasFreeDeliveryBadge: (bool) $promo->free_delivery,
            socialLinks: $promo->smm_links,
            addresses: $promo->addresses->map(self::mapAddress(...))->values()->all(),
            promoCode: $isCompleted ? null : $promo->code,
            schedule: $promo->schedule()->toDisplayValue(),
            isCompleted: $isCompleted,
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
