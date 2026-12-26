<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Exceptions\UserHasRelatedDataException;
use App\Models\TariffRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Deletes a user in the admin panel. The database would delete the payments and promos together with
 * the user, so a user who still has any related data is kept.
 *
 * @method static void run(int $userId)
 */
final readonly class DeleteUserAction
{
    use AsAction;

    private const array RELATED_DATA = [
        'payments' => 'платежи',
        'authoredPayments' => 'проведённые платежи',
        'virtualBalances' => 'операции с баллами',
        'bonusesSent' => 'отправленные бонусы',
        'bonusesReceived' => 'полученные бонусы',
        'subscriptions' => 'подписки',
        'tariffRequests' => 'заявки на тариф',
        'promos' => 'акции',
        'promoUsages' => 'использования акций',
        'organisations' => 'организации',
    ];

    /**
     * @throws UserHasRelatedDataException
     * @throws Throwable
     */
    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            // A payment takes the same lock, so none can appear between the check and the deletion.
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $counts = $this->countRelatedData($user);

            if ($counts !== []) {
                throw new UserHasRelatedDataException($counts);
            }

            $user->delete();
        });
    }

    /**
     * @return array<string, int>
     */
    private function countRelatedData(User $user): array
    {
        // A deploy replaces the code before it migrates the database.
        $relatedData = TariffRequest::isTableReady() ? self::RELATED_DATA : Arr::except(self::RELATED_DATA, 'tariffRequests');
        $user->loadCount(array_keys($relatedData));
        $counts = [];

        foreach ($relatedData as $relation => $title) {
            $count = $user->getAttribute(Str::snake($relation) . '_count');

            if (is_int($count) && $count > 0) {
                $counts[$title] = $count;
            }
        }

        return $counts;
    }
}
