<?php

declare(strict_types=1);

namespace Tests;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Category;
use App\Models\City;
use App\Models\PromoActionButton;
use App\Models\PromoType;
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

        // The seeded types get ids other than 1–7, so a test fails when the code relies on these numbers.
        PromoType::factory()->count(7)->create();
        PromoType::query()->delete();
        $this->seed(PromoTypeSeeder::class);
    }

    /**
     * @return iterable<string, array{PromoTypeEnum}>
     */
    final public static function everySystemType(): iterable
    {
        foreach (PromoTypeEnum::cases() as $type) {
            yield $type->value => [$type];
        }
    }

    protected function type(PromoTypeEnum $type): PromoType
    {
        return PromoType::query()->where('code', $type)->sole();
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
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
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
