<?php

declare(strict_types=1);

namespace App\Data;

use App\Actions\Promo\LoadPromoCardsAction;
use App\Models\Promo;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;

/**
 * A promo in the public lists. Everything else is shown on its own page.
 */
final class PromoCardData extends Data
{
    /** What the card reads from the table of promos. */
    public const array COLUMNS = ['id', 'name', 'img', 'type', 'promo_type_id'];

    public function __construct(
        public int $id,
        public string $name,
        public ?string $img,
        public ?string $type,
        public ?string $promoTypeIcon,
    ) {}

    /**
     * Builds the whole list at once, so the number of queries does not depend on its length.
     *
     * @param  Collection<int, Promo>  $promos
     * @return list<self>
     */
    public static function fromPromos(Collection $promos): array
    {
        LoadPromoCardsAction::run($promos);

        return array_values(array_map(static fn (Promo $promo): self => new self(
            id: $promo->id,
            name: $promo->name,
            img: $promo->coverPath(),
            type: $promo->typeName(),
            promoTypeIcon: $promo->promoType?->iconUrl(),
        ), $promos->all()));
    }
}
