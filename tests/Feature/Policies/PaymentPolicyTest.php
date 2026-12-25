<?php

declare(strict_types=1);

namespace Tests\Feature\Policies;

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesActors;
use Tests\TestCase;

class PaymentPolicyTest extends TestCase
{
    use CreatesActors;
    use RefreshDatabase;

    #[DataProvider('everyActor')]
    public function test_only_administrators_make_and_compensate_payments_and_nobody_changes_them(string $actor): void
    {
        $user = $this->createActor($actor);
        $payment = Payment::factory()->createOne(['user_id' => $user->id]);
        $isAdministrator = in_array($actor, self::ADMINISTRATORS, true);

        foreach (['viewAny', 'create', 'compensate'] as $ability) {
            $this->assertSame($isAdministrator, $user->can($ability, $payment), $ability);
        }

        foreach (['update', 'delete', 'deleteAny'] as $ability) {
            $this->assertFalse($user->can($ability, $payment), $ability);
        }
    }
}
