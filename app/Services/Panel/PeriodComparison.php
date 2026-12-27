<?php

declare(strict_types=1);

namespace App\Services\Panel;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Date;

/**
 * A number of the last days next to the same number of the days before them.
 */
final readonly class PeriodComparison
{
    public const int DAYS = 30;

    public function __construct(public int $current, public int $previous) {}

    /**
     * @param  Closure(CarbonImmutable $from, CarbonImmutable $to): int  $measure  The start does not belong to the period
     */
    public static function measure(Closure $measure): self
    {
        $now = Date::now()->toImmutable();
        $middle = $now->subDays(self::DAYS);

        return new self($measure($middle, $now), $measure($middle->subDays(self::DAYS), $middle));
    }

    public function isGrowth(): bool
    {
        return $this->current > $this->previous;
    }

    public function toDisplayValue(): string
    {
        $days = self::DAYS;

        return match (true) {
            $this->current === $this->previous => 'Было столько же',
            $this->previous === 0 => "Прошлые {$days} дней: 0",
            default => sprintf('%+d%% к прошлым %d дням', (int) round(($this->current / $this->previous - 1) * 100), $days),
        };
    }
}
