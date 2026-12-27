<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\CreatePromoAction;
use App\Data\CreatePromoData;
use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Promo;
use App\Models\PromoActionButton;
use App\Models\PromoType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\PromoDatabaseTestCase;

class PromoTypeSavingTest extends PromoDatabaseTestCase
{
    /**
     * The form always sends a discount of 10 % and a cashback of 300 ₽.
     *
     * @return array<string, array{PromoTypeEnum, string, string|null, int|null, string|null, int|null}>
     */
    public static function savedDiscounts(): array
    {
        return [
            'simple' => [PromoTypeEnum::SIMPLE, 'Простая акция', '10%', 10, 'PCT', null],
            'coupon' => [PromoTypeEnum::COUPON, 'Купон', '10%', 10, 'PCT', null],
            'gift' => [PromoTypeEnum::GIFT, 'Подарок', '10%', 10, 'PCT', null],
            'one plus one' => [PromoTypeEnum::ONE_PLUS_ONE, 'Один плюс один', null, null, null, null],
            'two plus one' => [PromoTypeEnum::TWO_PLUS_ONE, 'Два плюс один', null, null, null, null],
            'cashback' => [PromoTypeEnum::CASHBACK, 'Кэшбэк', '300₽', 300, 'RUB', 30000],
            'konkurs' => [PromoTypeEnum::KONKURS, 'Конкурс', '300₽', 300, 'RUB', 30000],
        ];
    }

    /**
     * @return array<string, array{PromoTypeEnum|null, string|null, PromoTypeEnum|null, string|null}>
     */
    public static function copiedTypes(): array
    {
        return [
            'link without a name' => [PromoTypeEnum::GIFT, null, PromoTypeEnum::GIFT, 'Подарок'],
            'name without a link' => [null, 'Подарок', PromoTypeEnum::GIFT, 'Подарок'],
            'contradiction' => [PromoTypeEnum::GIFT, 'Купон', PromoTypeEnum::GIFT, 'Подарок'],
            'unknown name' => [null, 'Распродажа', null, 'Распродажа'],
            'nothing is stored' => [null, null, null, null],
        ];
    }

    /**
     * @return array<string, array{PromoTypeEnum, bool, bool, bool}>
     */
    public static function savedFields(): array
    {
        return [
            'simple' => [PromoTypeEnum::SIMPLE, true, true, true],
            'coupon' => [PromoTypeEnum::COUPON, true, false, true],
            'gift' => [PromoTypeEnum::GIFT, false, false, true],
            'one plus one' => [PromoTypeEnum::ONE_PLUS_ONE, false, false, false],
            'cashback' => [PromoTypeEnum::CASHBACK, false, false, false],
            'konkurs' => [PromoTypeEnum::KONKURS, false, false, true],
        ];
    }

    #[DataProvider('savedDiscounts')]
    public function test_created_promo_has_only_the_discount_of_its_type(PromoTypeEnum $type, string $name, ?string $discount, ?int $discountAmount, ?string $currency, ?int $kopecks): void
    {
        $owner = $this->createOwner();

        $promo = $this->createPromo($owner, $this->type($type)->id);

        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'promo_type_id' => $this->type($type)->id,
            'type' => $name,
            'discount' => $discount,
            'discount_amount' => $discountAmount,
            'discount_currency' => $currency,
            'amount' => $kopecks,
        ]);
    }

    #[DataProvider('savedDiscounts')]
    public function test_updated_promo_has_only_the_discount_of_its_new_type(PromoTypeEnum $type, string $name, ?string $discount, ?int $discountAmount, ?string $currency, ?int $kopecks): void
    {
        $owner = $this->createOwner();
        $promo = $this->createPromo($owner, $this->type(PromoTypeEnum::SIMPLE)->id);

        $this->updatePromo($owner, $promo, $this->type($type)->id)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'promo_type_id' => $this->type($type)->id,
            'type' => $name,
            'discount' => $discount,
            'discount_amount' => $discountAmount,
            'discount_currency' => $currency,
            'amount' => $kopecks,
        ]);
    }

    /**
     * The form keeps what was entered before the type was changed, but no longer shows it.
     */
    #[DataProvider('savedFields')]
    public function test_values_of_hidden_fields_are_not_saved(PromoTypeEnum $type, bool $hasCode, bool $hasButton, bool $hasDelivery): void
    {
        $input = [...$this->input($this->type($type)->id), 'promo_code' => 'SYNTH', 'free_delivery' => true, 'free_delivery_from' => 1000];

        $this->actingAs($this->createOwner())->post(route('promos.store'), $input)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promos', [
            'code' => $hasCode ? 'SYNTH' : null,
            'simple_action_button_id' => $hasButton ? $input['simple_action_button_id'] : null,
            'free_delivery' => $hasDelivery,
            'free_delivery_from' => $hasDelivery ? 100000 : 0,
        ]);
    }

    public function test_wrong_values_of_hidden_fields_do_not_stop_the_form(): void
    {
        $button = PromoActionButton::factory()->createOne(['is_active' => false]);

        $this->actingAs($this->createOwner())
            ->post(route('promos.store'), [
                ...$this->input($this->type(PromoTypeEnum::ONE_PLUS_ONE)->id),
                'discount' => ['amount' => -1, 'currency' => '%'],
                'cashback' => null,
                'promo_code' => str_repeat('A', 256),
                'free_delivery_from' => -1,
                'simple_action_button_id' => $button->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promos', ['promo_type_id' => $this->type(PromoTypeEnum::ONE_PLUS_ONE)->id, 'code' => null, 'simple_action_button_id' => null]);
    }

    public function test_switched_off_button_text_can_be_kept_but_not_chosen(): void
    {
        $owner = $this->createOwner();
        $typeId = $this->type(PromoTypeEnum::SIMPLE)->id;
        $promo = $this->createPromo($owner, $typeId);
        $kept = PromoActionButton::query()->findOrFail($promo->simple_action_button_id);
        $other = PromoActionButton::factory()->createOne(['is_active' => false]);
        $kept->update(['is_active' => false]);

        /** @var list<array<string, mixed>> $buttons */
        $buttons = $this->actingAs($owner)->get(route('promos.edit', $promo))->inertiaProps('simpleActionButtons');
        $this->assertSame([$kept->id], array_column($buttons, 'id'));

        $this->put(route('promos.update', $promo), [...$this->input($typeId), 'simple_action_button_id' => $kept->id])
            ->assertSessionHasNoErrors();
        $this->put(route('promos.update', $promo), [...$this->input($typeId), 'simple_action_button_id' => $other->id])
            ->assertSessionHasErrors(['simple_action_button_id' => 'Выбранный вариант кнопки недоступен. Обновите список.']);
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'simple_action_button_id' => $kept->id]);
    }

    public function test_type_made_in_the_admin_panel_is_saved_without_a_name_and_a_discount(): void
    {
        $type = PromoType::factory()->createOne();

        $promo = $this->createPromo($this->createOwner(), $type->id);

        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'promo_type_id' => $type->id,
            'type' => null,
            'discount' => null,
            'discount_amount' => null,
        ]);
    }

    public function test_saving_an_old_promo_links_it_and_settles_a_contradiction(): void
    {
        $owner = $this->createOwner();
        $promo = $this->createPromo($owner, $this->type(PromoTypeEnum::COUPON)->id);
        DB::table('promos')->where('id', $promo->id)->update(['promo_type_id' => null]);

        $this->updatePromo($owner, $promo, $this->openedTypeId($owner, $promo))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => $this->type(PromoTypeEnum::COUPON)->id, 'type' => 'Купон']);

        DB::table('promos')->where('id', $promo->id)->update(['type' => 'Подарок']);

        $this->updatePromo($owner, $promo, $this->openedTypeId($owner, $promo))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => $this->type(PromoTypeEnum::COUPON)->id, 'type' => 'Купон']);
    }

    public function test_switched_off_type_can_be_kept_but_not_chosen(): void
    {
        $owner = $this->createOwner();
        $gift = $this->type(PromoTypeEnum::GIFT);
        $coupon = $this->type(PromoTypeEnum::COUPON);
        $promo = $this->createPromo($owner, $gift->id);
        PromoType::query()->whereKey([$gift->id, $coupon->id])->update(['is_active' => false]);

        /** @var list<array<string, mixed>> $types */
        $types = $this->actingAs($owner)->get(route('promos.edit', $promo))->inertiaProps('promoTypes');
        $this->assertContains('gift', array_column($types, 'code'));
        $this->assertNotContains('coupon', array_column($types, 'code'));

        $this->updatePromo($owner, $promo, $gift->id)->assertSessionHasNoErrors();
        $this->updatePromo($owner, $promo, $coupon->id)
            ->assertSessionHasErrors(['promo_type_id' => 'Этот тип акции недоступен. Обновите страницу и выберите другой.']);
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => $gift->id]);
    }

    public function test_old_promo_without_a_link_keeps_a_switched_off_type(): void
    {
        $owner = $this->createOwner();
        $gift = $this->type(PromoTypeEnum::GIFT);
        $promo = $this->createPromo($owner, $gift->id);
        DB::table('promos')->where('id', $promo->id)->update(['promo_type_id' => null]);
        $gift->update(['is_active' => false]);

        $form = $this->actingAs($owner)->get(route('promos.edit', $promo))->assertOk();
        /** @var list<array<string, mixed>> $types */
        $types = $form->inertiaProps('promoTypes');
        $this->assertContains('gift', array_column($types, 'code'));

        $this->updatePromo($owner, $promo, $gift->id)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => $gift->id]);
    }

    public function test_button_text_is_required_for_a_type_that_has_it(): void
    {
        $this->actingAs($this->createOwner())
            ->post(route('promos.store'), [...$this->input($this->type(PromoTypeEnum::SIMPLE)->id), 'simple_action_button_id' => null])
            ->assertSessionHasErrors(['simple_action_button_id' => 'Выберите текст кнопки.']);
    }

    public function test_type_deleted_after_validation_is_not_replaced_with_another_one(): void
    {
        $owner = $this->createOwner();
        $type = PromoType::factory()->createOne();
        $type->delete();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIsOrContains('Этот тип акции недоступен. Обновите страницу и выберите другой.');

        CreatePromoAction::run(new CreatePromoData(
            userId: $owner->id,
            title: 'Синтетическая акция',
            promoTypeId: $type->id,
            description: 'Описание',
            conditions: 'Условия',
            durationDays: 7,
            categoryIds: [],
            cityIds: [],
        ));
    }

    #[DataProvider('copiedTypes')]
    public function test_copy_gets_the_type_that_the_source_shows(?PromoTypeEnum $link, ?string $name, ?PromoTypeEnum $copiedLink, ?string $copiedName): void
    {
        $owner = $this->createOwner();
        $source = $this->createPromo($owner, $this->type(PromoTypeEnum::SIMPLE)->id);
        DB::table('promos')->where('id', $source->id)->update([
            'promo_type_id' => $link === null ? null : $this->type($link)->id,
            'type' => $name,
        ]);

        $this->actingAs($owner)->post(route('promos.duplicate', $source))->assertSessionHasNoErrors();

        $copy = Promo::query()->latest('id')->firstOrFail();
        $this->assertNotSame($source->id, $copy->id);
        $this->assertDatabaseHas('promos', [
            'id' => $copy->id,
            'promo_type_id' => $copiedLink === null ? null : $this->type($copiedLink)->id,
            'type' => $copiedName,
            'discount' => '10%',
        ]);
    }

    public function test_copy_of_a_promo_with_a_type_made_in_the_admin_panel_has_no_name(): void
    {
        $owner = $this->createOwner();
        $type = PromoType::factory()->createOne();
        $source = $this->createPromo($owner, $type->id);
        DB::table('promos')->where('id', $source->id)->update(['type' => 'Купон']);

        $this->actingAs($owner)->post(route('promos.duplicate', $source))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promos', ['promo_type_id' => $type->id, 'type' => null]);
    }

    private function createPromo(User $owner, int $typeId): Promo
    {
        $this->actingAs($owner)
            ->post(route('promos.store'), $this->input($typeId))
            ->assertSessionHasNoErrors();

        return Promo::query()->whereBelongsTo($owner)->latest('id')->firstOrFail();
    }

    /**
     * @return TestResponse<Response>
     */
    private function updatePromo(User $owner, Promo $promo, int $typeId): TestResponse
    {
        return $this->actingAs($owner)->put(route('promos.update', $promo), $this->input($typeId));
    }

    private function openedTypeId(User $owner, Promo $promo): int
    {
        $typeId = $this->actingAs($owner)->get(route('promos.edit', $promo))->assertOk()->inertiaProps('promo.promo_type_id');
        $this->assertIsInt($typeId);

        return $typeId;
    }

    /**
     * @return array<string, mixed>
     */
    private function input(int $typeId): array
    {
        return [
            ...$this->validInput(),
            'promo_type_id' => $typeId,
            'discount' => ['amount' => 10, 'currency' => '%'],
            'cashback' => ['amount' => 300, 'currency' => '₽'],
        ];
    }
}
