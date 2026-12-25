<?php

declare(strict_types=1);

namespace App\Actions\VirtualBalance;

use App\Data\VirtualBalanceData;
use App\Enums\PaymentType;
use App\Models\User;
use App\Models\VirtualBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Adds an operation with points and brings users.virtual_balance in line with all of them.
 *
 * @method static VirtualBalance run(VirtualBalanceData $data)
 */
final readonly class CreditVirtualBalanceAction
{
    use AsAction;

    public function __construct(
        private RecalculateVirtualBalanceAction $recalculateAction
    ) {}

    /**
     * @throws Throwable
     * @throws ValidationException
     */
    public function handle(VirtualBalanceData $data): VirtualBalance
    {
        if ($data->amount < 1) {
            throw ValidationException::withMessages(['amount' => 'The amount of points must be positive.']);
        }

        return DB::transaction(function () use ($data) {
            // The user is locked before the operation is added, in the same order as for payments and bonuses.
            User::query()->lockForUpdate()->findOrFail($data->user_id);

            $virtualBalance = VirtualBalance::create([
                'user_id' => $data->user_id,
                'compensation_date' => $data->compensation_date,
                'amount' => $data->amount,
                'type' => PaymentType::INCOMING,
                'description' => $data->description,
            ]);

            $this->recalculateAction->handle($data->user_id);

            return $virtualBalance;
        });
    }
}
