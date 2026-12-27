<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Promo\PromoModerationStatus;
use App\Enums\PromoType;
use App\Enums\Weekday;
use App\Models\AdvCampaign;
use App\Models\Organisation;
use App\Models\Promo;
use App\Models\PromoType as PromoTypeModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promo>
 */
class PromoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'user_id' => User::factory(),
            'type' => fake()->randomElement(PromoType::cases()),
            'promo_type_id' => static fn (array $attributes): ?int => PromoTypeModel::query()
                ->where('code', $attributes['type'])
                ->value('id'),
            'code' => fake()->optional(0.7)->bothify('PROMO##??'),
            'img' => fake()->optional(0.5)->imageUrl(),
            'amount' => fake()->numberBetween(100, 10000),
            'description' => fake()->paragraph(3),
            'extra_conditions' => fake()->paragraph(2),
            'video_link' => fake()->optional(0.3)->url(),
            'smm_links' => fake()->optional(0.6)->passthrough(['vk' => ['https://vk.com/synthetic'], 'tel' => ['https://t.me/synthetic']]),
            'days_availability' => fake()->randomElements(Weekday::values(), 5),
            'availabe_from' => fake()->dateTimeBetween('-1 month', '+1 month'),
            'daily_start_time' => sprintf('%02d:%02d', fake()->numberBetween(0, 11), fake()->numberBetween(0, 59)),
            'daily_end_time' => sprintf('%02d:%02d', fake()->numberBetween(12, 23), fake()->numberBetween(0, 59)),
            'moderation_status' => PromoModerationStatus::DRAFT,
            'started_at' => null,
            'available_till' => now()->addDays(7),
            'placement_days' => 7,
            'show_on_home' => false,
            'raise_on_top_hours' => fake()->numberBetween(0, 24),
            'restart_after_finish_days' => fake()->numberBetween(0, 30),
            'sales_order_from' => fake()->numberBetween(0, 5000),
            'free_delivery_from' => fake()->numberBetween(0, 3000),
            'free_delivery' => fake()->boolean(40),
            'crmid' => fake()->optional(0.5)->bothify('CRM###??'),
            'adv_campaign_id' => AdvCampaign::factory(),
            'organisation_id' => Organisation::factory(),
            'discount' => fake()->optional(0.8)->numberBetween(5, 50) . '%',
        ];
    }

    /**
     * Sent to moderation for the first time.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => [
            'moderation_status' => PromoModerationStatus::PENDING,
            'moderation_revision' => 1,
        ]);
    }

    /**
     * Approved and running now, so it takes a place of the tariff plan.
     */
    public function active(): static
    {
        return $this->approved(startsInDays: -1, endsInDays: 1);
    }

    public function scheduled(): static
    {
        return $this->approved(startsInDays: 1, endsInDays: 3);
    }

    public function completed(): static
    {
        return $this->approved(startsInDays: -3, endsInDays: -1);
    }

    private function approved(int $startsInDays, int $endsInDays): static
    {
        return $this->state(fn (): array => [
            'moderation_status' => PromoModerationStatus::APPROVED,
            'moderation_revision' => 1,
            'approved_at' => now()->addDays(min(0, $startsInDays)),
            'started_at' => now()->addDays($startsInDays),
            'available_till' => now()->addDays($endsInDays),
            'placement_days' => $endsInDays - $startsInDays,
        ]);
    }
}
