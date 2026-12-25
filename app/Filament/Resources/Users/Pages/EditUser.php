<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Actions\BonusBalance\SetBonusBalanceAction;
use App\Actions\User\DeleteUserAction;
use App\Actions\User\SaveUserInPanelAction;
use App\Exceptions\BonusBalanceException;
use App\Exceptions\UserHasRelatedDataException;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Override;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * The bonuses that the administrator sees in the form. The user can spend some while the form is open.
     */
    #[Locked]
    public int $shownBonuses = 0;

    /** The bonuses are saved apart from the other fields, but only together with them. */
    protected ?bool $hasDatabaseTransactions = true;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->failureNotificationTitle('Пользователь не удалён')
                ->using(static function (DeleteAction $action, User $record): bool {
                    try {
                        DeleteUserAction::run($record->id);
                    } catch (UserHasRelatedDataException $e) {
                        $action->failureNotificationBody($e->getMessage());

                        return false;
                    }

                    return true;
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->shownBonuses = is_int($data['bonus_balance'] ?? null) ? $data['bonus_balance'] : 0;

        return $data;
    }

    /**
     * Bonuses are saved only when the administrator changed them, other fields must not bring back spent ones.
     *
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof User);
        $bonuses = $data['bonus_balance'] ?? null;
        unset($data['bonus_balance']);

        if (is_int($bonuses) && $bonuses !== $this->shownBonuses) {
            $this->setBonuses($record, $bonuses);
        }

        return SaveUserInPanelAction::run($record, $data);
    }

    /**
     * Shows the current bonuses, which also updates the number the next save is compared with.
     */
    protected function afterSave(): void
    {
        $this->getRecord()->refresh();
        $this->refreshFormData(['bonus_balance']);
    }

    /**
     * @throws ValidationException
     */
    private function setBonuses(User $user, int $bonuses): void
    {
        try {
            SetBonusBalanceAction::run($user->id, $bonuses, $this->shownBonuses);
        } catch (BonusBalanceException $e) {
            // Now the administrator knows the current number, so the next save is a deliberate one.
            $this->shownBonuses = $e->available ?? $this->shownBonuses;

            throw ValidationException::withMessages(['data.bonus_balance' => $e->getMessage()]);
        }
    }
}
