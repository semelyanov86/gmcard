<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Data\PromoGalleryItemData;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Services\Promo\PromoPhotoStorage;
use App\Services\Promo\PromoSubmissionLog;
use App\Services\Promo\PromoTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * @method static Promo run(CreatePromoData $dto)
 */
final readonly class UpdatePromoAction
{
    use AsAction;

    public function __construct(
        private PromoPhotoStorage $photos,
        private PromoTransaction $transaction,
        private PromoSubmissionLog $submissions,
    ) {}

    /**
     * @throws Throwable
     */
    public function handle(CreatePromoData $dto): Promo
    {
        $promoId = $dto->id ?? throw ValidationException::withMessages(['id' => 'Promo ID is required for update']);

        $fingerprint = $this->submissions->fingerprint($dto);

        $newPhotos = array_map(static fn (PromoGalleryItemData $item): ?UploadedFile => $item->file, $dto->gallery ?? []);

        return $this->photos->storeDuring($newPhotos, fn (array $photoPaths): Promo => $this->transaction->change(
            $promoId,
            fn (Promo $promo): Promo => $this->submissions->processOnce($dto, $fingerprint, $photoPaths, fn (): Promo => $this->updatePromo($promo, $dto, $photoPaths)),
        ));
    }

    /**
     * @param  array<int, string>  $photoPaths
     */
    private function updatePromo(Promo $promo, CreatePromoData $dto, array $photoPaths): Promo
    {
        // The request was checked before the lock, and an administrator could give the promo to another user since then.
        if ($promo->user_id !== $dto->userId) {
            throw PromoTransitionException::ownerIsChanged();
        }

        SavePromoFormAction::run($promo, $dto);

        if ($dto->gallery !== null) {
            $this->syncGallery($promo, $dto->gallery, $photoPaths);
        }

        return $promo->refresh();
    }

    /**
     * @param  array<int, PromoGalleryItemData>  $items
     * @param  array<int, string>  $photoPaths
     */
    private function syncGallery(Promo $promo, array $items, array $photoPaths): void
    {
        $photos = [];
        $removedIds = [];

        // Laravel puts uploaded files after the other fields, the keys hold the order of the form.
        ksort($items);

        foreach ($items as $index => $item) {
            if (isset($photoPaths[$index])) {
                $photos[] = $photoPaths[$index];
            } elseif ($item->id !== null && $item->remove) {
                $removedIds[] = $item->id;
            } elseif ($item->id !== null) {
                $photos[] = $item->id;
            }
        }

        SyncPromoGalleryAction::run($promo, $photos, $removedIds);
    }
}
