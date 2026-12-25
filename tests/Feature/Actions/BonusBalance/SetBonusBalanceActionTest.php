<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\BonusBalance;

use App\Actions\BonusBalance\SetBonusBalanceAction;
use App\Exceptions\BonusBalanceException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SetBonusBalanceActionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{int|null, int, int}>
     */
    public static function replacements(): array
    {
        return [
            'more bonuses' => [50, 50, 200],
            'zero' => [100, 100, 0],
            'no value counts as zero' => [null, 0, 100],
        ];
    }

    #[DataProvider('replacements')]
    public function test_number_of_bonuses_is_replaced(?int $before, int $expected, int $bonuses): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => $before]);

        SetBonusBalanceAction::run($user->id, $bonuses, $expected);

        $this->assertSame($bonuses, $user->refresh()->bonus_balance);
    }

    public function test_bonuses_changed_meanwhile_are_not_replaced(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 40]);

        try {
            SetBonusBalanceAction::run($user->id, 150, expected: 100);
            $this->fail('The changed bonuses were replaced.');
        } catch (BonusBalanceException $e) {
            $this->assertSame(40, $e->available);
        }

        $this->assertSame(40, $user->refresh()->bonus_balance);
    }

    public function test_negative_number_is_refused(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['bonus_balance' => 40]);

        $this->expectExceptionObject(BonusBalanceException::balanceIsNegative());

        SetBonusBalanceAction::run($user->id, -1, expected: 40);
    }
}
