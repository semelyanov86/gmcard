<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use App\Services\Promo\PromoTransaction;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Starts a new term of the promos that are over and have the automatic restart.
 *
 * @method static int run()
 */
final readonly class RestartPromosAction
{
    use AsAction;

    public function __construct(
        private PromoTransaction $transaction,
        private PromoLifecycle $lifecycle,
    ) {}

    /**
     * @return int Number of restarted promos
     */
    public function handle(): int
    {
        // Those that finished first take the free places of the plan first.
        $promos = Promo::query()->select('id')->awaitingRestart()->orderBy('available_till')->orderBy('id')->get();

        return $promos->filter(fn (Promo $promo): bool => $this->restart($promo->id))->count();
    }

    /**
     * A failure of one promo does not stop the others, the next run tries it again.
     */
    private function restart(int $promoId): bool
    {
        try {
            return $this->transaction->change($promoId, $this->lifecycle->restart(...));
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
