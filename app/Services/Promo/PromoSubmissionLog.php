<?php

declare(strict_types=1);

namespace App\Services\Promo;

use App\Actions\Promo\DeleteUnusedPromoPhotosAction;
use App\Data\CreatePromoData;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Models\PromoSubmission;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a request of the promo form from being applied twice, for example when the browser repeats it because
 * the first answer was lost.
 */
final readonly class PromoSubmissionLog
{
    /**
     * Run it under the lock of the user, so a parallel repetition waits and then finds the processed request.
     *
     * @param  array<int, string>  $photoPaths  Files that were stored for this request
     * @param  Closure(): Promo  $process
     *
     * @throws PromoTransitionException
     */
    public function processOnce(CreatePromoData $form, array $photoPaths, Closure $process): Promo
    {
        if ($form->submissionKey === null) {
            return $process();
        }

        $key = ['user_id' => $form->userId, 'submission_key' => $form->submissionKey];
        $processed = PromoSubmission::query()->where($key)->first();

        if ($processed === null) {
            $promo = $process();
            PromoSubmission::query()->create([...$key, 'promo_id' => $promo->id]);

            return $promo;
        }

        DB::afterCommit(static fn () => DeleteUnusedPromoPhotosAction::run($photoPaths));
        $promo = $form->id === null || $form->id === $processed->promo_id
            ? Promo::query()->find($processed->promo_id)
            : null;

        return $promo ?? throw PromoTransitionException::submissionIsAlreadyUsed();
    }
}
