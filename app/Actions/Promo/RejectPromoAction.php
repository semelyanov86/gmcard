<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\RejectPromoData;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static void run(RejectPromoData $dto)
 */
final readonly class RejectPromoAction
{
    use AsAction;

    public function __construct(private PromoLifecycle $lifecycle) {}

    /**
     * @throws PromoTransitionException
     */
    public function handle(RejectPromoData $dto): void
    {
        DB::transaction(function () use ($dto): void {
            $promo = Promo::query()->lockForUpdate()->findOrFail($dto->promoId);

            $this->lifecycle->reject($promo, $dto->revision, $dto->moderatorId, $dto->rejectionReason, $dto->message);
        });
    }
}
