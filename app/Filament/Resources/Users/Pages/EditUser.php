<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Actions\User\DeleteUserAction;
use App\Exceptions\UserHasRelatedDataException;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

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
}
