<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Actions\BonusBalance\CreditBonusBalanceAction;
use App\Actions\User\SaveUserInPanelAction;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Override;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** The user is not created without the entered bonuses. */
    protected ?bool $hasDatabaseTransactions = true;

    /**
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordCreation(array $data): User
    {
        $user = SaveUserInPanelAction::run(new User(), Arr::except($data, 'bonus_balance'));
        $bonuses = $data['bonus_balance'] ?? null;

        if (is_int($bonuses) && $bonuses > 0) {
            CreditBonusBalanceAction::run($user->id, $bonuses);
        }

        return $user;
    }
}
