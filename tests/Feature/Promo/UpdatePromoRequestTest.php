<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Http\Requests\Promo\UpdatePromoRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\PromoActionButton;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Override;
use Tests\PromoDatabaseTestCase;

class UpdatePromoRequestTest extends PromoDatabaseTestCase
{
    private PromoActionButton $promoActionButton;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->promoActionButton = PromoActionButton::factory()->create();
    }

    public function test_requires_agree_to_terms(): void
    {
        $data = $this->getValidData(['agree_to_terms' => false]);

        $validator = $this->makeValidator($data);

        $this->assertFalse($validator->passes());
        $this->assertSame(['agree_to_terms'], $validator->errors()->keys());
    }

    public function test_inherits_parent_validation_rules(): void
    {
        $data = $this->getValidData([
            'title' => 'Test Promo',
            'description' => 'Test description',
            'gallery' => [['id' => 1], ['id' => 2, 'remove' => true]],
        ]);

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->passes());
    }

    public function test_authorizes_authenticated_users(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        $request = new UpdatePromoRequest();
        $this->assertTrue($request->authorize());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeValidator(array $data): \Illuminate\Validation\Validator
    {
        $request = new UpdatePromoRequest();

        return Validator::make($data, $request->rules());
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function getValidData(array $override = []): array
    {
        /** @var Collection<int, Category> $categories */
        $categories = new Collection([Category::factory()->createOne()]);
        /** @var Collection<int, City> $cities */
        $cities = new Collection([City::factory()->createOne()]);

        return array_merge([
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'title' => 'Test',
            'description' => 'Test',
            'duration_days' => 7,
            'category_ids' => $this->getCategoryIds($categories),
            'city_ids' => $cities->pluck('id')->toArray(),
            'discount' => ['amount' => 10, 'currency' => '%'],
            'simple_action_button_id' => $this->promoActionButton->id,
            'agree_to_terms' => true,
        ], $override);
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return array<int, string>
     */
    private function getCategoryIds($categories): array
    {
        $ids = [];
        foreach ($categories as $category) {
            /** @var Category $category */
            $ids[] = (string) $category->id;
        }

        return $ids;
    }
}
