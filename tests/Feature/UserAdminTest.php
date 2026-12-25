<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Bonus;
use App\Models\Organisation;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\PromoUsage;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VirtualBalance;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
