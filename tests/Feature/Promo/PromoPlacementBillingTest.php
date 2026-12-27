<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Payment\CompensatePaymentAction;
use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoPlacementStatus;
use App\Enums\PromoType as PromoTypeEnum;
use App\Exceptions\InsufficientFundsException;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\PromoPlacement;
use App\Models\PromoSubmission;
use App\Models\TariffPlan;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Permission;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;

/**
 * Money, bonuses and places of the tariff plan from the form of the owner to the decision of a moderator.
 *
 * The owner has 1000 ₽ and a plan with one free place. Above it a day costs 3 ₽, or 10 ₽ in the banner.
 */
class PromoPlacementBillingTest extends PromoDatabaseTestCase
{
    use AssertsMoney;

    private User $owner;

    private User $moderator;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-01 12:00:00');
        /** @var User $owner */
        $owner = User::factory()
            ->withFunds(100000)
            ->for(TariffPlan::factory()->state(['ads_count' => 1, 'extra_ad_price' => 300, 'banner_price' => 1000]), 'tariffPlan')
            ->create(['bonus_balance' => 0]);
        $this->owner = $owner;
        $this->moderator = $this->createOwner();
        $this->moderator->givePermissionTo(Permission::findOrCreate('moderate promos', 'web'));
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function waysToSubmit(): array
    {
        return ['directly' => [false], 'through a draft' => [true]];
    }

    /**
     * @return array<string, array{array<string, mixed>, int}>
     */
    public static function changedOrders(): array
    {
        return [
            'more days' => [['duration_days' => 10], 3000],
            'fewer days' => [['duration_days' => 2], 600],
            'banner' => [['show_in_banner' => true], 7000],
            'more days in the banner' => [['duration_days' => 10, 'show_in_banner' => true], 10000],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function endingsBeforeThePublication(): array
    {
        return ['rejection' => ['reject'], 'withdrawal' => ['withdraw'], 'deletion' => ['delete']];
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function changesOfAFixedPlacement(): array
    {
        return [
            'days' => [['duration_days' => 10], 'duration_days'],
            'banner' => [['show_in_banner' => true], 'show_in_banner'],
        ];
    }

    #[DataProvider('waysToSubmit')]
    public function test_banner_above_the_free_limit_costs_the_same_on_every_way(bool $throughDraft): void
    {
        $this->takeFreePlace();
        $order = ['duration_days' => 7, 'show_in_banner' => true];

        $this->assertSame("70,00\u{A0}₽", $this->quote($order)->assertOk()->json('total'));
        $promo = $this->submitNewPromo($order, $throughDraft);

        $this->assertAccount(balance: 100000, reserved: 7000);
        $this->assertDatabaseMissing('payments', ['user_id' => $this->owner->id, 'type' => PaymentType::OUTGOING]);
        $this->assertSame(PromoModerationStatus::PENDING, $promo->moderation_status);
        $this->assertSame(1000, $promo->daily_cost?->toCents());
        $this->assertTrue($promo->payment_required);

        $this->decide('approve', $promo)->assertSessionHas('success', 'Акция одобрена');

        $this->assertAccount(balance: 93000, reserved: 0);
        $payment = Payment::query()->where('type', PaymentType::OUTGOING)->sole();
        $this->assertSame(7000, $payment->amount->toCents());
        $this->assertSame("Оплата размещения акции 'Синтетическая акция' на 7 дней", $payment->description);
        $this->assertDatabaseHas('promo_placements', [
            'id' => $promo->refresh()->placement_id,
            'promo_id' => $promo->id,
            'user_id' => $this->owner->id,
            'tariff_plan_id' => $this->owner->tariff_plan_id,
            'moderation_revision' => 1,
            'status' => 'settled',
            'cost_type' => 'banner',
            'daily_cost' => 1000,
            'money_amount' => 7000,
            'bonus_amount' => 0,
            'payment_id' => $payment->id,
        ]);
    }

    #[DataProvider('waysToSubmit')]
    public function test_promos_on_moderation_do_not_exceed_the_free_limit(bool $throughDraft): void
    {
        $this->assertNull($this->quote()->json('total'));
        $first = $this->submitNewPromo([], $throughDraft);
        $this->assertSame("21,00\u{A0}₽", $this->quote()->json('total'));
        $second = $this->submitNewPromo([], $throughDraft);

        $this->assertFalse($first->payment_required);
        $this->assertTrue($second->payment_required);
        $this->assertAccount(balance: 100000, reserved: 2100);
    }

    public function test_drafts_hold_neither_a_place_nor_money(): void
    {
        $this->takeFreePlace();
        $this->submitForm(['is_draft' => true, 'show_in_banner' => true])->assertSessionHasNoErrors();
        $this->submitForm(['is_draft' => true, 'show_in_banner' => true])->assertSessionHasNoErrors();

        $this->assertAccount(balance: 100000, reserved: 0);
        $this->assertDatabaseCount('promo_placements', 0);
        $this->assertSame("70,00\u{A0}₽", $this->quote(['show_in_banner' => true])->json('total'));
    }

    public function test_repeated_request_is_applied_once(): void
    {
        Storage::fake('public');
        $this->takeFreePlace();
        $input = [...$this->validInput(), ...$this->confirmedOrder(), 'is_draft' => false, 'submission_key' => 'create-1'];

        foreach (['first', 'repeated'] as $name) {
            $this->actingAs($this->owner)
                ->post(route('promos.store'), [...$input, 'photos' => [UploadedFile::fake()->image("{$name}.jpg")]])
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success', 'Акция успешно создана и отправлена на модерацию');
        }

        $promo = $this->latestPromo();
        $this->assertSame(2, $this->owner->promos()->count());
        $this->assertCount(1, $promo->photos);
        $this->assertCount(1, Storage::disk('public')->allFiles());
        $this->assertAccount(balance: 100000, reserved: 2100);

        $update = [...$this->validInput(), 'is_draft' => false, 'duration_days' => 10, 'submission_key' => 'update-1', ...$this->confirmedOrder(['duration_days' => 10], $promo)];
        $this->submitForm($update, $promo)->assertSessionHasNoErrors();
        $this->submitForm($update, $promo)->assertSessionHasNoErrors();

        $this->assertSame(2, $promo->refresh()->moderation_revision);
        $this->assertAccount(balance: 100000, reserved: 3000);
    }

    /**
     * The price is not a part of what the owner enters: the form asks for it again, and the first request has changed it.
     */
    public function test_repeated_request_with_a_newer_price_is_applied_once(): void
    {
        $input = [...$this->validInput(), 'is_draft' => false, 'submission_key' => 'create-1'];
        $this->submitForm([...$input, ...$this->confirmedOrder()])->assertSessionHasNoErrors();

        $this->submitForm([...$input, ...$this->confirmedOrder()])->assertSessionMissing('error')->assertSessionHas('success');

        $this->assertSame(1, $this->owner->promos()->count());
        $this->assertAccount(balance: 100000, reserved: 0);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[TestWith([['title' => 'Другое название']])]
    #[TestWith([['is_draft' => true]])]
    #[TestWith([['promo_code' => 'NEW']])]
    #[TestWith([['addresses' => [['address' => 'ул. Примерная, 1']]]])]
    public function test_other_data_under_the_key_of_a_processed_request_are_refused(array $changes): void
    {
        $input = [...$this->validInput(), 'is_draft' => false, 'promo_type_id' => $this->type(PromoTypeEnum::COUPON)->id, 'title' => 'Первое название', 'submission_key' => 'create-1'];
        $this->submitForm($input)->assertSessionHasNoErrors();

        $this->submitForm([...$input, ...$changes])
            ->assertRedirect(route('profile'))
            ->assertSessionMissing('success')
            ->assertSessionHas('error', 'Эта форма уже отправлена с другими данными, новые изменения не сохранены. Проверьте список акций.');

        $promo = $this->owner->promos()->sole();
        $this->assertSame('Первое название', $promo->name);
        $this->assertSame(PromoModerationStatus::PENDING, $promo->moderation_status);
    }

    #[TestWith(['discount', PromoTypeEnum::SIMPLE])]
    #[TestWith(['cashback', PromoTypeEnum::CASHBACK])]
    public function test_other_currency_under_the_key_of_a_processed_request_is_refused(string $field, PromoTypeEnum $type): void
    {
        $input = [...$this->validInput(), 'is_draft' => false, 'promo_type_id' => $this->type($type)->id, 'submission_key' => 'create-1'];
        $this->submitForm([...$input, $field => ['amount' => 10, 'currency' => '%']])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->submitForm([...$input, $field => ['amount' => 10, 'currency' => '₽']])->assertSessionHasNoErrors()->assertSessionMissing('success')->assertSessionHas('error');

        $this->assertSame(1, $this->owner->promos()->count());
    }

    public function test_other_photos_under_the_key_of_a_processed_request_are_refused(): void
    {
        Storage::fake('public');
        $input = [...$this->validInput(), 'is_draft' => false, 'submission_key' => 'create-1'];
        $this->submitForm([...$input, 'photos' => [UploadedFile::fake()->image('photo.jpg', 20, 20)]])->assertSessionHasNoErrors();

        $this->submitForm([...$input, 'photos' => [UploadedFile::fake()->image('photo.jpg', 30, 30)]])->assertSessionHas('error');

        $this->assertCount(1, $this->owner->promos()->sole()->photos);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_edited_promo_keeps_the_first_version_when_other_data_come_under_the_same_key(): void
    {
        $promo = $this->createDraft();
        $input = [...$this->validInput(), 'is_draft' => false, 'submission_key' => 'update-1'];
        $this->submitForm([...$input, 'title' => 'Первая правка'], $promo)->assertSessionHasNoErrors();

        $this->submitForm([...$input, 'title' => 'Вторая правка'], $promo)->assertSessionHas('error');

        $this->assertSame('Первая правка', $promo->refresh()->name);
        $this->assertSame(1, $promo->moderation_revision);
    }

    public function test_request_processed_before_the_data_were_compared_is_not_applied_again(): void
    {
        $promo = $this->submitNewPromo(['submission_key' => 'create-1']);
        PromoSubmission::query()->update(['payload_hash' => null]);

        $this->submitForm(['title' => 'Другое название', 'submission_key' => 'create-1'])->assertSessionHas('success');

        $this->assertSame([$promo->name], $this->owner->promos()->pluck('name')->all());
    }

    public function test_key_of_a_processed_request_is_not_accepted_for_anything_else(): void
    {
        $promo = $this->submitNewPromo(['submission_key' => 'create-1']);
        $draft = $this->createDraft();

        $this->submitForm(['title' => 'Другая', 'submission_key' => 'create-1'], $draft)->assertRedirect(route('profile'))->assertSessionHas('error');
        $this->assertSame(PromoModerationStatus::DRAFT, $draft->refresh()->moderation_status);

        $this->actingAs($this->owner)->delete(route('promos.destroy', $promo));
        $this->submitForm(['submission_key' => 'create-1'])->assertSessionHas('error');
        $this->assertSame([$draft->id], $this->owner->promos()->pluck('id')->all());

        /** @var User $other */
        $other = User::factory()->create();
        $this->actingAs($other)
            ->post(route('promos.store'), [...$this->validInput(), 'submission_key' => 'create-1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $other->promos()->count());
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('changedOrders')]
    public function test_other_days_or_banner_replace_the_reserve(array $changes, int $reserved): void
    {
        $this->takeFreePlace();
        $promo = $this->submitNewPromo();

        $this->submitChanges($promo, $changes)->assertSessionHasNoErrors();

        $this->assertAccount(balance: 100000, reserved: $reserved);
        $this->assertSame(
            [PromoPlacementStatus::RELEASED, PromoPlacementStatus::RESERVED],
            PromoPlacement::query()->where('promo_id', $promo->id)->orderBy('id')->pluck('status')->all(),
        );

        $this->decide('approve', $promo->refresh(), revision: 2);
        $this->assertAccount(balance: 100000 - $reserved, reserved: 0);
    }

    public function test_other_content_keeps_the_reserve_and_its_price(): void
    {
        $this->takeFreePlace();
        $promo = $this->submitNewPromo();
        $this->owner->tariffPlan?->update(['extra_ad_price' => 900]);

        $this->assertSame("21,00\u{A0}₽", $this->quote([], $promo)->json('total'));
        $this->submitForm(['title' => 'Новое название'], $promo)->assertSessionHasNoErrors();

        $this->assertAccount(balance: 100000, reserved: 2100);
        $placement = PromoPlacement::query()->sole();
        $this->assertSame(PromoPlacementStatus::RESERVED, $placement->status);
        $this->assertSame(2, $placement->moderation_revision);
    }

    /**
     * The first promo took the free place, so the later paid one must not make it paid.
     */
    public function test_promo_keeps_its_free_place_when_its_order_changes(): void
    {
        $first = $this->submitNewPromo();
        $this->submitNewPromo();

        $this->submitChanges($first, ['duration_days' => 30, 'show_in_banner' => true])->assertSessionHasNoErrors();

        $this->assertFalse($first->refresh()->payment_required);
        $this->assertTrue($first->show_on_home);
        $this->assertSame(30, $first->placement_days);
        $this->assertAccount(balance: 100000, reserved: 2100);
    }

    public function test_price_that_changed_since_it_was_shown_has_to_be_confirmed(): void
    {
        $this->takeFreePlace();
        $shown = $this->confirmedOrder();
        $this->owner->tariffPlan?->update(['extra_ad_price' => 900]);

        $this->submitForm($shown)->assertSessionHasErrors([
            'placement' => "Стоимость размещения: 63,00\u{A0}₽. Она изменилась или ещё не была показана. Проверьте расчёт и отправьте акцию ещё раз.",
        ]);
        $this->assertSame(1, $this->owner->promos()->count());
        $this->assertAccount(balance: 100000, reserved: 0);

        $this->submitForm($this->confirmedOrder())->assertSessionHasNoErrors();
        $this->assertAccount(balance: 100000, reserved: 6300);
    }

    /**
     * For example a page that was opened before the release.
     */
    public function test_form_that_shows_no_price_cannot_order_a_paid_placement(): void
    {
        $this->submitForm()->assertSessionHasNoErrors();
        $this->submitForm()->assertSessionHasErrors('placement');

        $this->assertSame(1, $this->owner->promos()->count());
    }

    #[DataProvider('endingsBeforeThePublication')]
    public function test_reserve_and_place_are_free_again_when_a_promo_is_not_published(string $ending): void
    {
        $this->owner->forceFill(['bonus_balance' => 5])->save();
        $running = $this->takeFreePlace();
        $promo = $this->submitNewPromo(['use_bonus_balance' => true]);
        $this->assertAccount(balance: 100000, reserved: 1600, bonuses: 5, reservedBonuses: 5);
        $running->delete();
        $this->assertSame("21,00\u{A0}₽", $this->quote()->json('total'));

        match ($ending) {
            'reject' => $this->decide('reject', $promo),
            'withdraw' => $this->submitForm(['is_draft' => true], $promo),
            default => $this->actingAs($this->owner)->delete(route('promos.destroy', $promo)),
        };

        $this->assertAccount(balance: 100000, reserved: 0, bonuses: 5);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(PromoPlacementStatus::RELEASED, PromoPlacement::query()->sole()->status);
        $this->assertNull($this->quote()->json('total'));

        $promo = $promo->fresh();
        $this->assertSame($ending === 'delete', $promo === null);
        $this->assertSame(0, $promo?->daily_cost?->toCents() ?? 0);
        $this->assertFalse($promo->payment_required ?? false);
    }

    public function test_promo_rejected_before_the_publication_is_priced_again(): void
    {
        $this->takeFreePlace();
        $promo = $this->submitNewPromo();
        $this->decide('reject', $promo);

        $this->submitForm([], $promo)->assertSessionHasErrors('placement');
        $this->submitChanges($promo, ['duration_days' => 10])->assertSessionHasNoErrors();
        $this->assertAccount(balance: 100000, reserved: 3000);

        $this->decide('approve', $promo, revision: 2);
        $this->assertAccount(balance: 97000, reserved: 0);
    }

    public function test_published_promo_is_not_charged_again(): void
    {
        $this->takeFreePlace();
        $promo = $this->submitNewPromo();
        $this->decide('approve', $promo);
        $this->assertAccount(balance: 97900, reserved: 0);

        $quote = $this->quote([], $promo)->assertOk();
        $this->assertNull($quote->json('total'));
        $this->assertSame('Размещение уже оформлено. Изменение содержания бесплатно.', $quote->json('explanation'));

        foreach ([['approve', false], ['reject', false], ['approve', true]] as $index => [$decision, $throughDraft]) {
            $this->travel(1)->days();

            if ($throughDraft) {
                $this->submitForm(['is_draft' => true], $promo)->assertSessionHasNoErrors();
            }

            $this->submitForm(['title' => "Правка {$index}"], $promo)->assertSessionHasNoErrors();
            $this->decide($decision, $promo, revision: $index + 2)->assertSessionMissing('error');
        }

        $this->assertAccount(balance: 97900, reserved: 0);
        $this->assertSame('2027-01-08 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
        $this->assertSame(PromoPlacementStatus::SETTLED, PromoPlacement::query()->sole()->status);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('changesOfAFixedPlacement')]
    public function test_days_and_banner_of_a_published_promo_do_not_change(array $changes, string $field): void
    {
        $promo = $this->submitNewPromo();
        $this->decide('approve', $promo);

        foreach ([true, false] as $isDraft) {
            $this->submitForm([...$changes, 'is_draft' => $isDraft], $promo)->assertSessionHasErrors($field);
        }

        $promo->refresh();
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->moderation_status);
        $this->assertSame(7, $promo->placement_days);
        $this->assertFalse($promo->show_on_home);
    }

    public function test_new_placement_of_a_completed_promo_is_paid_again(): void
    {
        $this->takeFreePlace(days: 60);
        $promo = $this->submitNewPromo();
        $this->decide('approve', $promo);
        $this->actingAs($this->owner)->post(route('promos.complete', $promo));

        $this->assertSame("50,00\u{A0}₽", $this->quote(['duration_days' => 5, 'show_in_banner' => true], $promo)->json('total'));
        $this->submitChanges($promo, ['duration_days' => 5, 'show_in_banner' => true])->assertSessionHasNoErrors();
        $this->decide('approve', $promo, revision: 2);

        $this->assertAccount(balance: 92900, reserved: 0);
        $this->assertSame([2100, 5000], PromoPlacement::query()->orderBy('id')->pluck('money_amount')->all());
    }

    /**
     * Its term goes on, and it returns to the site without a new price.
     */
    public function test_published_promo_taken_back_to_drafts_keeps_its_place(): void
    {
        $promo = $this->submitNewPromo();
        $this->decide('approve', $promo);
        $this->submitForm(['is_draft' => true], $promo)->assertSessionHasNoErrors();

        $this->assertSame("21,00\u{A0}₽", $this->quote()->json('total'));

        $this->travelTo('2027-01-08 12:00:00');
        $this->assertNull($this->quote()->json('total'));
    }

    public function test_reserved_bonuses_and_money_are_not_spent_twice(): void
    {
        $this->owner->forceFill(['bonus_balance' => 30])->save();
        $this->takeFreePlace();
        $first = $this->submitNewPromo(['use_bonus_balance' => true]);
        $second = $this->submitNewPromo(['use_bonus_balance' => true]);
        $this->assertAccount(balance: 100000, reserved: 1200, bonuses: 30, reservedBonuses: 30);

        $this->decide('approve', $second);
        $this->assertAccount(balance: 98800, reserved: 0, bonuses: 21, reservedBonuses: 21);
        $this->decide('approve', $first);
        $this->assertAccount(balance: 98800, reserved: 0, bonuses: 0);

        $this->assertNull(PromoPlacement::query()->where('promo_id', $first->id)->sole()->payment_id);
    }

    public function test_own_reserve_does_not_replace_money_that_is_gone(): void
    {
        $this->takeFreePlace();
        $promo = $this->submitNewPromo();
        $this->assertAccount(balance: 100000, reserved: 2100);
        $this->setAccount(balance: 1000, bonuses: 0);

        $this->assertSame("8,00\u{A0}₽", $this->quote(['duration_days' => 6], $promo)->json('shortage'));
        $this->submitChanges($promo, ['duration_days' => 6])
            ->assertSessionHasErrors(['balance' => "Недостаточно средств. Требуется: 18,00\u{A0}₽, доступно: 10,00\u{A0}₽"]);

        $this->assertSame(7, $promo->refresh()->placement_days);
        $this->assertSame(2100, $this->owner->refresh()->reservedBalance()->toCents());
    }

    public function test_own_reserve_does_not_replace_bonuses_that_are_gone(): void
    {
        $this->setAccount(balance: 100000, bonuses: 21);
        $this->takeFreePlace();
        $promo = $this->submitNewPromo(['use_bonus_balance' => true]);
        $this->assertAccount(balance: 100000, reserved: 0, bonuses: 21, reservedBonuses: 21);
        $this->setAccount(balance: 100000, bonuses: 10);

        $quote = $this->quote(['duration_days' => 6, 'use_bonus_balance' => true], $promo);

        $this->assertSame(['money' => 800, 'bonuses' => 10], ['money' => $quote->json('expected_money'), 'bonuses' => $quote->json('expected_bonuses')]);
    }

    public function test_reserved_money_is_not_available_for_anything_else(): void
    {
        $this->takeFreePlace();
        $this->submitNewPromo(['duration_days' => 30, 'show_in_banner' => true]);
        $this->assertAccount(balance: 100000, reserved: 30000);

        try {
            CreatePaymentAction::run(new PaymentData($this->owner->id, MoneyValueObject::fromCents(70001), PaymentType::OUTGOING, 'Списание'));
            $this->fail('The reserve was spent.');
        } catch (InsufficientFundsException $e) {
            $this->assertSame(70000, $e->available->toCents());
        }

        $this->owner->tariffPlan?->update(['extra_ad_price' => 10001]);
        $this->assertSame("0,07\u{A0}₽", $this->quote()->json('shortage'));
        $this->submitForm($this->confirmedOrder())
            ->assertSessionHasErrors(['balance' => "Недостаточно средств. Требуется: 700,07\u{A0}₽, доступно: 700,00\u{A0}₽"]);
        $this->assertAccount(balance: 100000, reserved: 30000);
    }

    /**
     * An administrator can lower the balance by a recalculation from the payments.
     */
    public function test_approval_without_the_reserved_money_changes_nothing(): void
    {
        $this->takeFreePlace();
        $promo = $this->submitNewPromo();
        $this->owner->forceFill(['balance' => 2099])->save();

        $this->decide('approve', $promo)->assertRedirect(route('profile'))->assertSessionHas('error');

        $this->assertSame(PromoModerationStatus::PENDING, $promo->refresh()->moderation_status);
        $this->assertNull($promo->started_at);
        $this->assertDatabaseCount('promo_moderation_decisions', 0);
        $this->assertSame(2100, $this->owner->refresh()->reservedBalance()->toCents());
    }

    public function test_failure_after_the_payment_returns_the_money_and_the_bonuses(): void
    {
        $this->owner->forceFill(['bonus_balance' => 5])->save();
        $this->takeFreePlace();
        $promo = $this->submitNewPromo(['use_bonus_balance' => true]);
        PromoPlacement::updating(static fn () => throw new LogicException('The placement cannot be saved.'));

        $this->withoutExceptionHandling()->assertThrows(fn () => $this->decide('approve', $promo), LogicException::class);

        $this->assertAccount(balance: 100000, reserved: 1600, bonuses: 5, reservedBonuses: 5);
        $this->assertSame(PromoModerationStatus::PENDING, $promo->refresh()->moderation_status);
    }

    public function test_failure_after_the_reserve_leaves_nothing_reserved(): void
    {
        $this->takeFreePlace();
        $order = $this->confirmedOrder();
        PromoPlacement::created(static fn () => throw new LogicException('The promo cannot be saved.'));

        $this->withoutExceptionHandling()->assertThrows(fn () => $this->submitForm($order), LogicException::class);

        $this->assertSame(1, $this->owner->promos()->count());
        $this->assertAccount(balance: 100000, reserved: 0);
    }

    public function test_banner_above_the_limit_of_the_plan_is_refused(): void
    {
        $this->submitNewPromo(['show_in_banner' => true]);

        $this->quote(['show_in_banner' => true])->assertJsonValidationErrorFor('show_in_banner');
        $this->submitForm(['show_in_banner' => true])->assertSessionHasErrors('show_in_banner');
        $this->submitForm(['show_in_banner' => true, 'is_draft' => true])->assertSessionHasNoErrors();
    }

    /**
     * The previous release charged a promo at the submission and kept no placement for it.
     */
    public function test_promo_paid_by_the_previous_release_is_not_charged_again(): void
    {
        $this->takeFreePlace();
        $promo = $this->createPromoPaidByThePreviousRelease();

        $this->assertNull($this->quote(['show_in_banner' => true], $promo)->json('total'));
        $this->submitForm(['show_in_banner' => true, 'title' => 'Правка'], $promo)->assertSessionHasNoErrors();
        $this->decide('reject', $promo, revision: 2);
        $this->submitForm(['show_in_banner' => true, 'is_draft' => true], $promo)->assertSessionHasNoErrors();
        $this->submitForm(['show_in_banner' => true], $promo)->assertSessionHasNoErrors();
        $this->decide('approve', $promo, revision: 3)->assertSessionHas('success', 'Акция одобрена');

        $promo->refresh();
        $this->assertTrue($promo->payment_required);
        $this->assertSame(1000, $promo->daily_cost?->toCents());
        $this->assertAccount(balance: 100000, reserved: 0);
        $this->assertDatabaseCount('promo_placements', 0);
    }

    public function test_promo_paid_by_the_previous_release_keeps_its_days_and_banner(): void
    {
        $promo = $this->createPromoPaidByThePreviousRelease();

        $this->submitForm(['show_in_banner' => true, 'duration_days' => 10], $promo)->assertSessionHasErrors('duration_days');
        $this->submitForm(['show_in_banner' => false], $promo)->assertSessionHasErrors('show_in_banner');
    }

    /**
     * It was sent before the reserves existed and nobody told its owner about a price.
     */
    public function test_free_request_of_the_previous_release_is_published_without_a_charge(): void
    {
        $this->takeFreePlace();
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create(['user_id' => $this->owner->id]);

        $this->decide('approve', $promo)->assertSessionHas('success', 'Акция одобрена');

        $this->assertAccount(balance: 100000, reserved: 0);
    }

    public function test_cancelled_payment_returns_the_bonuses_of_the_placement(): void
    {
        $this->owner->forceFill(['bonus_balance' => 5])->save();
        $this->takeFreePlace();
        $promo = $this->submitNewPromo(['use_bonus_balance' => true]);
        $this->decide('approve', $promo);
        $this->assertAccount(balance: 98400, reserved: 0, bonuses: 0);

        CompensatePaymentAction::run(Payment::query()->where('type', PaymentType::OUTGOING)->sole(), 'Ошибка', $this->moderator->id);

        $this->assertAccount(balance: 100000, reserved: 0, bonuses: 5);
        $this->assertSame(PromoPlacementStatus::REFUNDED, PromoPlacement::query()->sole()->status);
        $this->submitForm(['title' => 'Правка'], $promo)->assertSessionHasNoErrors();
        $this->assertAccount(balance: 100000, reserved: 0, bonuses: 5);
    }

    public function test_submission_calculates_the_price_once_and_sums_nothing(): void
    {
        $this->takeFreePlace();
        $order = $this->confirmedOrder();
        $calculations = 0;
        $sums = 0;
        DB::listen(static function (QueryExecuted $query) use (&$calculations, &$sums): void {
            $calculations += (int) (preg_match('/^select .show_on_home. from .promos./i', $query->sql) === 1);
            $sums += (int) (preg_match('/\bsum\(/i', $query->sql) === 1);
        });

        $this->submitForm($order)->assertSessionHasNoErrors();

        $this->assertSame(['calculations' => 1, 'sums' => 0], ['calculations' => $calculations, 'sums' => $sums]);
    }

    private function takeFreePlace(int $days = 30): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create([
            'user_id' => $this->owner->id,
            'show_on_home' => false,
            'available_till' => now()->addDays($days),
        ]);

        return $promo;
    }

    private function createPromoPaidByThePreviousRelease(): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create([
            'user_id' => $this->owner->id,
            'show_on_home' => true,
            'daily_cost' => 1000,
            'payment_required' => true,
            'placement_days' => 7,
        ]);

        return $promo;
    }

    /**
     * Sends a new promo with the price that the form has shown.
     *
     * @param  array<string, mixed>  $changes
     */
    private function submitNewPromo(array $changes = [], bool $throughDraft = false): Promo
    {
        if ($throughDraft) {
            $promo = $this->createDraft($changes);
            $this->submitChanges($promo, $changes)->assertSessionHasNoErrors();

            return $promo->refresh();
        }

        $this->submitForm([...$changes, ...$this->confirmedOrder($changes)])->assertSessionHasNoErrors();

        return $this->latestPromo();
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function createDraft(array $changes = []): Promo
    {
        $this->submitForm([...$changes, 'is_draft' => true])->assertSessionHasNoErrors();

        return $this->latestPromo();
    }

    private function latestPromo(): Promo
    {
        return Promo::query()->whereBelongsTo($this->owner)->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function submitChanges(Promo $promo, array $changes): TestResponse
    {
        return $this->submitForm([...$changes, ...$this->confirmedOrder($changes, $promo)], $promo);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function submitForm(array $changes = [], ?Promo $promo = null): TestResponse
    {
        $input = [...$this->validInput(), 'show_in_banner' => false, 'is_draft' => false, ...$changes];
        $this->actingAs($this->owner);

        return $promo === null
            ? $this->post(route('promos.store'), $input)
            : $this->put(route('promos.update', $promo), $input);
    }

    /**
     * The price in the form that the owner agrees with.
     *
     * @param  array<string, mixed>  $order
     * @return array{expected_money: mixed, expected_bonuses: mixed}
     */
    private function confirmedOrder(array $order = [], ?Promo $promo = null): array
    {
        $quote = $this->quote($order, $promo)->assertOk();

        return ['expected_money' => $quote->json('expected_money'), 'expected_bonuses' => $quote->json('expected_bonuses')];
    }

    /**
     * @param  array<string, mixed>  $order
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function quote(array $order = [], ?Promo $promo = null): TestResponse
    {
        $query = [
            'duration_days' => $order['duration_days'] ?? 7,
            'show_in_banner' => (int) (bool) ($order['show_in_banner'] ?? false),
            'use_bonus_balance' => (int) (bool) ($order['use_bonus_balance'] ?? false),
        ];

        return $this->actingAs($this->owner)->getJson($promo === null
            ? route('promos.placement-quote', $query)
            : route('promos.edit.placement-quote', ['promo' => $promo, ...$query]));
    }

    /**
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function decide(string $decision, Promo $promo, int $revision = 1): TestResponse
    {
        return $this->actingAs($this->moderator)->post(route("moderation.promos.{$decision}", $promo), [
            'revision' => $revision,
            ...($decision === 'reject' ? ['rejection_reason' => 'Недостоверная информация'] : []),
        ]);
    }

    /**
     * An administrator can take money back while it is reserved.
     */
    private function setAccount(int $balance, int $bonuses): void
    {
        $this->owner->refresh()->forceFill(['balance' => $balance, 'bonus_balance' => $bonuses])->save();
    }

    /**
     * The balance always has to match the payments.
     */
    private function assertAccount(int $balance, int $reserved, int $bonuses = 0, int $reservedBonuses = 0): void
    {
        $this->assertMoney($this->owner, balance: $balance, ledger: $balance);
        $this->assertSame(
            ['reserved' => $reserved, 'bonuses' => $bonuses, 'reservedBonuses' => $reservedBonuses],
            [
                'reserved' => $this->owner->reservedBalance()->toCents(),
                'bonuses' => $this->owner->bonus_balance,
                'reservedBonuses' => $this->owner->reservedBonuses(),
            ],
        );
    }
}
