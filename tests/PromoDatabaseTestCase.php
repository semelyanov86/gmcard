<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Category;
use App\Models\City;
use App\Models\PromoActionButton;
use App\Models\User;
use Database\Seeders\PromoTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;

abstract class PromoDatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PromoTypeSeeder::class);
    }

    protected function createOwner(): User
    {
        /** @var User $user */
        $user = User::factory()->create(['tariff_plan_id' => null]);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validInput(): array
    {
        /** @var Category $category */
        $category = Category::factory()->createOne();
        /** @var City $city */
        $city = City::factory()->createOne();

        return [
            'promo_type_id' => 1,
            'title' => 'Синтетическая акция',
            'description' => 'Описание',
            'conditions' => 'Условия',
            'duration_days' => 7,
            'category_ids' => [(string) $category->id],
            'city_ids' => [$city->id],
            'discount' => ['amount' => 10, 'currency' => '%'],
            'simple_action_button_id' => PromoActionButton::factory()->createOne()->id,
            'agree_to_terms' => true,
            'is_draft' => true,
        ];
    }
}
