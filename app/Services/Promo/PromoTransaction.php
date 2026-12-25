<?php

declare(strict_types=1);

namespace App\Services\Promo;

use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Transactions of everything that changes a promo together with money or places. The locks always go in one
 * order, users by their ids and then the promo, so two operations never wait for each other.
 */
final readonly class PromoTransaction
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $create
     * @return TResult
     *
     * @throws Throwable
     */
    public function create(int $ownerId, Closure $create): mixed
    {
        return DB::transaction(static function () use ($ownerId, $create): mixed {
            // The first query of the transaction, so everything below is read after a parallel operation has finished.
            User::query()->lockForUpdate()->findOrFail($ownerId);

            return $create();
        });
    }

    /**
     * @template TResult
     *
     * @param  Closure(Promo): TResult  $change  Receives the locked promo
     * @param  int|null  $actorId  Another user that the change writes into the promo
     * @return TResult
     *
     * @throws PromoTransitionException
     * @throws Throwable
     */
    public function change(int $promoId, Closure $change, ?int $actorId = null): mixed
    {
        // Read before the transaction: the first plain read of a MySQL transaction fixes what the next ones see.
        $ownerId = Promo::query()->select(['id', 'user_id'])->findOrFail($promoId)->user_id;

        return DB::transaction(static function () use ($promoId, $change, $ownerId, $actorId): mixed {
            User::query()->whereKey(array_filter([$ownerId, $actorId]))->orderBy('id')->lockForUpdate()->get();
            $promo = Promo::query()->lockForUpdate()->findOrFail($promoId);

            if ($promo->user_id !== $ownerId) {
                throw PromoTransitionException::ownerIsChanged();
            }

            return $change($promo);
        });
    }
}
