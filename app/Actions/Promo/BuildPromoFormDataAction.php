<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoAddressData;
use App\Data\PromoFormData;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\PromoTypeField;
use App\Models\Address;
use App\Models\Category;
use App\Models\City;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\ValueObjects\PromoDiscountValueObject;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static PromoFormData run(Promo $promo)
 */
final readonly class BuildPromoFormDataAction
{
    use AsAction;

    public function handle(Promo $promo): PromoFormData
    {
        $promo->loadMissing([
            'categories:id',
            'cities:id',
            'addresses',
            'photos',
        ]);

        LoadPromoTypesAction::run(new EloquentCollection([$promo]));

        $discount = PromoDiscountValueObject::fromStored($promo->discount)?->toForm();
        $isCashback = $promo->systemType()?->hasField(PromoTypeField::CASHBACK) ?? false;

        return new PromoFormData(
            id: $promo->id,
            promoTypeId: $promo->promoType?->id,
            title: $promo->name,
            description: $promo->description ?? '',
            conditions: $promo->extra_conditions,
            discount: $isCashback ? null : $discount,
            cashback: $isCashback ? $discount : null,
            categoryIds: $promo->categories->map(static fn (Category $category): string => (string) $category->id)->values()->all(),
            cityIds: $promo->cities->map(static fn (City $city): int => $city->id)->values()->all(),
            addresses: $this->transformAddresses($promo->addresses),
            schedule: $promo->schedule()->toForm(),
            socialLinks: $this->normalizeSocialLinks($promo->smm_links),
            promoCode: $promo->code,
            minimumOrderAmount: $promo->sales_order_from?->toWholeRoubles(),
            freeDelivery: (bool) $promo->free_delivery,
            freeDeliveryFrom: $promo->free_delivery_from?->toWholeRoubles(),
            durationDays: $promo->placementDaysForForm(),
            placementIsFixed: $promo->hasFixedPlacement(),
            placementHint: $this->getPlacementHint($promo),
            showInBanner: (bool) $promo->show_on_home,
            youtubeUrl: $promo->video_link,
            gallery: $promo->galleryPhotos()
                ->map(static fn (PromoPhoto $photo): array => ['id' => $photo->formId(), 'path' => $photo->path])
                ->values()
                ->all(),
            useBonusBalance: $promo->reservedPlacement()->uses_bonuses ?? false,
            isDraft: $promo->moderation_status === PromoModerationStatus::DRAFT,
            agreeToTerms: true,
            filterCity: '',
            simpleActionButtonId: $promo->simple_action_button_id,
        );
    }

    /**
     * @param  Collection<int, Address>  $addresses
     * @return array<int, array<string, mixed>>
     */
    private function transformAddresses(Collection $addresses): array
    {
        return $addresses->map(
            static fn (Address $address): array => PromoAddressData::fromAddress($address)->toArray()
        )->values()->all();
    }

    /**
     * Old promos keep one link of a network as a text, newer ones keep a list.
     *
     * @return array<string, list<string>>
     */
    private function normalizeSocialLinks(mixed $value): array
    {
        $normalized = [];

        foreach (is_array($value) ? $value : [] as $network => $links) {
            if (is_string($network) && (is_string($links) || is_array($links))) {
                $trimmed = array_map(mb_trim(...), array_filter(Arr::wrap($links), is_string(...)));
                $normalized[$network] = array_values(array_filter($trimmed, static fn (string $link): bool => $link !== ''));
            }
        }

        return $normalized;
    }

    private function getPlacementHint(Promo $promo): ?string
    {
        $key = match (true) {
            $promo->isPlacementOver() => 'new_placement',
            $promo->started_at !== null => 'started',
            $promo->hasFixedPlacement() => 'paid',
            default => null,
        };

        return $key === null ? null : trans()->string("promo.placement_days.{$key}");
    }
}
