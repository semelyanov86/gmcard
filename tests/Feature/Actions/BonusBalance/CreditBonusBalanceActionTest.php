<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\BonusBalance;

use App\Actions\BonusBalance\CreditBonusBalanceAction;
use App\Exceptions\BonusBalanceException;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreditBonusBalanceActionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{int|null, int}>
     */
    public static function startingBonuses(): array
    {
        return [
            'no value' => [null, 100],
            'zero' => [0, 100],
            'earlier bonuses' => [50, 150],
        ];
    }

    #[DataProvider('startingBonuses')]
    public function test_bonuses_are_added_to_the_ones_the_user_has(?int $before, int $after): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => $before]);

        $result = CreditBonusBalanceAction::run($user->id, 100);

        $this->assertSame($after, $result);
        $this->assertSame($after, $user->refresh()->bonus_balance);
    }

    public function test_only_a_positive_number_of_bonuses_can_be_added(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 50]);

        try {
            CreditBonusBalanceAction::run($user->id, -10);
            $this->fail('A negative number of bonuses was added.');
        } catch (BonusBalanceException $e) {
            $this->assertSame('Количество бонусов должно быть больше нуля.', $e->getMessage());
        }

        $this->assertSame(50, $user->refresh()->bonus_balance);
    }

    public function test_unknown_user_is_refused(): void
    {
        $this->expectException(ModelNotFoundException::class);

        CreditBonusBalanceAction::run(99999, 100);
    }
}
