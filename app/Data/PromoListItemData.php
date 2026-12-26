<?php

declare(strict_types=1);

namespace App\Data;

use App\Actions\Promo\LoadPromoTypesAction;
use App\Models\Promo;
use App\Services\Content\RichText;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;

final class PromoListItemData extends Data
{
    /**
     * @param  string  $description  Text without formatting
     * @param  string  $status  See App\Enums\Promo\PromoState
     * @param  string|null  $availableTill  End of the placement, null until it has a start
     * @param  string|null  $restartNote  Why the promo was not started again by itself
     * @param  int  $revision  Version for the decision of a moderator
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $description,
        public ?string $img,
        public string $status,
        public ?int $salesOrderFrom,
        public ?string $extraConditions,
        public ?string $type,
        public ?string $discount,
        public ?int $promoTypeId,
        public ?string $promoTypeIcon,
        public ?string $startedAt,
        public ?string $availableTill,
        public int $revision,
        public ?string $code,
        public ?string $rejectionReason = null,
        public ?string $rejectionMessage = null,
        public ?string $restartNote = null,
        /** @var list<string>|null */
        public ?array $photos = null,
    ) {}

    /**
     * Builds the whole list at once, so the number of queries does not depend on its length.
     *
     * @param  Collection<int, Promo>  $promos
     * @return list<self>
     */
    public static function fromPromos(Collection $promos): array
    {
        LoadPromoTypesAction::run($promos);
        $promos->loadMissing('photos');

        return array_values(array_map(self::fromPromo(...), $promos->all()));
    }

    private static function fromPromo(Promo $promo): self
    {
        /** @var list<string> $photoPaths */
        $photoPaths = $promo->photos
            ->pluck('path')
            ->filter()
            ->values()
            ->all();

        /** @var list<string>|null $photos */
        $photos = $photoPaths === [] ? null : $photoPaths;

        $iconPath = $promo->promoType?->icon;
        $promoTypeIcon = $iconPath !== null ? '/storage/' . mb_ltrim($iconPath, '/') : null;

        return new self(
            id: $promo->id,
            name: $promo->name,
            description: resolve(RichText::class)->toPlainText($promo->description),
            img: $promo->img,
            status: $promo->state()->value,
            salesOrderFrom: $promo->sales_order_from ? (int) round($promo->sales_order_from->toFloat()) : null,
            extraConditions: $promo->extra_conditions,
            type: $promo->typeName(),
            discount: $promo->discount,
            promoTypeId: $promo->promoType?->id,
            promoTypeIcon: $promoTypeIcon,
            startedAt: $promo->started_at?->toIso8601String(),
            availableTill: $promo->started_at === null ? null : $promo->available_till?->toIso8601String(),
            revision: $promo->moderationRevision(),
            code: $promo->code,
            rejectionReason: $promo->rejection_reason,
            rejectionMessage: $promo->rejection_message,
            restartNote: $promo->restartSkipReason()?->message(),
            photos: $photos,
        );
    }
}
