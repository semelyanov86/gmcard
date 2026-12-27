<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Enums\PaymentType;
use App\Filament\Widgets\AttentionWidget;
use App\Filament\Widgets\EndingPromosWidget;
use App\Filament\Widgets\LatestTariffRequestsWidget;
use App\Filament\Widgets\MetricsWidget;
use App\Filament\Widgets\PaymentsChart;
use App\Filament\Widgets\RegistrationsChart;
use App\Filament\Widgets\UsersByPlanChart;
use App\Models\CrmSync;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\TariffPlan;
use App\Models\TariffRequest;
use App\Models\User;
use App\Services\Panel\DailyTotals;
use App\ValueObjects\MoneyValueObject;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class DashboardTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    private const array PROMO_WIDGETS = [AttentionWidget::class, MetricsWidget::class, EndingPromosWidget::class];

    private const array ADMINISTRATOR_WIDGETS = [
        RegistrationsChart::class,
        UsersByPlanChart::class,
        PaymentsChart::class,
        LatestTariffRequestsWidget::class,
    ];

    public function test_administrator_sees_every_block(): void
    {
        $this->actingAs($this->createActor('an admin'));

        $this->get((string) Filament::getPanel('admin')?->getUrl())->assertOk();

        foreach ([...self::PROMO_WIDGETS, ...self::ADMINISTRATOR_WIDGETS] as $widget) {
            $this->assertTrue($widget::canView(), $widget);
            Livewire::test($widget)->assertOk();
        }
    }

    public function test_moderator_sees_only_promos(): void
    {
        $this->actingAs($this->createActor('a moderator'));

        $this->get((string) Filament::getPanel('admin')?->getUrl())->assertOk();

        Livewire::test(AttentionWidget::class)
            ->assertSee('Акции на модерации')
            ->assertDontSee(['Заявки на тариф', 'Ошибки отправки в CRM']);
        Livewire::test(MetricsWidget::class)
            ->assertSee('Действующие акции')
            ->assertDontSee(['Новые пользователи', 'Поступления', 'Списания']);
        Livewire::test(EndingPromosWidget::class)->assertOk();

        foreach (self::ADMINISTRATOR_WIDGETS as $widget) {
            Livewire::test($widget)->assertForbidden();
        }
    }

    public function test_cancelled_payments_do_not_change_the_sums(): void
    {
        $this->travelTo('2026-12-20 12:00:00');
        $user = User::factory()->create();
        $this->createPayment($user, PaymentType::INCOMING, 150_000, '2026-12-10 12:00:00');
        $this->createPayment($user, PaymentType::INCOMING, 100_000, '2026-11-10 12:00:00');
        $mistake = $this->createPayment($user, PaymentType::INCOMING, 7_770_000, '2026-12-11 12:00:00');
        $this->createPayment($user, PaymentType::OUTGOING, 7_770_000, '2026-12-12 12:00:00', $mistake);
        $this->actingAs($this->createActor('an admin'));

        Livewire::test(MetricsWidget::class)
            ->assertSee(MoneyValueObject::fromCents(150_000)->toDisplayValue())
            ->assertSee('+50% к прошлым 30 дням')
            ->assertDontSee(MoneyValueObject::fromCents(7_770_000)->toDisplayValue());
        $this->assertSame(150_000, array_sum(resolve(DailyTotals::class)->get(Payment::query()->standing(), 'payment_date', 'amount')));
    }

    public function test_day_of_a_chart_starts_at_midnight_in_moscow(): void
    {
        $this->travelTo('2026-12-20 12:00:00');

        foreach (['2026-12-18 20:59:59', '2026-12-18 21:00:00', '2026-12-19 20:59:59', '2026-11-20 20:59:59'] as $moment) {
            User::factory()->create(['created_at' => $moment]);
        }

        $totals = resolve(DailyTotals::class)->get(User::query(), 'created_at');

        $this->assertCount(30, $totals);
        $this->assertSame('21.11', array_key_first($totals));
        $this->assertSame('20.12', array_key_last($totals));
        $this->assertSame(['18.12' => 1, '19.12' => 2], array_filter($totals));
    }

    public function test_number_of_queries_does_not_depend_on_the_number_of_records(): void
    {
        $administrator = $this->createActor('an admin');
        $this->createRecords();
        // The first request also reads the permissions, which are cached after that.
        $this->countQueries($administrator);
        $few = $this->countQueries($administrator);

        for ($i = 0; $i < 4; $i++) {
            $this->createRecords();
        }

        $this->assertSame($few, $this->countQueries($administrator));
    }

    private function createPayment(User $user, PaymentType $type, int $cents, string $date, ?Payment $compensates = null): Payment
    {
        /** @var Payment $payment */
        $payment = Payment::factory()->create([
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $cents,
            'payment_date' => $date,
            'compensates_payment_id' => $compensates?->id,
        ]);

        return $payment;
    }

    private function createRecords(): void
    {
        $user = User::factory()->create(['tariff_plan_id' => TariffPlan::factory()]);
        Promo::factory()->active()->create(['user_id' => $user->id]);
        Promo::factory()->pending()->create(['user_id' => $user->id]);
        TariffRequest::factory()->create(['user_id' => $user->id]);
        CrmSync::factory()->failed()->create(['user_id' => $user->id]);
        Payment::factory()->create(['user_id' => $user->id, 'payment_date' => now()->subDay()]);
    }

    private function countQueries(User $administrator): int
    {
        $this->actingAs($administrator);
        DB::flushQueryLog();
        DB::enableQueryLog();

        foreach ([...self::PROMO_WIDGETS, ...self::ADMINISTRATOR_WIDGETS] as $widget) {
            Livewire::test($widget)->assertOk();
        }

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
