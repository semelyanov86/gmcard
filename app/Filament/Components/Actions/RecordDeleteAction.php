<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Exceptions\RecordDeletionException;
use App\Services\Panel\RecordDeletion;
use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells what the deletion changes in other data, and why a record cannot be deleted.
 */
final class RecordDeleteAction
{
    public static function make(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription(static fn (Model $record, RecordDeletion $deletion): string => mb_trim(
                $deletion->describeConsequences(new Collection([$record])) . ' ' . __('filament-actions::modal.confirmation'),
            ))
            ->failureNotificationTitle('Запись не удалена')
            ->using(static function (DeleteAction $action, Model $record, RecordDeletion $deletion): bool {
                try {
                    return $deletion->delete($record);
                } catch (RecordDeletionException $e) {
                    $action->failureNotificationBody($e->getMessage());

                    return false;
                }
            });
    }
}
