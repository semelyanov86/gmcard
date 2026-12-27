<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Models\CrmSync;
use App\Services\CRM\CrmSyncLifecycle;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

final class CrmSyncRepeatBulkAction
{
    public static function make(string $name = 'repeatSelected'): BulkAction
    {
        return BulkAction::make($name)
            ->label('Повторить')
            ->icon(Heroicon::ArrowPath)
            ->authorizeIndividualRecords('repeat')
            ->requiresConfirmation()
            ->modalHeading('Отправить выбранных пользователей в CRM ещё раз?')
            ->modalDescription(CrmSyncRepeatAction::EXPLANATION)
            ->deselectRecordsAfterCompletion()
            ->action(static function (BulkAction $action, Collection $records, CrmSyncLifecycle $lifecycle): void {
                // Another administrator may have repeated some of them since the list was opened.
                $sent = $records->filter(static fn (Model $sync): bool => $sync instanceof CrmSync && $lifecycle->send($sync->user_id))->count();

                $action->successNotificationTitle("Поставлено в очередь: {$sent}")->success();
            });
    }
}
