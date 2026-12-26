<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CrmSyncStatus;
use App\Models\CrmSync;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CrmSync>
 */
class CrmSyncFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => CrmSyncStatus::PENDING,
            'operation_key' => 'GMCARD-' . Str::ulid(),
            'contact_id' => null,
            'contact_requested_at' => null,
            'deal_id' => null,
            'deal_requested_at' => null,
            'from_previous_release' => false,
            'attempts' => 0,
            'leased_until' => null,
            'last_error' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => CrmSyncStatus::COMPLETED, 'contact_id' => '12x1', 'deal_id' => '13x1', 'attempts' => 1]);
    }

    public function failed(): static
    {
        return $this->state(['status' => CrmSyncStatus::FAILED, 'attempts' => 8, 'last_error' => 'HTTP_502']);
    }
}
