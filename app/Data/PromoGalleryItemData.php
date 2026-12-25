<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

/**
 * One photo of the submitted promo form: a stored photo to keep or remove, or a new file.
 *
 * The order of the items is the order of the gallery. A stored photo is removed
 * only on request, a photo that the form does not mention stays.
 */
final class PromoGalleryItemData extends Data
{
    public function __construct(
        public ?int $id = null,
        public ?UploadedFile $file = null,
        public bool $remove = false,
    ) {}
}
