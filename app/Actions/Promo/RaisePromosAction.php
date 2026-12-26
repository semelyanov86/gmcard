<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Puts the promos whose time has come to the top of the lists. The option belongs to the tariff plan, nothing is
 * charged for it.
 *
 * @method static int run()
 */
final readonly class RaisePromosAction
{
    use AsAction;

    /**
     * @return int Number of raised promos
     */
    public function handle(): int
    {
        $raised = 0;

        $promos = Promo::query()
            ->active()
            ->where('raise_on_top_hours', '>', 0)
            ->with('user.tariffPlan')
            ->lazyById();

        foreach ($promos as $promo) {
            if ($promo->user?->effectiveTariffPlan()?->auto_bump_enabled) {
                $raised += $this->raise($promo);
            }
        }

        return $raised;
    }

    /**
     * Changes the promo only if it is still the one that was read, so parallel runs raise it once.
     */
    private function raise(Promo $promo): int
    {
        $moment = $promo->dueRaise();

        return $moment === null ? 0 : Promo::query()
            ->active()
            ->whereKey($promo->id)
            ->where('raise_on_top_hours', $promo->raise_on_top_hours)
            ->where('raised_at', $promo->raised_at)
            // The content is the same, so "updated_at" stays.
            ->toBase()
            ->update(['raised_at' => $moment]);
    }
}
