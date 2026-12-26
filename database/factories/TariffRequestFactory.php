<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TariffPeriod;
use App\Enums\TariffRequestStatus;
use App\Models\TariffPlan;
use App\Models\TariffRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TariffRequest>
 */
class TariffRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tariff_plan_id' => TariffPlan::factory(),
            'plan_name' => 'Pro',
            'period' => TariffPeriod::MONTH,
            'full_total' => 20000,
            'total' => 20000,
            'status' => TariffRequestStatus::PENDING,
        ];
    }
}
