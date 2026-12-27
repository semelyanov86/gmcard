<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Loads what the cards of promos show besides their own columns: the types, and the first photos of the promos that
 * have no cover. Three queries at most, however many promos there are.
 *
 * @method static void run(Collection<int, Promo> $promos)
 */
final readonly class LoadPromoCardsAction
{
    use AsAction;

    /**
     * @param  Collection<int, Promo>  $promos
     */
    public function handle(Collection $promos): void
    {
        LoadPromoTypesAction::run($promos);

        $promos
            ->filter(static fn (Promo $promo): bool => blank($promo->img))
            ->load(['photos' => static fn (HasMany $photos): HasMany => $photos->select(['id', 'promo_id', 'path', 'sort_order'])->limit(1)]);
    }
}
