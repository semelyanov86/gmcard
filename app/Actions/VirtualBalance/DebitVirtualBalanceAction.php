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
 * Spends points. The operation is refused when the user does not have enough of them.
 *
 * @method static VirtualBalance run(VirtualBalanceData $data)
 */
final readonly class DebitVirtualBalanceAction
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
        // A negative debit would add points.
        if ($data->amount < 1) {
            throw ValidationException::withMessages(['amount' => 'The amount of points must be positive.']);
        }

        return DB::transaction(function () use ($data) {
            // Without the lock two debits could both see the points that are enough only for one.
            $user = User::query()->lockForUpdate()->findOrFail($data->user_id);

            if ($user->virtual_balance < $data->amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Insufficient points. Available: ' . $user->virtual_balance,
                ]);
            }

            $virtualBalance = VirtualBalance::create([
                'user_id' => $data->user_id,
                'compensation_date' => $data->compensation_date,
                'amount' => $data->amount,
                'type' => PaymentType::OUTGOING,
                'description' => $data->description,
            ]);

            $this->recalculateAction->handle($data->user_id);

            return $virtualBalance;
        });
    }
}
