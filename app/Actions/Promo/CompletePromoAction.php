<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use App\Services\Promo\PromoTransaction;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * @method static Promo run(Promo $promo)
 */
final readonly class CompletePromoAction
{
    use AsAction;

    public function __construct(
        private PromoTransaction $transaction,
        private PromoLifecycle $lifecycle,
    ) {}

    /**
     * @throws PromoTransitionException
     * @throws Throwable
     */
    public function handle(Promo $promo): Promo
    {
        return $this->transaction->change($promo->id, function (Promo $promo): Promo {
            $this->lifecycle->complete($promo);

            return $promo;
        });
    }
}
