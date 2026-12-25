<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use App\Models\PromoPhoto;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Deletes photo files that no promo uses any more. Copies of a promo share its files.
 *
 * Call it after the transaction that dropped the references. A failure is only
 * reported, because the changes of the promo are already saved.
 *
 * @method static void run(array<int, string> $paths)
 */
final readonly class DeleteUnusedPromoPhotosAction
{
    use AsAction;

    /**
     * @param  array<int, string>  $paths
     */
    public function handle(array $paths): void
    {
        rescue(function () use ($paths): void {
            foreach (array_unique($paths) as $path) {
                if ($this->isUploadedPhoto($path) && ! $this->isUsed($path)) {
                    $this->deleteFile($path);
                }
            }
        });
    }

    /**
     * The admin panel accepts any text as the cover, for example an external URL.
     */
    private function isUploadedPhoto(string $path): bool
    {
        return dirname($path) === PromoPhoto::DIRECTORY;
    }

    private function isUsed(string $path): bool
    {
        return PromoPhoto::query()->where('path', $path)->exists()
            || Promo::query()->where('img', $path)->exists();
    }

    private function deleteFile(string $path): void
    {
        if (! Storage::disk('public')->delete($path)) {
            Log::warning('Unused promo photo was not deleted', ['path' => $path]);
        }
    }
}
