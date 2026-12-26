<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TariffPromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Without limits. It works for no plan until some are attached.
 *
 * @extends Factory<TariffPromoCode>
 */
class TariffPromoCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('SALE-####'),
            'discount_percent' => 20,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
            'max_uses' => null,
            'once_per_user' => false,
            'period' => null,
        ];
    }
}
