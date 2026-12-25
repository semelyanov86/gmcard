<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use App\Services\Promo\PlacementBilling;
use App\Services\Promo\PromoTransaction;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Deletes a promo and frees what was reserved for it. What was already charged is not returned.
 *
 * @method static bool run(Promo $promo)
 */
final readonly class DeletePromoAction
{
    use AsAction;

    public function __construct(
        private PromoTransaction $transaction,
        private PlacementBilling $billing,
    ) {}

    /**
     * @throws Throwable
     */
    public function handle(Promo $promo): bool
    {
        return $this->transaction->change($promo->id, function (Promo $promo): bool {
            $this->billing->release($promo);

            return $promo->delete() === true;
        });
    }
}
