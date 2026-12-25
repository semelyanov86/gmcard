<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\BonusBalance\DebitBonusBalanceAction;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Bonus;
use App\Models\Organisation;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\PromoUsage;
use App\Models\Subscription;
use App\Models\TariffPlan;
use App\Models\User;
use App\Models\VirtualBalance;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\AssertsMoney;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use AssertsMoney;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin);
    }

    /**
     * @return array<string, array{class-string<Model>, string, string}>
     */
    public static function relatedData(): array
    {
        return [
            'a payment' => [Payment::class, 'user_id', 'платежи: 1'],
            'a payment made for another user' => [Payment::class, 'author_id', 'проведённые платежи: 1'],
            'points' => [VirtualBalance::class, 'user_id', 'операции с баллами: 1'],
            'a sent bonus' => [Bonus::class, 'source_id', 'отправленные бонусы: 1'],
            'a received bonus' => [Bonus::class, 'target_id', 'полученные бонусы: 1'],
            'a subscription' => [Subscription::class, 'user_id', 'подписки: 1'],
            'a promo' => [Promo::class, 'user_id', 'акции: 1'],
            'a used promo' => [PromoUsage::class, 'user_id', 'использования акций: 1'],
            'an organisation' => [Organisation::class, 'user_id', 'организации: 1'],
        ];
    }

    /**
     * @return array<string, array{int|string|null, int, array<string, string>}>
     */
    public static function enteredBonuses(): array
    {
        return [
            'a whole number' => ['70', 70, []],
            'zero' => [0, 0, []],
            'an empty field' => [null, 0, []],
            'a part of a bonus' => ['10.5', 100, ['bonus_balance' => 'integer']],
            'a negative number' => [-1, 100, ['bonus_balance' => 'min']],
        ];
    }

    public function test_balance_is_shown_but_not_changed_by_the_form(): void
    {
        /** @var User $user */
        $user = User::factory()->withFunds(12345)->create();

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->assertSee("123,45\u{A0}₽")
            ->set('data.balance', '999999')
            ->fillForm(['name' => 'Новое имя'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Новое имя', $user->refresh()->name);
        $this->assertMoney($user, balance: 12345, ledger: 12345);
    }

    public function test_new_user_starts_without_money(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Анна', 'email' => 'anna@example.com', 'password' => 'Str0ng-passw0rd!', 'age' => 30])
            ->set('data.balance', '999999')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertMoney(User::query()->where('email', 'anna@example.com')->sole(), balance: 0, ledger: 0);
    }

    public function test_new_user_is_created_with_everything_the_administrator_entered(): void
    {
        $plan = TariffPlan::factory()->createOne();
        $role = Role::firstOrCreate(['name' => 'moderator', 'guard_name' => 'web']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Анна',
                'email' => 'anna@example.com',
                'password' => 'Str0ng-passw0rd!',
                'age' => 30,
                'email_verified_at' => '2026-12-01 10:00:00',
                'tariff_plan_id' => $plan->id,
                'bonus_balance' => 150,
                'roles' => [$role->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'anna@example.com')->sole();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'tariff_plan_id' => $plan->id, 'bonus_balance' => 150, 'email_verified_at' => '2026-12-01 10:00:00']);
        $this->assertTrue(Hash::check('Str0ng-passw0rd!', $user->password));
        $this->assertSame(['moderator'], $user->getRoleNames()->all());
    }

    public function test_saving_other_fields_does_not_bring_back_bonuses_spent_meanwhile(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 100]);
        $page = Livewire::test(EditUser::class, ['record' => $user->id]);
        DebitBonusBalanceAction::run($user->id, 60);

        $page->fillForm(['name' => 'Новое имя'])->call('save')->assertHasNoFormErrors()->assertFormSet(['bonus_balance' => 40]);

        $this->assertSame(['Новое имя', 40], [$user->refresh()->name, $user->bonus_balance]);
    }

    public function test_changed_bonuses_are_saved_only_after_the_current_number_was_shown(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 100, 'name' => 'Старое имя']);
        $page = Livewire::test(EditUser::class, ['record' => $user->id]);
        DebitBonusBalanceAction::run($user->id, 60);

        $page->fillForm(['name' => 'Новое имя', 'bonus_balance' => 150])->call('save');
        $this->assertSame(
            ['Бонусный баланс изменился, пока форма была открыта. Сейчас: 40. Проверьте значение и сохраните ещё раз.'],
            $page->errors()->get('data.bonus_balance'),
        );
        $this->assertSame(['Старое имя', 40], [$user->refresh()->name, $user->bonus_balance]);

        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Новое имя', 150], [$user->refresh()->name, $user->bonus_balance]);
    }

    public function test_bonuses_can_be_changed_again_without_reopening_the_form(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 100]);
        $page = Livewire::test(EditUser::class, ['record' => $user->id]);

        $page->fillForm(['bonus_balance' => 150])->call('save')->assertHasNoFormErrors();
        $page->fillForm(['bonus_balance' => 200])->call('save')->assertHasNoFormErrors();

        $this->assertSame(200, $user->refresh()->bonus_balance);
    }

    public function test_bonuses_and_other_fields_are_saved_together_or_not_at_all(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 100]);
        $page = Livewire::test(EditUser::class, ['record' => $user->id]);
        User::updating(static function (User $changed): void {
            throw_if($changed->isDirty('name'), LogicException::class, 'The user cannot be saved.');
        });

        try {
            $page->fillForm(['name' => 'Новое имя', 'bonus_balance' => 150])->call('save');
            $this->fail('The user was saved.');
        } catch (LogicException $e) {
            $this->assertSame('The user cannot be saved.', $e->getMessage());
        }

        $this->assertSame(100, $user->refresh()->bonus_balance);
    }

    /**
     * @param  array<string, string>  $errors
     */
    #[DataProvider('enteredBonuses')]
    public function test_administrator_sets_only_a_whole_number_of_bonuses(int|string|null $entered, int $saved, array $errors): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 100]);

        $page = Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['bonus_balance' => $entered])
            ->call('save');

        $errors === [] ? $page->assertHasNoFormErrors() : $page->assertHasFormErrors($errors);
        $this->assertSame($saved, $user->refresh()->bonus_balance);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('relatedData')]
    public function test_user_with_related_data_is_not_deleted(string $model, string $column, string $data): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $related = Factory::factoryForModel($model)->createOne([$column => $user->id]);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->callAction(DeleteAction::class)
            ->assertNotified(
                Notification::make()
                    ->danger()
                    ->title('Пользователь не удалён')
                    ->body("У пользователя есть связанные данные ({$data}). Пока они есть, удалить его нельзя.")
                    ->persistent(),
            );

        $this->assertModelExists($user);
        $this->assertModelExists($related);
    }

    public function test_user_without_related_data_is_deleted(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->id])->callAction(DeleteAction::class);

        $this->assertModelMissing($user);
    }

    public function test_bulk_deletion_keeps_users_with_related_data(): void
    {
        /** @var User $paid */
        $paid = User::factory()->withFunds(10000)->create();
        /** @var User $author */
        $author = User::factory()->create();
        $paid->payments()->update(['author_id' => $author->id]);
        /** @var User $empty */
        $empty = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$paid->id, $author->id, $empty->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertModelMissing($empty);
        $this->assertModelExists($author);
        $this->assertMoney($paid, balance: 10000, ledger: 10000);
    }
}
