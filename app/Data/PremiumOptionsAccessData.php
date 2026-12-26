<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Promo;
use App\Models\User;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Which automatic options the tariff plan of the owner gives, and the limits of their values.
 */
#[MapOutputName(SnakeCaseMapper::class)]
final class PremiumOptionsAccessData extends Data
{
    public function __construct(
        public bool $canRaise,
        public bool $canRestart,
        public int $maxRaiseHours = Promo::MAX_RAISE_HOURS,
        public int $maxRestartDays = Promo::MAX_PLACEMENT_DAYS,
    ) {}

    public static function fromUser(User $user): self
    {
        $plan = $user->effectiveTariffPlan();

        return new self(
            canRaise: $plan->auto_bump_enabled ?? false,
            canRestart: $plan->auto_restart_enabled ?? false,
        );
    }
}
