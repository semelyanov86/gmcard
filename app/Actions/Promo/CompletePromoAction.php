<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static Promo run(Promo $promo)
 */
final readonly class CompletePromoAction
{
    use AsAction;

    public function __construct(private PromoLifecycle $lifecycle) {}

    /**
     * @throws PromoTransitionException
     */
    public function handle(Promo $promo): Promo
    {
        return DB::transaction(function () use ($promo): Promo {
            $promo = Promo::query()->lockForUpdate()->findOrFail($promo->id);

            $this->lifecycle->complete($promo);

            return $promo;
        });
    }
}
