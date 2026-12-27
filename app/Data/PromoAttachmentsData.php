<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * What the form of a promo in the admin panel keeps outside of the row of the promo.
 */
final class PromoAttachmentsData extends Data
{
    /**
     * @param  list<int>  $categoryIds
     * @param  list<int>  $cityIds
     * @param  list<PromoAddressData>  $addresses
     * @param  list<int|string>  $photos  The gallery in its order: form ids of stored photos and paths of new files
     * @param  list<int>  $removedPhotoIds  Form ids of the photos to remove
     */
    public function __construct(
        public array $categoryIds = [],
        public array $cityIds = [],
        public array $addresses = [],
        public array $photos = [],
        public array $removedPhotoIds = [],
    ) {}
}
