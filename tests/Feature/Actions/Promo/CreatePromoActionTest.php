<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Actions\Promo\CreatePromoAction;
use App\Data\CreatePromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Category;
use App\Models\City;
use App\Models\Promo;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Tests\PromoDatabaseTestCase;

class CreatePromoActionTest extends PromoDatabaseTestCase
{
    public function test_creates_promo_with_required_fields(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = Category::factory()->count(2)->create();
        $cities = City::factory()->count(2)->create();

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Test Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Test description',
            conditions: 'Test conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $this->assertDatabaseHas('promos', [
            'id' => $dto->id,
            'user_id' => $user->id,
            'name' => 'Test Promo',
            'description' => '<p>Test description</p>',
            'extra_conditions' => '<p>Test conditions</p>',
        ]);
    }

    public function test_creates_promo_with_discount(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Discount Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 10,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
            discount: MoneyValueObject::fromString('25', 'PCT'),
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $this->assertDatabaseHas('promos', [
            'id' => $dto->id,
            'discount' => '25%',
        ]);
    }

    public function test_creates_promo_with_cashback(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Cashback Promo',
            promoTypeId: $this->type(PromoTypeEnum::CASHBACK)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 14,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
            cashback: MoneyValueObject::fromString('500', 'RUB'),
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $this->assertDatabaseHas('promos', [
            'id' => $dto->id,
            'discount' => '500₽',
        ]);
    }

    public function test_syncs_categories(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = Category::factory()->count(3)->create();
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Test Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $promo = Promo::with('categories')->findOrFail($dto->id);
        $this->assertCount(3, $promo->categories);
        $firstCategory = $categories->first();
        $this->assertNotNull($firstCategory);
        $this->assertInstanceOf(Category::class, $firstCategory);
        $this->assertTrue($promo->categories->contains($firstCategory));
    }

    public function test_syncs_cities(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = City::factory()->count(3)->create();

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Test Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $promo = Promo::with('cities')->findOrFail($dto->id);
        $this->assertCount(3, $promo->cities);
        $firstCity = $cities->first();
        $this->assertNotNull($firstCity);
        $this->assertInstanceOf(City::class, $firstCity);
        $this->assertTrue($promo->cities->contains($firstCity));
    }

    public function test_creates_draft_promo(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Draft Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
            isDraft: true,
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $promo = Promo::findOrFail($dto->id);
        $this->assertNull($promo->started_at);
        $this->assertEquals(PromoModerationStatus::DRAFT, $promo->moderation_status);
    }

    public function test_creates_published_promo(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Published Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
            isDraft: false,
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $promo = Promo::findOrFail($dto->id);
        $this->assertNull($promo->started_at);
        $this->assertEquals(PromoModerationStatus::PENDING, $promo->moderation_status);
    }

    public function test_converts_minimum_order_amount_to_minor_units(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Test Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
            minimumOrderAmount: MoneyValueObject::fromString('100', 'RUB'),
        );

        $dto = CreatePromoAction::run($dto);
        $promo = Promo::findOrFail($dto->id);

        $this->assertNotEmpty($dto->id);
        $this->assertNotNull($promo->sales_order_from);
        $this->assertSame('10000', $promo->sales_order_from->getMoney()->getAmount());
    }

    public function test_calculates_available_till_correctly(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Test Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
        );

        $dto = CreatePromoAction::run($dto);

        $this->assertNotEmpty($dto->id);
        $promo = Promo::findOrFail($dto->id);
        $expectedDate = now()->addDays(7);
        /** @var \Carbon\CarbonImmutable $availableTill */
        $availableTill = $promo->available_till;
        $this->assertEqualsWithDelta(
            $expectedDate->timestamp,
            $availableTill->timestamp,
            5
        );
    }

    public function test_creates_promo_with_optional_fields(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);
        $cities = new Collection([City::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Full Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: $this->getCityIds($cities),
            promoCode: 'TEST123',
            youtubeUrl: 'https://youtube.com/watch?v=test',
            freeDelivery: true,
            showInBanner: true,
            photos: ['photo1.jpg', 'photo2.jpg'],
        );

        $promo = CreatePromoAction::run($dto);

        $this->assertNotEmpty($promo->id);
        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'code' => 'TEST123',
            'video_link' => 'https://youtube.com/watch?v=test',
            'free_delivery' => true,
            'show_on_home' => true,
            'img' => 'photo1.jpg',
        ]);
    }

    public function test_transaction_rollback_on_error(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $categories = new Collection([Category::factory()->createOne()]);

        $dto = new CreatePromoData(
            userId: $user->id,
            title: 'Test Promo',
            promoTypeId: $this->type(PromoTypeEnum::SIMPLE)->id,
            description: 'Description',
            conditions: 'Conditions',
            durationDays: 7,
            categoryIds: $this->getCategoryIds($categories),
            cityIds: [99999],
        );

        $this->assertThrows(static fn (): Promo => CreatePromoAction::run($dto), QueryException::class);

        $this->assertDatabaseEmpty('promos');
    }

    /**
     * @param  Collection<int, Model>  $categories
     * @return array<int, string>
     */
    private function getCategoryIds(Collection $categories): array
    {
        $ids = [];
        foreach ($categories as $category) {
            /** @var Category $category */
            $ids[] = (string) $category->id;
        }

        return $ids;
    }

    /**
     * @param  Collection<int, Model>  $cities
     * @return array<int, int>
     */
    private function getCityIds(Collection $cities): array
    {
        $ids = [];
        foreach ($cities as $city) {
            /** @var City $city */
            $ids[] = (int) $city->id;
        }

        return $ids;
    }
}
