<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\ApprovePromoData;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static Promo run(ApprovePromoData $dto)
 */
final readonly class ApprovePromoAction
{
    use AsAction;

    public function __construct(private PromoLifecycle $lifecycle) {}

    /**
     * @throws PromoTransitionException
     */
    public function handle(ApprovePromoData $dto): Promo
    {
        return DB::transaction(function () use ($dto): Promo {
            $promo = Promo::query()->lockForUpdate()->findOrFail($dto->promoId);

            $this->lifecycle->approve($promo, $dto->revision, $dto->moderatorId, $dto->message);

            return $promo;
        });
    }
}
