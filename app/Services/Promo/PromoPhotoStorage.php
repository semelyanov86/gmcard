<?php

declare(strict_types=1);

namespace App\Services\Promo;

use App\Actions\Promo\DeleteUnusedPromoPhotosAction;
use App\Models\PromoPhoto;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class PromoPhotoStorage
{
    /**
     * Stores the new photos and then saves the promo. No database lock waits for the files, and they are
     * deleted again when the promo cannot be saved.
     *
     * @template TResult
     *
     * @param  array<int, UploadedFile|string|null>  $photos
     * @param  Closure(array<int, string>): TResult  $save  Receives the paths under the keys of the photos
     * @return TResult
     *
     * @throws Throwable
     */
    public function storeDuring(array $photos, Closure $save): mixed
    {
        $storedPaths = [];

        try {
            foreach ($photos as $index => $photo) {
                if ($photo instanceof UploadedFile) {
                    $storedPaths[$index] = $this->store($photo);
                }
            }

            $paths = $storedPaths + array_filter($photos, is_string(...));
            ksort($paths);

            return $save($paths);
        } catch (Throwable $e) {
            DeleteUnusedPromoPhotosAction::run($storedPaths);

            throw $e;
        }
    }

    private function store(UploadedFile $photo): string
    {
        $path = $photo->store(PromoPhoto::DIRECTORY, 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['photos' => __('promo.photo_not_saved')]);
        }

        return $path;
    }
}
