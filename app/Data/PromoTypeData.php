<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PromoTypeField;
use App\Enums\PromoTypeSizeEnum;
use Spatie\LaravelData\Data;

final class PromoTypeData extends Data
{
    /**
     * @param  list<PromoTypeField>  $fields  Fields of the form that only some types have
     */
    public function __construct(
        public int $id,
        public string $code,
        public string $title,
        public string $description,
        public PromoTypeSizeEnum $size,
        public array $fields,
        public ?string $icon,
    ) {}
}
