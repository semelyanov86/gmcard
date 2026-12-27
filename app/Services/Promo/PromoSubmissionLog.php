<?php

declare(strict_types=1);

namespace App\Services\Promo;

use App\Actions\Promo\DeleteUnusedPromoPhotosAction;
use App\Data\CreatePromoData;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Models\PromoSubmission;
use App\ValueObjects\MoneyValueObject;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a request of the promo form from being applied twice, for example when the browser repeats it because
 * the first answer was lost. The same key with other data is refused.
 */
final readonly class PromoSubmissionLog
{
    /**
     * What the owner has entered. The expected price is left out: the form asks for it again before a repetition. Of a
     * photo only the content counts, because every request has its own temporary file. A sum is written with its
     * currency, which its JSON does not have: 10 % and 10 ₽ are different discounts.
     *
     * Reads the photos, so take it before the lock.
     */
    public function fingerprint(CreatePromoData $form): string
    {
        $content = $form->except('userId', 'submissionKey', 'expectedMoney', 'expectedBonuses')->toArray();

        array_walk_recursive($content, static function (mixed &$value): void {
            if ($value instanceof UploadedFile) {
                $value = hash_file('sha256', $value->getPathname());
            } elseif ($value instanceof MoneyValueObject) {
                $value = [$value->toCents(), $value->getCurrency()];
            }
        });

        return hash('sha256', json_encode($content, JSON_THROW_ON_ERROR));
    }

    /**
     * Run it under the lock of the user, so a parallel repetition waits and then finds the processed request.
     *
     * @param  string  $fingerprint  See fingerprint()
     * @param  array<int, string>  $photoPaths  Files that were stored for this request
     * @param  Closure(): Promo  $process
     *
     * @throws PromoTransitionException
     */
    public function processOnce(CreatePromoData $form, string $fingerprint, array $photoPaths, Closure $process): Promo
    {
        if ($form->submissionKey === null) {
            return $process();
        }

        $key = ['user_id' => $form->userId, 'submission_key' => $form->submissionKey];
        $processed = PromoSubmission::query()->where($key)->first();

        if ($processed === null) {
            $promo = $process();
            PromoSubmission::query()->create([...$key, 'promo_id' => $promo->id, 'payload_hash' => $fingerprint]);

            return $promo;
        }

        DB::afterCommit(static fn () => DeleteUnusedPromoPhotosAction::run($photoPaths));
        $promo = $form->id === null || $form->id === $processed->promo_id
            ? Promo::query()->find($processed->promo_id)
            : null;

        if ($promo === null) {
            throw PromoTransitionException::submissionIsAlreadyUsed();
        }

        if ($processed->payload_hash !== null && $processed->payload_hash !== $fingerprint) {
            throw PromoTransitionException::submissionHasOtherData();
        }

        return $promo;
    }
}
