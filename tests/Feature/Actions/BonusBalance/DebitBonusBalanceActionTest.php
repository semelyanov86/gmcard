<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\BonusBalance;

use App\Actions\BonusBalance\DebitBonusBalanceAction;
use App\Exceptions\BonusBalanceException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DebitBonusBalanceActionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{int, string}>
     */
    public static function refusedDebits(): array
    {
        return [
            'more than the user has' => [51, 'Недостаточно бонусов. Требуется: 51, доступно: 50.'],
            'zero' => [0, 'Количество бонусов должно быть больше нуля.'],
            'a negative number' => [-10, 'Количество бонусов должно быть больше нуля.'],
        ];
    }

    public function test_all_bonuses_can_be_spent(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 50]);

        $this->assertSame(20, DebitBonusBalanceAction::run($user->id, 30));
        $this->assertSame(0, DebitBonusBalanceAction::run($user->id, 20));

        $this->assertSame(0, $user->refresh()->bonus_balance);
    }

    #[DataProvider('refusedDebits')]
    public function test_refused_debit_changes_nothing(int $bonuses, string $message): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 50]);

        try {
            DebitBonusBalanceAction::run($user->id, $bonuses);
            $this->fail('The bonuses were spent.');
        } catch (BonusBalanceException $e) {
            $this->assertSame($message, $e->getMessage());
        }

        $this->assertSame(50, $user->refresh()->bonus_balance);
    }
}
