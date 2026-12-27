<?php

declare(strict_types=1);

namespace App\Data;

use App\Actions\Promo\LoadPromoTypesAction;
use App\Enums\PromoTypeField;
use App\Models\Address;
use App\Models\Promo;
use App\Models\PromoPhoto;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;

final class PromoShowData extends Data
{
    /**
     * @param  int|null  $id  Null in the preview of a new promo
     * @param array<int, array{
     *     id: int|null,
     *     name: string,
     *     openHours: ?array<string, string>,
     *     phone: ?string,
     *     phoneSecondary: ?string,
     *     website: ?string
     * }> $addresses
     * @param  array<int, string>  $photos
     * @param  array<string, list<string>>  $socialLinks  Links by the ids of config/promo.php
     * @param  string|null  $siteUrl  Where the buttons lead, null when the owner did not enter a site
     * @param  int|null  $placementDays  Ordered days while the end is not known, because the promo is not published yet
     * @param  bool  $offersPromoCode  The type has a promo code, even if the owner did not enter it
     * @param  bool  $isCompleted  The page is an archive: it has neither a promo code nor an action button
     */
    public function __construct(
        public ?int $id,
        public string $name,
        public string $description,
        public ?string $availableTill,
        public ?int $placementDays,
        public ?string $img,
        public array $photos,
        public ?string $promoTypeIcon,
        public ?string $promoTypeCode,
        public ?string $simpleActionButtonTitle,
        public ?string $extraConditions,
        public ?int $salesOrderFrom,
        public ?bool $hasFreeDeliveryBadge,
        public array $socialLinks,
        public ?string $siteUrl,
        public array $addresses,
        public bool $offersPromoCode,
        public ?string $promoCode,
        public ?string $schedule,
        public bool $isCompleted,
    ) {}

    public static function fromPromo(Promo $promo): self
    {
        $promo->loadMissing(['photos:id,promo_id,path,sort_order', 'simpleActionButton:id,title']);
        LoadPromoTypesAction::run(new Collection([$promo]));
        $isCompleted = $promo->isPlacementOver();
        $offersPromoCode = $promo->hasField(PromoTypeField::PROMO_CODE);

        return new self(
            id: $promo->id,
            name: $promo->name,
            description: $promo->description,
            // The end means nothing without a start.
            availableTill: $promo->started_at === null ? null : $promo->available_till?->toIso8601String(),
            placementDays: $promo->started_at === null ? $promo->placementDays() : null,
            img: $promo->img,
            photos: $promo->photos->map(static fn (PromoPhoto $photo): string => $photo->path)->values()->all(),
            promoTypeIcon: $promo->promoType?->icon,
            promoTypeCode: $promo->promoType?->code,
            simpleActionButtonTitle: ! $isCompleted && $promo->hasField(PromoTypeField::ACTION_BUTTON)
                ? $promo->simpleActionButton?->title
                : null,
            extraConditions: $promo->extra_conditions,
            salesOrderFrom: $promo->sales_order_from?->toWholeRoubles(),
            hasFreeDeliveryBadge: $promo->hasField(PromoTypeField::FREE_DELIVERY) && $promo->free_delivery,
            socialLinks: $promo->socialLinks(),
            siteUrl: $promo->siteUrl(),
            addresses: $promo->addresses->map(self::mapAddress(...))->values()->all(),
            offersPromoCode: $offersPromoCode,
            promoCode: $offersPromoCode && ! $isCompleted ? $promo->code : null,
            schedule: $promo->schedule()->toDisplayValue(),
            isCompleted: $isCompleted,
        );
    }

    /**
     * @return array{
     *     id: int|null,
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
