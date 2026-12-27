<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Exceptions\RecordDeletionException;
use App\Services\Panel\RecordDeletion;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Deletes the chosen records one by one: a record that has to stay does not stop the others.
 */
final class RecordDeleteBulkAction
{
    public static function make(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->modalDescription(static fn (Collection $records, RecordDeletion $deletion): string => mb_trim(
                $deletion->describeConsequences($records) . ' ' . __('filament-actions::modal.confirmation'),
            ))
            ->using(self::delete(...));
    }

    /**
     * @param  Collection<int, Model>  $records
     */
    private static function delete(DeleteBulkAction $action, Collection $records, RecordDeletion $deletion): void
    {
        foreach ($records as $number => $record) {
            try {
                $deletion->delete($record);
            } catch (RecordDeletionException $e) {
                $action->reportBulkProcessingFailure(
                    "record-{$number}",
                    "«{$action->getRecordTitle($record)}»: {$e->getMessage()}",
                );
            }
        }
    }
}
