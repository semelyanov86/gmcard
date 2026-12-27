<?php

declare(strict_types=1);

namespace App\Data;

use App\Actions\Promo\LoadPromoCardsAction;
use App\Models\Promo;
use App\Services\Content\RichText;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * A promo in the personal account, for its owner and for a moderator.
 */
final class PromoListItemData extends Data
{
    /** The card shows two lines. */
    private const int DESCRIPTION_LENGTH = 160;

    /**
     * @param  string  $description  Beginning of the text without formatting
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
        public ?string $type,
        public ?string $promoTypeIcon,
        public ?string $startedAt,
        public ?string $availableTill,
        public int $revision,
        public ?string $rejectionReason = null,
        public ?string $rejectionMessage = null,
        public ?string $restartNote = null,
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

        return array_values(array_map(self::fromPromo(...), $promos->all()));
    }

    private static function fromPromo(Promo $promo): self
    {
        return new self(
            id: $promo->id,
            name: $promo->name,
            description: Str::limit(resolve(RichText::class)->toPlainText($promo->description), self::DESCRIPTION_LENGTH, '…'),
            img: $promo->coverPath(),
            status: $promo->state()->value,
            type: $promo->typeName(),
            promoTypeIcon: $promo->promoType?->iconUrl(),
            startedAt: $promo->started_at?->toIso8601String(),
            availableTill: $promo->started_at === null ? null : $promo->available_till?->toIso8601String(),
            revision: $promo->moderationRevision(),
            rejectionReason: $promo->rejection_reason,
            rejectionMessage: $promo->rejection_message,
            restartNote: $promo->restartSkipReason()?->message(),
        );
    }
}
