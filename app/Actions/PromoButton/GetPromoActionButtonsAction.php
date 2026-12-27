<?php

declare(strict_types=1);

namespace App\Actions\PromoButton;

use App\Data\PromoActionButtonData;
use App\Models\PromoActionButton;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static PromoActionButtonData[] run(int|null $currentId = null)
 */
final readonly class GetPromoActionButtonsAction
{
    use AsAction;

    /**
     * @param  int|null  $currentId  The text of the edited promo
     * @return PromoActionButtonData[]
     */
    public function handle(?int $currentId = null): array
    {
        $items = PromoActionButton::query()
            ->available($currentId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title']);

        return PromoActionButtonData::collect($items, 'array');
    }
}
