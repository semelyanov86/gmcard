<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Enums\TariffPeriod;
use App\Enums\TariffRequestStatus;
use App\Models\TariffPlan;
use App\Models\TariffPromoCode;
use App\Models\TariffRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use InertiaUI\Modal\ModalServiceProvider;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The plan "pro" costs 200 ₽ for a month and 150 ₽ a month for a year.
 */
class TariffRequestTest extends TestCase
{
    use RefreshDatabase;

    private TariffPlan $free;

    private TariffPlan $pro;

    private User $user;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        $this->free = TariffPlan::factory()->createOne(['slug' => 'free', 'name' => 'Free', 'price' => 0]);
        $this->pro = TariffPlan::factory()->createOne(['slug' => 'pro', 'name' => 'Pro', 'price' => 20000, 'yearly_monthly_price' => 15000]);
        /** @var User $user */
        $user = User::factory()->withFunds(100000)->create(['tariff_plan_id' => null]);
        $this->user = $user;
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedCodes(): array
    {
        $unknown = 'Такого промокода нет или он уже не действует.';

        return [
            'switched off' => [['is_active' => false], $unknown],
            'not started' => [['starts_at' => '2027-01-03 12:00:01'], $unknown],
            'ended this second' => [['ends_at' => '2027-01-03 12:00:00'], $unknown],
            'for another period' => [['period' => TariffPeriod::YEAR], 'Промокод не действует для этого тарифа или срока.'],
        ];
    }

    /**
     * @return array<string, array{string, int|null, int, int}>
     */
    public static function prices(): array
    {
        return [
            'month' => ['month', null, 20000, 20000],
            'whole year' => ['year', null, 180000, 180000],
            'month with a discount' => ['month', 25, 20000, 15000],
            'whole year with a discount' => ['year', 10, 180000, 162000],
            'free of charge' => ['month', 100, 20000, 0],
        ];
    }

    #[DataProvider('prices')]
    public function test_request_keeps_the_price_that_was_shown(string $period, ?int $discount, int $fullTotal, int $total): void
    {
        $code = $discount === null ? null : $this->createCode(['discount_percent' => $discount])->code;

        $shown = $this->quote(['period' => $period, 'promo_code' => $code])->assertOk()->json('expected_total');
        $this->send(['period' => $period, 'promo_code' => $code, 'expected_total' => $shown])
            ->assertRedirect(route('tarif.plans'))
            ->assertSessionHas('success')
            ->assertInertiaFlash(ModalServiceProvider::FLASH_CLOSE, 'top');

        $this->assertSame($total, $shown);
        $request = $this->user->tariffRequests()->sole();
        $this->assertSame(TariffRequestStatus::PENDING, $request->status);
        $this->assertSame($period, $request->period?->value);
        $this->assertSame([$fullTotal, $total, $code, $discount], [$request->full_total, $request->total, $request->promo_code, $request->discount_percent]);
    }

    public function test_request_changes_neither_the_plan_nor_the_balance(): void
    {
        $this->send(['period' => 'month', 'expected_total' => 20000])->assertSessionHasNoErrors();

        $this->assertNull($this->user->refresh()->tariff_plan_id);
        $this->assertSame(100000, $this->user->balance?->toCents());
        $this->assertSame(1, $this->user->payments()->count());
    }

    public function test_later_price_and_discount_do_not_change_a_sent_request(): void
    {
        $code = $this->createCode(['discount_percent' => 50]);
        $this->send(['period' => 'month', 'promo_code' => $code->code, 'expected_total' => 10000])->assertSessionHasNoErrors();

        $this->pro->update(['price' => 90000, 'name' => 'Другой']);
        $code->delete();

        $request = $this->user->tariffRequests()->sole();
        $this->assertSame(['Pro', 10000, $code->code, 50], [$request->plan_name, $request->total, $request->promo_code, $request->discount_percent]);
    }

    public function test_price_changed_after_it_was_shown_has_to_be_seen_first(): void
    {
        $this->pro->update(['price' => 30000]);

        $this->send(['period' => 'month', 'expected_total' => 20000])
            ->assertSessionHasErrors(['expected_total' => "Стоимость изменилась: теперь 300,00\u{A0}₽. Проверьте её и отправьте заявку ещё раз."]);

        $this->assertDatabaseCount('tariff_requests', 0);
    }

    public function test_repeated_request_is_applied_once(): void
    {
        $code = $this->createCode(['once_per_user' => true, 'max_uses' => 1]);
        $request = ['period' => 'month', 'promo_code' => $code->code, 'expected_total' => 16000];

        $this->send($request)->assertSessionHasNoErrors();
        $this->send($request)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tariff_requests', 1);
    }

    public function test_another_request_replaces_the_one_that_waits(): void
    {
        $this->send(['period' => 'month', 'expected_total' => 20000])->assertSessionHasNoErrors();
        $this->send(['period' => 'year', 'expected_total' => 180000])->assertSessionHasNoErrors();

        $this->assertSame(
            ['month' => TariffRequestStatus::CANCELLED, 'year' => TariffRequestStatus::PENDING],
            $this->user->tariffRequests()->get()->mapWithKeys(static fn (TariffRequest $request): array => [(string) $request->period?->value => $request->status])->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $limits
     */
    #[DataProvider('refusedCodes')]
    public function test_code_outside_its_limits_is_refused(array $limits, string $message): void
    {
        $code = $this->createCode($limits);
        $request = ['period' => 'month', 'promo_code' => $code->code, 'expected_total' => 16000];

        $this->quote($request)->assertJsonValidationErrors(['promo_code' => $message]);
        $this->send($request)->assertSessionHasErrors(['promo_code' => $message]);

        $this->assertDatabaseCount('tariff_requests', 0);
    }

    public function test_code_works_until_its_end_and_from_its_start(): void
    {
        $code = $this->createCode(['starts_at' => '2027-01-03 12:00:00', 'ends_at' => '2027-01-03 12:00:01', 'period' => TariffPeriod::MONTH]);

        $this->quote(['period' => 'month', 'promo_code' => " {$code->code} "])->assertOk()->assertExactJson([
            'total' => "160,00\u{A0}₽",
            'full_total' => "200,00\u{A0}₽",
            'promo_code' => $code->code,
            'discount_percent' => 20,
            'expected_total' => 16000,
        ]);
    }

    public function test_code_is_accepted_in_lower_case(): void
    {
        $this->createCode(['code' => 'WINTER-27']);

        $this->quote(['period' => 'month', 'promo_code' => 'winter-27'])->assertOk()->assertJsonPath('promo_code', 'WINTER-27');
    }

    public function test_code_works_only_for_its_plans(): void
    {
        $expert = TariffPlan::factory()->createOne(['slug' => 'expert', 'price' => 60000]);
        $code = $this->createCode();
        $message = 'Промокод не действует для этого тарифа или срока.';

        $this->quote(['period' => 'month', 'promo_code' => $code->code], $expert)->assertJsonValidationErrors(['promo_code' => $message]);
        $code->plans()->sole()->delete();

        // Nothing is left in the list, and the code does not start to work for the others.
        $this->quote(['period' => 'month', 'promo_code' => $code->code], $expert)->assertJsonValidationErrors(['promo_code' => $message]);
    }

    /**
     * A rejected and a withdrawn request give the use back.
     */
    public function test_total_limit_counts_waiting_and_connected_requests(): void
    {
        $code = $this->createCode(['max_uses' => 2]);
        $request = ['period' => 'month', 'promo_code' => $code->code];

        foreach ([TariffRequestStatus::PENDING, TariffRequestStatus::REJECTED, TariffRequestStatus::CANCELLED] as $status) {
            TariffRequest::factory()->create(['tariff_promo_code_id' => $code->id, 'status' => $status]);
        }

        $this->quote($request)->assertOk();
        TariffRequest::factory()->create(['tariff_promo_code_id' => $code->id, 'status' => TariffRequestStatus::CONNECTED]);

        $this->quote($request)->assertJsonValidationErrors(['promo_code' => 'Этот промокод уже использован максимальное число раз.']);
    }

    public function test_code_for_one_use_is_not_given_to_the_same_person_again(): void
    {
        $code = $this->createCode(['once_per_user' => true]);
        $request = ['period' => 'month', 'promo_code' => $code->code];
        $used = TariffRequest::factory()->createOne([
            'user_id' => $this->user->id,
            'tariff_promo_code_id' => $code->id,
            'status' => TariffRequestStatus::CONNECTED,
        ]);

        $this->quote($request)->assertJsonValidationErrors(['promo_code' => 'Вы уже использовали этот промокод.']);
        $this->actingAs(User::factory()->createOne())->get($this->quoteUrl($request))->assertOk();

        $used->update(['status' => TariffRequestStatus::REJECTED]);
        $this->quote($request)->assertOk();
    }

    public function test_plan_without_a_price_is_requested_without_a_period_and_a_code(): void
    {
        $this->pro->update(['price' => 0, 'yearly_monthly_price' => null]);

        $this->quote(['promo_code' => $this->createCode()->code])->assertJsonValidationErrors(['promo_code' => 'К этому тарифу промокод не применяется: у него нет цены.']);
        $this->send([])->assertSessionHasNoErrors();

        $request = $this->user->tariffRequests()->sole();
        $this->assertSame([null, null], [$request->period, $request->total]);
    }

    public function test_paid_plan_can_be_left_for_the_free_one(): void
    {
        $this->user->forceFill(['tariff_plan_id' => $this->pro->id])->save();

        $this->send(['expected_total' => 0], $this->free)->assertSessionHasNoErrors();

        $this->assertSame(0, $this->user->tariffRequests()->sole()->total);
    }

    public function test_plan_that_already_applies_is_not_requested(): void
    {
        $this->send(['expected_total' => 0], $this->free)->assertSessionHasErrors(['plan' => 'Этот тариф у вас уже действует.']);

        $this->assertDatabaseCount('tariff_requests', 0);
    }

    public function test_period_that_the_plan_does_not_have_is_refused(): void
    {
        $this->pro->update(['yearly_monthly_price' => null]);

        $this->send(['period' => 'year', 'expected_total' => 180000])->assertSessionHasErrors('period');
        $this->send(['expected_total' => 20000])->assertSessionHasErrors('period');

        $this->assertDatabaseCount('tariff_requests', 0);
    }

    public function test_window_opens_with_the_choice_of_the_page(): void
    {
        $this->actingAs($this->user)
            ->get(route('tariff.requests.create', ['tariffPlan' => 'pro', 'period' => 'year', 'promo_code' => 1]))
            ->assertModal('Modals/TariffRequestModal', '/tariff/plans')
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('plan_slug', 'pro')
                ->where('is_current', false)
                ->where('period', 'year')
                ->where('has_promo_code', true)
                ->where('price.expected_total', 180000)
                ->where('pending_request', null)
                ->has('offers', 2));
    }

    public function test_guest_signs_in_and_returns_to_the_window(): void
    {
        $url = route('tariff.requests.create', ['tariffPlan' => 'pro', 'period' => 'year']);

        $this->get($url)->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $this->user->email, 'password' => 'password'])->assertRedirect($url);

        // The page beneath the window is not the login page that the browser comes from.
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => Inertia::getVersion(), 'Referer' => route('login')])
            ->get($url)
            ->assertOk()
            ->assertJsonPath('component', 'Modals/TariffRequestModal')
            ->assertJsonPath('props._inertiaui_modal.baseUrl', '/tariff/plans');
    }

    public function test_guest_sends_nothing(): void
    {
        $this->post(route('tariff.requests.store', 'pro'), ['period' => 'month', 'expected_total' => 20000])->assertRedirect(route('login'));
        $this->getJson(route('tariff.requests.quote', 'pro'))->assertUnauthorized();

        $this->assertDatabaseCount('tariff_requests', 0);
    }

    public function test_only_the_author_withdraws_a_request(): void
    {
        $this->send(['period' => 'month', 'expected_total' => 20000])->assertSessionHasNoErrors();
        $request = $this->user->tariffRequests()->sole();

        $this->actingAs(User::factory()->createOne())->delete(route('tariff.requests.destroy', $request))->assertForbidden();
        $this->assertTrue($request->refresh()->isPending());

        $this->actingAs($this->user)->delete(route('tariff.requests.destroy', $request))->assertRedirect(route('tarif.plans'))->assertSessionHas('success');
        $this->assertSame(TariffRequestStatus::CANCELLED, $request->refresh()->status);
    }

    public function test_processed_request_is_not_withdrawn(): void
    {
        $request = TariffRequest::factory()->createOne(['user_id' => $this->user->id, 'status' => TariffRequestStatus::CONNECTED]);

        $this->actingAs($this->user)->delete(route('tariff.requests.destroy', $request))
            ->assertRedirect(route('tarif.plans'))
            ->assertSessionHas('error', 'Заявка уже обработана или отменена. Проверьте обновлённый список.');

        $this->assertSame(TariffRequestStatus::CONNECTED, $request->refresh()->status);
    }

    public function test_codes_cannot_be_guessed_without_a_limit(): void
    {
        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->quote(['period' => 'month', 'promo_code' => "GUESS-{$attempt}"])->assertUnprocessable();
        }

        $this->quote(['period' => 'month', 'promo_code' => 'GUESS-31'])->assertTooManyRequests();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createCode(array $attributes = []): TariffPromoCode
    {
        $code = TariffPromoCode::factory()->createOne($attributes);
        $code->plans()->attach($this->pro);

        return $code;
    }

    /**
     * @param  array<string, mixed>  $order
     */
    private function quoteUrl(array $order, ?TariffPlan $plan = null): string
    {
        return route('tariff.requests.quote', ['tariffPlan' => $plan ?? $this->pro, ...$order]);
    }

    /**
     * @param  array<string, mixed>  $order
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function quote(array $order, ?TariffPlan $plan = null): TestResponse
    {
        return $this->actingAs($this->user)->getJson($this->quoteUrl($order, $plan));
    }

    /**
     * @param  array<string, mixed>  $order
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function send(array $order, ?TariffPlan $plan = null): TestResponse
    {
        return $this->actingAs($this->user)->post(route('tariff.requests.store', $plan ?? $this->pro), $order);
    }
}
