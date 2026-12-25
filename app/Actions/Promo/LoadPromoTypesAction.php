<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Promo;
use App\Models\PromoType;
use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Loads the "promoType" relation. A promo without a link gets the type that its "type" column
 * names, so readers need only the relation. Two queries at most, however many promos there are.
 *
 * @method static void run(Collection<int, Promo> $promos)
 */
final readonly class LoadPromoTypesAction
{
    use AsAction;

    /**
     * @param  Collection<int, Promo>  $promos
     */
    public function handle(Collection $promos): void
    {
        $promos->loadMissing('promoType');

        $unlinked = $promos->filter(static fn (Promo $promo): bool => $promo->promoType === null && $promo->type !== null);

        if ($unlinked->isEmpty()) {
            return;
        }

        $types = PromoType::query()->whereIn('code', PromoTypeEnum::cases())->get()->keyBy('code');

        foreach ($unlinked as $promo) {
            $promo->setRelation('promoType', $types->get($promo->type->value ?? ''));
        }
    }
}
