<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Promo;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Automatic options of a promo as its form shows and sends them. The columns keep zero for a switched off option.
 */
#[MapName(SnakeCaseMapper::class)]
final class PremiumOptionsData extends Data
{
    /**
     * @param  int|null  $raiseEveryHours  Null when the promo is not raised
     * @param  int|null  $restartForDays  Null when the promo is not restarted
     */
    public function __construct(
        public ?int $raiseEveryHours = null,
        public ?int $restartForDays = null,
    ) {}

    public static function fromPromo(Promo $promo): self
    {
        return new self($promo->raise_on_top_hours ?: null, $promo->restart_after_finish_days ?: null);
    }

    /**
     * @return array{raise_on_top_hours: int, restart_after_finish_days: int}
     */
    public function toAttributes(): array
    {
        return [
            'raise_on_top_hours' => $this->raiseEveryHours ?? 0,
            'restart_after_finish_days' => $this->restartForDays ?? 0,
        ];
    }
}
