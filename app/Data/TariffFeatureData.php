<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class TariffFeatureData extends Data
{
    public function __construct(
        public int $id,
        public string $system_name,
        public string $display_name,
        public ?string $description,
        public string $category,
        public bool $is_included,
    ) {}
}
