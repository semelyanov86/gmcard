<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Enums\PaymentType;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Models\Payment;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\AssertsMoney;
use Tests\TestCase;

class PaymentAdminTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;

    private User $admin;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'admin', 'moderator'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->admin = $this->actingAsRole('admin');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refusedCharges(): array
    {
        return [
            'more than the balance' => ['100.01', 'Недостаточно средств: нельзя списать больше, чем доступно на счёте.'],
            'zero' => ['0', 'Сумма платежа должна быть больше нуля.'],
        ];
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function roles(): array
    {
        return [
            'super admin' => ['super-admin', true],
            'admin' => ['admin', true],
            'moderator' => ['moderator', false],
        ];
    }

    public function test_deposit_reaches_the_balance(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        $this->fillPayment($user, '100')->call('create')->assertHasNoFormErrors();

        $payment = Payment::query()->sole();
        $this->assertSame($payment->id, $payment->transaction_id);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'user_id' => $user->id,
            'amount' => 10000,
            'type' => 'Поступление',
            // Entered in the time of Moscow.
            'payment_date' => '2026-12-25 07:00:00',
            'author_id' => $this->admin->id,
        ]);
        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_entered_transaction_number_is_kept(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);

        $this->fillPayment($user, '100')
            ->fillForm(['transaction_id' => '900719925474099312'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('payments', ['user_id' => $user->id, 'transaction_id' => 900_719_925_474_099_312]);
    }

    public function test_charge_reduces_the_balance(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();

        $this->fillPayment($user, '30,50', PaymentType::OUTGOING)->call('create')->assertHasNoFormErrors();

        $this->assertMoney($user, balance: 6950, ledger: 6950);
    }

    #[DataProvider('refusedCharges')]
    public function test_refused_charge_is_shown_in_the_form(string $amount, string $message): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();

        $this->fillPayment($user, $amount, PaymentType::OUTGOING)
            ->call('create')
            ->assertHasErrors('data.amount')
            ->assertSee($message);

        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_repeated_request_of_one_form_does_not_add_a_second_payment(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        $form = $this->fillPayment($user, '100')->call('create')->assertNotified('Создано');

        // Filament itself skips a second click, but resets this flag when the browser goes back.
        $form->set('isCreating', false)->call('create')->assertNotified('Этот платёж уже был проведён');

        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_two_equal_payments_are_made_with_create_another(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['balance' => 0]);
        $form = $this->fillPayment($user, '100')->call('createAnother')->assertHasNoFormErrors();

        $form->fillForm($this->paymentInput($user, '100'))->call('create')->assertHasNoFormErrors();

        $this->assertSame(2, $user->payments()->count());
        $this->assertMoney($user, balance: 20000, ledger: 20000);
    }

    public function test_compensation_keeps_the_reason_and_the_author(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $payment = $user->payments()->sole();
        $action = TestAction::make('compensate')->table($payment);

        Livewire::test(ListPayments::class)
            ->callAction($action, ['reason' => 'Двойное пополнение'])
            ->assertHasNoFormErrors()
            ->assertNotified('Платёж компенсирован')
            ->assertActionHidden($action);

        $this->assertDatabaseHas('payments', [
            'compensates_payment_id' => $payment->id,
            'author_id' => $this->admin->id,
            'description' => "Компенсация платежа №{$payment->id}: Двойное пополнение",
        ]);
        $this->assertMoney($user, balance: 0, ledger: 0);
    }

    public function test_compensation_requires_a_reason(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('compensate')->table($user->payments()->sole()), ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        $this->assertMoney($user, balance: 10000, ledger: 10000);
    }

    public function test_refused_compensation_is_reported(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create(['balance' => 0]);

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('compensate')->table($user->payments()->sole()), ['reason' => 'Ошибка'])
            ->assertNotified('Платёж не компенсирован');

        $this->assertMoney($user, balance: 0, ledger: 10000);
    }

    #[DataProvider('roles')]
    public function test_only_administrators_compensate(string $role, bool $isAllowed): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $action = TestAction::make('compensate')->table($user->payments()->sole());

        // Opened by an administrator, so only the action itself can refuse.
        $page = Livewire::test(ListPayments::class);
        $this->actingAsRole($role);

        $isAllowed ? $page->assertActionVisible($action) : $page->assertActionHidden($action);
    }

    public function test_history_cannot_be_edited_or_deleted_even_by_a_super_admin(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(10000)->create();
        $payment = $user->payments()->sole();
        $this->actingAsRole('super-admin');

        Livewire::test(ListPayments::class)
            ->assertCanSeeTableRecords([$payment])
            ->assertActionDoesNotExist(TestAction::make('edit')->table($payment))
            ->assertActionDoesNotExist(TestAction::make('delete')->table($payment))
            ->assertActionDoesNotExist(TestAction::make('delete')->table()->bulk());

        $this->assertFalse(PaymentResource::canEdit($payment));
        $this->assertFalse(PaymentResource::canDelete($payment));
        $this->assertFalse(PaymentResource::canDeleteAny());
        $this->get("/admin/payments/{$payment->id}/edit")->assertNotFound();
    }

    private function actingAsRole(string $role): User
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    /**
     * @return Testable<CreatePayment>
     */
    private function fillPayment(User $user, string $amount, PaymentType $type = PaymentType::INCOMING): Testable
    {
        return Livewire::test(CreatePayment::class)->fillForm($this->paymentInput($user, $amount, $type));
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentInput(User $user, string $amount, PaymentType $type = PaymentType::INCOMING): array
    {
        return [
            'payment_date' => '2026-12-25 10:00:00',
            'amount' => $amount,
            'type' => $type->value,
            'description' => 'Синтетический платёж',
            'user_id' => $user->id,
        ];
    }
}
