<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Periods a tariff plan can be paid for.
 */
enum TariffPeriod: string
{
    case MONTH = 'month';
    case YEAR = 'year';
}
