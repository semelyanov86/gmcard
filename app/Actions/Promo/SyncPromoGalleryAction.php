<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use App\Models\PromoPhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies the order, the new photos and the removals of the promo form to the gallery.
 *
 * Run it in a transaction that holds a lock on the promo.
 *
 * @method static void run(Promo $promo, array<int, int|string> $photos, array<int, int> $removedIds)
 */
final readonly class SyncPromoGalleryAction
{
    use AsAction;

    /**
     * @param  array<int, int|string>  $photos  The gallery in its order: form ids of stored photos and paths of new files
     * @param  array<int, int>  $removedIds  Form ids of the photos to remove
     */
    public function handle(Promo $promo, array $photos, array $removedIds): void
    {
        $stored = $promo->galleryPhotos()->keyBy(static fn (PromoPhoto $photo): int => $photo->formId());
        $removed = $stored->only($removedIds);
        $kept = $stored->except($removedIds);
        $gallery = [];

        foreach ($photos as $photo) {
            // Only photos of this promo are matched. Any other id is ignored.
            $gallery[] = is_string($photo) ? $promo->photos()->make(['path' => $photo]) : $kept->pull($photo);
        }

        // Photos that the form does not mention, for example added in another tab, go last.
        $gallery = array_values(array_filter([...$gallery, ...$kept]));

        // A cover set in the admin panel can make a full gallery longer. It may stay so, but not grow.
        if (count($gallery) > max($stored->count(), PromoPhoto::MAX_PER_PROMO)) {
            throw ValidationException::withMessages([
                'gallery' => __('promo.too_many_photos', ['max' => PromoPhoto::MAX_PER_PROMO]),
            ]);
        }

        foreach ($removed as $photo) {
            $photo->delete();
        }

        foreach ($gallery as $position => $photo) {
            $photo->fill(['sort_order' => $position])->save();
        }

        $promo->img = $gallery[0]->path ?? null;
        $promo->save();
        $promo->unsetRelation('photos');

        $removedPaths = $removed->map(static fn (PromoPhoto $photo): string => $photo->path)->values()->all();
        DB::afterCommit(static fn () => DeleteUnusedPromoPhotosAction::run($removedPaths));
    }
}
