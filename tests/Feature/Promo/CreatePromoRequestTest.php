<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Http\Requests\Promo\CreatePromoRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\PromoType;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\PromoDatabaseTestCase;

class CreatePromoRequestTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{PromoTypeEnum, list<string>}>
     */
    public static function requiredFields(): array
    {
        return [
            'simple' => [PromoTypeEnum::SIMPLE, ['discount', 'simple_action_button_id']],
            'coupon' => [PromoTypeEnum::COUPON, ['discount']],
            'gift' => [PromoTypeEnum::GIFT, ['discount']],
            'one plus one' => [PromoTypeEnum::ONE_PLUS_ONE, []],
            'two plus one' => [PromoTypeEnum::TWO_PLUS_ONE, []],
            'cashback' => [PromoTypeEnum::CASHBACK, ['cashback']],
            'konkurs' => [PromoTypeEnum::KONKURS, ['cashback']],
        ];
    }

    public function test_requires_promo_type_id(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('promo_type_id', $validator->errors()->toArray());
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('requiredFields')]
    public function test_requires_the_fields_of_the_type(PromoTypeEnum $type, array $expected): void
    {
        $errors = $this->makeValidator(['promo_type_id' => $this->type($type)->id])->errors();

        $this->assertFalse($errors->has('promo_type_id'));
        $this->assertSame($expected, array_values(array_intersect(['discount', 'cashback', 'simple_action_button_id'], $errors->keys())));
    }

    public function test_accepts_a_type_made_in_the_admin_panel_without_a_discount(): void
    {
        $type = PromoType::factory()->createOne();

        $errors = $this->makeValidator(['promo_type_id' => $type->id])->errors();

        $this->assertFalse($errors->hasAny(['promo_type_id', 'discount', 'cashback', 'simple_action_button_id']));
    }

    public function test_rejects_a_type_that_is_unknown_or_switched_off(): void
    {
        $inactiveType = PromoType::factory()->createOne(['is_active' => false]);

        foreach ([0, $inactiveType->id, $inactiveType->id + 1] as $id) {
            $this->assertSame(
                'Этот тип акции недоступен. Обновите страницу и выберите другой.',
                $this->makeValidator(['promo_type_id' => $id])->errors()->first('promo_type_id'),
            );
        }
    }

    public function test_discount_amount_is_numeric(): void
    {
        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'discount' => ['amount' => 'not-numeric', 'currency' => '%'],
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('discount.amount', $validator->errors()->toArray());

        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'discount' => ['amount' => 50.5, 'currency' => '%'],
        ]);

        $this->assertTrue($validator->passes() || $validator->errors()->missing('discount.amount'));
    }

    public function test_cashback_amount_is_numeric(): void
    {
        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::CASHBACK)->id,
            'cashback' => ['amount' => 'not-numeric', 'currency' => '%'],
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('cashback.amount', $validator->errors()->toArray());

        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::CASHBACK)->id,
            'cashback' => ['amount' => 10.25, 'currency' => '%'],
        ]);

        $this->assertTrue($validator->passes() || $validator->errors()->missing('cashback.amount'));
    }

    public function test_requires_category_ids(): void
    {
        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'title' => 'Test',
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('category_ids', $validator->errors()->toArray());
    }

    public function test_category_ids_must_exist(): void
    {
        $validator = $this->makeValidator([
            'category_ids' => [99999],
        ]);

        $this->assertFalse($validator->passes());
    }

    public function test_requires_title(): void
    {
        $validator = $this->makeValidator(['promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('title', $validator->errors()->toArray());
    }

    public function test_title_max_64_characters(): void
    {
        $validator = $this->makeValidator([
            'title' => str_repeat('a', 65),
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('title', $validator->errors()->toArray());

        $validator = $this->makeValidator([
            'title' => str_repeat('a', 64),
        ]);

        $this->assertTrue($validator->passes() || $validator->errors()->missing('title'));
    }

    public function test_requires_description(): void
    {
        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'title' => 'Test',
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('description', $validator->errors()->toArray());
    }

    public function test_requires_duration_days(): void
    {
        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'title' => 'Test',
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('duration_days', $validator->errors()->toArray());
    }

    public function test_duration_days_must_be_between_1_and_30(): void
    {
        $validator = $this->makeValidator([
            'duration_days' => 0,
        ]);
        $this->assertFalse($validator->passes());

        $validator = $this->makeValidator([
            'duration_days' => 31,
        ]);
        $this->assertFalse($validator->passes());

        $validator = $this->makeValidator([
            'duration_days' => 15,
        ]);
        $this->assertTrue($validator->passes() || $validator->errors()->missing('duration_days'));
    }

    public function test_requires_city_ids(): void
    {
        $validator = $this->makeValidator([
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'title' => 'Test',
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('city_ids', $validator->errors()->toArray());
    }

    public function test_city_ids_must_exist(): void
    {
        $validator = $this->makeValidator([
            'city_ids' => [99999],
        ]);

        $this->assertFalse($validator->passes());
    }

    #[TestWith(['email', 'shop@example.com', null])]
    #[TestWith(['email', 'https://example.com/feedback', null])]
    #[TestWith(['email', 'shop@', 'Укажите адрес электронной почты, например shop@example.com.'])]
    #[TestWith(['email', 'example.com', 'Укажите адрес электронной почты, например shop@example.com.'])]
    #[TestWith(['vk', 'https://vk.com/shop', null])]
    #[TestWith(['vk', 'shop@example.com', 'Введите корректный URL для каждой соцсети.'])]
    public function test_social_link_is_an_address_of_its_network(string $network, string $link, ?string $error): void
    {
        $validator = $this->makeValidator(['social_links' => [$network => [$link]]]);

        $this->assertSame($error ?? '', $validator->errors()->first("social_links.{$network}.0"));
    }

    public function test_requires_agree_to_terms(): void
    {
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $data = [
            'promo_type_id' => $this->type(PromoTypeEnum::ONE_PLUS_ONE)->id,
            'title' => 'Test',
            'description' => 'Test',
            'conditions' => 'Test',
            'duration_days' => 7,
            'category_ids' => $categories->pluck('id')->toArray(),
            'city_ids' => $cities->pluck('id')->toArray(),
        ];

        $validator = $this->makeValidator($data);
        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('agree_to_terms', $validator->errors()->toArray());
    }

    public function test_validates_complete_promo_data(): void
    {
        $categories = Category::factory()->count(2)->create();
        $cities = City::factory()->count(2)->create();

        $categoryIds = [];
        foreach ($categories as $category) {
            /** @var Category $category */
            $categoryIds[] = (string) $category->id;
        }

        $data = [
            'promo_type_id' => $this->type(PromoTypeEnum::ONE_PLUS_ONE)->id,
            'category_ids' => $categoryIds,
            'title' => 'Test Promo',
            'description' => 'Test description',
            'conditions' => 'Test conditions',
            'minimum_order_amount' => 100,
            'promo_code' => 'TEST123',
            'free_delivery' => true,
            'duration_days' => 7,
            'show_in_banner' => false,
            'city_ids' => $cities->pluck('id')->toArray(),
            'agree_to_terms' => true,
        ];

        $validator = $this->makeValidator($data);
        $this->assertTrue($validator->passes());
    }

    public function test_validates_minimum_order_amount_must_be_integer(): void
    {
        $validator = $this->makeValidator([
            'minimum_order_amount' => 'not-a-number',
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('minimum_order_amount', $validator->errors()->toArray());

        $validator = $this->makeValidator([
            'minimum_order_amount' => '100.50',
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('minimum_order_amount', $validator->errors()->toArray());
    }

    public function test_validates_photos_max_10(): void
    {
        $validator = $this->makeValidator([
            'photos' => array_fill(0, 11, 'photo.jpg'),
        ]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('photos', $validator->errors()->toArray());
    }

    public function test_authorizes_authenticated_users(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        $request = new CreatePromoRequest();
        $this->assertTrue($request->authorize());
    }

    public function test_does_not_authorize_guests(): void
    {
        $request = new CreatePromoRequest();
        $this->assertFalse($request->authorize());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeValidator(array $data): \Illuminate\Validation\Validator
    {
        $request = new CreatePromoRequest($data);

        return Validator::make($data, $request->rules(), $request->messages());
    }
}
