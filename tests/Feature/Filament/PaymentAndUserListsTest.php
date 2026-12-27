<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Enums\PaymentType;
use App\Filament\Components\UserSelect;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\RelationManagers\OrganisationsRelationManager;
use App\Filament\Resources\Users\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Users\RelationManagers\PromosRelationManager;
use App\Filament\Resources\Users\RelationManagers\TariffRequestsRelationManager;
use App\Models\City;
use App\Models\Organisation;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\TariffRequest;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use Override;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class PaymentAndUserListsTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->createActor('an admin'));
    }

    public function test_total_of_the_payments_counts_the_direction(): void
    {
        $user = $this->createUser();
        $this->createPayment($user, PaymentType::INCOMING, 100_050);
        $this->createPayment($user, PaymentType::OUTGOING, 30_000);
        $this->createPayment($this->createUser(), PaymentType::INCOMING, 5_000);

        Livewire::test(ListPayments::class)
            ->assertTableColumnSummarySet('amount', 'total', 75_050)
            ->filterTable('user_id', $user->id)
            ->assertTableColumnSummarySet('amount', 'total', 70_050)
            ->filterTable('type', PaymentType::OUTGOING->value)
            ->assertTableColumnSummarySet('amount', 'total', -30_000)
            ->assertSee('−' . MoneyValueObject::fromCents(30_000)->toDisplayValue());
    }

    public function test_period_of_the_payments_counts_the_days_of_moscow(): void
    {
        $user = $this->createUser();
        $before = $this->createPayment($user, PaymentType::INCOMING, 100, '2026-12-09 20:59:59');
        $first = $this->createPayment($user, PaymentType::INCOMING, 100, '2026-12-09 21:00:00');
        $last = $this->createPayment($user, PaymentType::INCOMING, 100, '2026-12-11 20:59:59');
        $after = $this->createPayment($user, PaymentType::INCOMING, 100, '2026-12-11 21:00:00');

        Livewire::test(ListPayments::class)
            ->filterTable('payment_date', ['from' => '2026-12-10', 'until' => '2026-12-11'])
            ->assertCanSeeTableRecords([$first, $last])
            ->assertCanNotSeeTableRecords([$before, $after]);
    }

    public function test_user_is_found_by_the_full_name_and_by_the_email(): void
    {
        $user = $this->createUser(['name' => 'Анна', 'last_name' => 'Найденова', 'email' => 'naydenova@example.com']);
        $this->createUser(['name' => 'Анна', 'last_name' => 'Другая']);

        Livewire::test(CreatePayment::class)->assertFormFieldExists(
            'user_id',
            static fn (Select $field): bool => $field->getOptions() === []
                && $field->getSearchResults('Анна Найденова') === [$user->id => UserSelect::label($user)]
                && $field->getSearchResults('naydenova@') === [$user->id => 'Анна Найденова · naydenova@example.com'],
        );
    }

    public function test_users_are_filtered_by_the_confirmation_of_the_email(): void
    {
        $confirmed = $this->createUser();
        $unconfirmed = $this->createUser(['email_verified_at' => null]);

        Livewire::test(ListUsers::class)
            ->filterTable('email_verified_at', false)
            ->assertCanSeeTableRecords([$unconfirmed])
            ->assertCanNotSeeTableRecords([$confirmed]);
    }

    public function test_city_of_a_user_is_chosen_by_its_name(): void
    {
        $user = $this->createUser(['city' => null]);
        $user->assignRole('user');
        /** @var City $city */
        $city = City::factory()->create(['name' => 'Калининград']);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->assertFormFieldExists('city', static fn (Select $field): bool => $field->getSearchResults('Калинин') === [$city->id => 'Калининград'])
            ->fillForm(['city' => $city->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($city->id, $user->refresh()->city);
    }

    public function test_page_of_a_user_lists_only_the_records_of_this_user(): void
    {
        $user = $this->createUser();
        $another = $this->createUser();

        foreach ([
            PromosRelationManager::class => Promo::class,
            PaymentsRelationManager::class => Payment::class,
            OrganisationsRelationManager::class => Organisation::class,
            TariffRequestsRelationManager::class => TariffRequest::class,
        ] as $manager => $model) {
            $own = $model::factory()->create(['user_id' => $user->id]);
            $foreign = $model::factory()->create(['user_id' => $another->id]);

            Livewire::test($manager, ['ownerRecord' => $user, 'pageClass' => EditUser::class])
                ->assertOk()
                ->assertCanSeeTableRecords([$own])
                ->assertCanNotSeeTableRecords([$foreign]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(array $attributes = []): User
    {
        /** @var User $user */
        $user = User::factory()->create($attributes);

        return $user;
    }

    private function createPayment(User $user, PaymentType $type, int $cents, string $date = '2026-12-10 12:00:00'): Payment
    {
        /** @var Payment $payment */
        $payment = Payment::factory()->create(['user_id' => $user->id, 'type' => $type, 'amount' => $cents, 'payment_date' => $date]);

        return $payment;
    }
}
