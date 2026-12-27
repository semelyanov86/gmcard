<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Filament\Resources\PromoTypes\Pages\ListPromoTypes;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use App\Models\Promo;
use App\Models\PromoActionButton;
use App\Models\PromoType;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

class PromoAdminTypeTest extends PromoDatabaseTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    /**
     * @return array<string, array{PromoTypeEnum, list<string>}>
     */
    public static function visibleFields(): array
    {
        return [
            'simple' => [PromoTypeEnum::SIMPLE, ['discount', 'simple_action_button_id', 'code', 'free_delivery', 'free_delivery_from']],
            'coupon' => [PromoTypeEnum::COUPON, ['discount', 'code', 'free_delivery', 'free_delivery_from']],
            'gift' => [PromoTypeEnum::GIFT, ['discount', 'free_delivery', 'free_delivery_from']],
            'one plus one' => [PromoTypeEnum::ONE_PLUS_ONE, []],
            'two plus one' => [PromoTypeEnum::TWO_PLUS_ONE, []],
            'cashback' => [PromoTypeEnum::CASHBACK, ['discount']],
            'konkurs' => [PromoTypeEnum::KONKURS, ['discount', 'free_delivery', 'free_delivery_from']],
        ];
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function links(): array
    {
        return ['linked promo' => [true], 'old promo without a link' => [false]];
    }

    /**
     * @param  list<string>  $visibleFields
     */
    #[DataProvider('visibleFields')]
    public function test_form_shows_the_fields_of_the_type(PromoTypeEnum $type, array $visibleFields): void
    {
        $form = Livewire::test(CreatePromo::class)->fillForm(['promo_type_id' => $this->type($type)->id]);

        foreach (['discount', 'simple_action_button_id', 'code', 'free_delivery', 'free_delivery_from'] as $field) {
            in_array($field, $visibleFields, true)
                ? $form->assertFormFieldVisible($field)
                : $form->assertFormFieldHidden($field);
        }
    }

    #[DataProvider('everySystemType')]
    public function test_owner_opens_a_draft_created_in_the_admin_panel(PromoTypeEnum $type): void
    {
        $owner = $this->createOwner();

        $this->create($owner, $this->type($type)->id)->assertHasNoFormErrors();

        $promo = Promo::query()->sole();
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'type' => $type->label()]);
        $profile = $this->actingAs($owner)->get(route('profile', ['tab' => 'drafts']))->assertOk();
        $this->assertSame($type->label(), $profile->inertiaProps('promos.0.type'));
        $this->assertSame("/storage/promo-types/{$type->value}.png", $profile->inertiaProps('promos.0.promoTypeIcon'));
        $form = $this->get(route('promos.edit', $promo))->assertOk();
        $this->assertSame($this->type($type)->id, $form->inertiaProps('promo.promo_type_id'));
    }

    public function test_owner_opens_a_draft_of_a_type_made_in_the_admin_panel(): void
    {
        $owner = $this->createOwner();
        $type = PromoType::factory()->createOne(['name' => 'Розыгрыш']);

        $this->create($owner, $type->id)->assertHasNoFormErrors();

        $profile = $this->actingAs($owner)->get(route('profile', ['tab' => 'drafts']))->assertOk();
        $this->assertSame('Розыгрыш', $profile->inertiaProps('promos.0.type'));
        $this->get(route('promos.edit', Promo::query()->sole()))->assertOk();
    }

    public function test_button_text_chosen_in_the_admin_panel_is_saved(): void
    {
        $button = PromoActionButton::factory()->createOne();

        $this->create($this->createOwner(), $this->type(PromoTypeEnum::SIMPLE)->id, ['simple_action_button_id' => $button->id])
            ->assertHasNoFormErrors();

        $this->assertSame($button->id, Promo::query()->sole()->simple_action_button_id);
    }

    public function test_change_of_the_type_updates_the_name_and_clears_a_discount_that_the_new_type_has_not(): void
    {
        $promo = $this->createPromo(PromoTypeEnum::SIMPLE, ['discount' => '10%', 'discount_amount' => 10, 'discount_currency' => 'PCT']);

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['promo_type_id' => $this->type(PromoTypeEnum::COUPON)->id])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'type' => 'Купон', 'discount' => '10%', 'discount_amount' => 10]);

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['promo_type_id' => $this->type(PromoTypeEnum::ONE_PLUS_ONE)->id])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'promo_type_id' => $this->type(PromoTypeEnum::ONE_PLUS_ONE)->id,
            'type' => 'Один плюс один',
            'discount' => null,
            'discount_amount' => null,
            'discount_currency' => null,
        ]);
    }

    public function test_change_of_the_type_clears_the_other_fields_that_the_new_type_has_not(): void
    {
        $promo = $this->createPromo(PromoTypeEnum::SIMPLE, [
            'code' => 'SYNTH',
            'simple_action_button_id' => PromoActionButton::factory()->createOne()->id,
            'free_delivery' => true,
            'free_delivery_from' => MoneyValueObject::fromCents(100000),
        ]);

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['promo_type_id' => $this->type(PromoTypeEnum::GIFT)->id])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'code' => null,
            'simple_action_button_id' => null,
            'free_delivery' => true,
            'free_delivery_from' => 100000,
        ]);

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['promo_type_id' => $this->type(PromoTypeEnum::CASHBACK)->id])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'free_delivery' => false, 'free_delivery_from' => 0]);
    }

    public function test_discount_entered_in_the_admin_panel_is_found_by_the_filter(): void
    {
        $this->create($this->createOwner(), $this->type(PromoTypeEnum::SIMPLE)->id, ['discount' => 'до 50%'])->assertHasNoFormErrors();
        $created = Promo::query()->sole();
        $changed = $this->createPromo(PromoTypeEnum::SIMPLE, ['discount' => '10%', 'discount_amount' => 10, 'discount_currency' => 'PCT']);

        Livewire::test(EditPromo::class, ['record' => $changed->id])
            ->fillForm(['discount' => '1 500₽'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('promos', ['id' => $created->id, 'discount' => 'до 50%', 'discount_amount' => 50, 'discount_currency' => 'PCT']);
        $this->assertDatabaseHas('promos', ['id' => $changed->id, 'discount' => '1 500₽', 'discount_amount' => 1500, 'discount_currency' => 'RUB']);
    }

    public function test_change_to_a_type_with_a_cashback_keeps_the_discount_as_the_cashback(): void
    {
        $promo = $this->createPromo(PromoTypeEnum::SIMPLE, ['discount' => '10%', 'discount_amount' => 10, 'discount_currency' => 'PCT']);

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['promo_type_id' => $this->type(PromoTypeEnum::CASHBACK)->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'type' => 'Кэшбэк', 'discount' => '10%', 'discount_amount' => 10]);
    }

    #[DataProvider('links')]
    public function test_saving_without_a_change_of_the_type_keeps_a_stored_discount(bool $isLinked): void
    {
        $promo = $this->createPromo(PromoTypeEnum::ONE_PLUS_ONE, ['discount' => '10%', 'discount_amount' => 10, 'discount_currency' => 'PCT']);

        if (! $isLinked) {
            DB::table('promos')->where('id', $promo->id)->update(['promo_type_id' => null]);
        }

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->fillForm(['name' => 'Новое название'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('promos', [
            'id' => $promo->id,
            'name' => 'Новое название',
            'promo_type_id' => $this->type(PromoTypeEnum::ONE_PLUS_ONE)->id,
            'discount' => '10%',
            'discount_amount' => 10,
        ]);
    }

    public function test_switched_off_button_text_can_be_kept_but_not_chosen(): void
    {
        $button = PromoActionButton::factory()->createOne(['is_active' => false]);
        $promo = $this->createPromo(PromoTypeEnum::SIMPLE, ['simple_action_button_id' => $button->id]);

        Livewire::test(EditPromo::class, ['record' => $promo->id])->call('save')->assertHasNoFormErrors();
        $this->create($this->createOwner(), $this->type(PromoTypeEnum::SIMPLE)->id, ['simple_action_button_id' => $button->id])
            ->assertHasFormErrors(['simple_action_button_id']);

        $this->assertSame($button->id, $promo->refresh()->simple_action_button_id);
    }

    public function test_form_opens_an_old_promo_without_a_link_with_its_type(): void
    {
        $promo = $this->createPromo(PromoTypeEnum::GIFT);
        DB::table('promos')->where('id', $promo->id)->update(['promo_type_id' => null]);

        Livewire::test(EditPromo::class, ['record' => $promo->id])
            ->assertFormSet(['promo_type_id' => $this->type(PromoTypeEnum::GIFT)->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => $this->type(PromoTypeEnum::GIFT)->id, 'type' => 'Подарок']);
    }

    public function test_list_names_the_type_of_a_promo_without_a_link(): void
    {
        $promo = $this->createPromo(PromoTypeEnum::GIFT);
        DB::table('promos')->where('id', $promo->id)->update(['promo_type_id' => null]);

        Livewire::test(ListPromos::class)->assertTableColumnStateSet('promoType.name', 'Подарок', $promo->refresh());
    }

    public function test_code_of_a_system_type_cannot_be_changed_in_the_admin_panel(): void
    {
        $type = $this->type(PromoTypeEnum::GIFT);

        Livewire::test(ListPromoTypes::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($type))
            ->mountAction(TestAction::make(EditAction::class)->table($type))
            ->assertFormFieldDisabled('code')
            ->setActionData(['code' => 'present', 'name' => 'Подарок к заказу', 'icon' => null])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('promo_types', ['id' => $type->id, 'code' => 'gift', 'name' => 'Подарок к заказу']);
    }

    public function test_type_made_in_the_admin_panel_can_be_changed_and_deleted_there(): void
    {
        $type = PromoType::factory()->createOne();

        $list = Livewire::test(ListPromoTypes::class)
            ->mountAction(TestAction::make(EditAction::class)->table($type))
            ->assertFormFieldEnabled('code')
            ->setActionData(['code' => 'raffle'])
            ->callMountedAction()
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('promo_types', ['id' => $type->id, 'code' => 'raffle']);

        $list->callAction(TestAction::make(DeleteAction::class)->table($type));
        $this->assertDatabaseMissing('promo_types', ['id' => $type->id]);
    }

    public function test_code_of_a_system_type_cannot_be_changed_in_the_code(): void
    {
        $this->expectException(LogicException::class);

        $this->type(PromoTypeEnum::GIFT)->update(['code' => 'present']);
    }

    public function test_system_type_cannot_be_deleted_in_the_code(): void
    {
        $this->expectException(LogicException::class);

        $this->type(PromoTypeEnum::GIFT)->delete();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return Testable<CreatePromo>
     */
    private function create(User $owner, int $typeId, array $input = []): Testable
    {
        return Livewire::test(CreatePromo::class)
            ->fillForm(['promo_type_id' => $typeId])
            ->fillForm([
                'name' => 'Черновик из админки',
                'user_id' => $owner->id,
                'description' => 'Описание',
                'extra_conditions' => 'Условия',
                'available_till' => '2027-01-31 12:00:00',
                ...$input,
            ])
            ->call('create');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPromo(PromoTypeEnum $type, array $attributes = []): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['type' => $type, 'user_id' => $this->createOwner()->id, ...$attributes]);

        return $promo;
    }
}
