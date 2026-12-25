<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Promo\PromoCostType;
use App\Enums\Promo\PromoPlacementStatus;
use App\Models\Promo;
use App\Models\PromoPlacement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromoPlacement>
 */
class PromoPlacementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'promo_id' => Promo::factory()->pending(),
            'user_id' => static fn (array $attributes): mixed => Promo::query()->whereKey($attributes['promo_id'])->value('user_id'),
            'moderation_revision' => 1,
            'status' => PromoPlacementStatus::RESERVED,
            'cost_type' => PromoCostType::EXTRA,
            'days' => 7,
            'in_banner' => false,
            'uses_bonuses' => false,
            'daily_cost' => 1000,
            'money_amount' => 7000,
            'bonus_amount' => 0,
        ];
    }
}
