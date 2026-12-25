<?php

declare(strict_types=1);

namespace Tests;

use App\Enums\PaymentType;
use App\Models\User;

trait AssertsMoney
{
    /**
     * Compares both sides in kopecks: the stored balance and the sum of the payments.
     */
    protected function assertMoney(User $user, int $balance, int $ledger): void
    {
        $user->refresh();
        $sum = 0;

        foreach ($user->payments as $payment) {
            $sum += $payment->type === PaymentType::INCOMING ? $payment->amount->toCents() : -$payment->amount->toCents();
        }

        $this->assertSame(
            ['balance' => $balance, 'ledger' => $ledger],
            ['balance' => $user->balance?->toCents(), 'ledger' => $sum],
        );
    }
}
