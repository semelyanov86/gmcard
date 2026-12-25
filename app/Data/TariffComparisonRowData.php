<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class TariffComparisonRowData extends Data
{
    public function __construct(
        public string $system_name,
        public string $title,
        public ?string $description,
    ) {}
}
