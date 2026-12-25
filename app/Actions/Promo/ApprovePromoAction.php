<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\ApprovePromoData;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use App\Services\Promo\PromoTransaction;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * @method static Promo run(ApprovePromoData $dto)
 */
final readonly class ApprovePromoAction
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
    public function handle(ApprovePromoData $dto): Promo
    {
        return $this->transaction->change($dto->promoId, function (Promo $promo) use ($dto): Promo {
            $this->lifecycle->approve($promo, $dto->revision, $dto->moderatorId, $dto->message);

            return $promo;
        }, actorId: $dto->moderatorId);
    }
}
