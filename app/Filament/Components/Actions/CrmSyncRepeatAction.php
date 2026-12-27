<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Models\CrmSync;
use App\Services\CRM\CrmSyncLifecycle;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class CrmSyncRepeatAction
{
    public const string EXPLANATION = 'Отправка продолжится с того шага, на котором остановилась. Подтверждённые контакт и сделка второй раз не создаются. Писем и уведомлений пользователь не получит.';

    public static function make(string $name = 'repeat'): Action
    {
        return Action::make($name)
            ->label('Повторить')
            ->icon(Heroicon::ArrowPath)
            ->authorize('repeat')
            ->visible(static fn (CrmSync $record): bool => $record->isFailed())
            ->requiresConfirmation()
            ->modalHeading('Отправить пользователя в CRM ещё раз?')
            ->modalDescription(self::EXPLANATION)
            ->successNotificationTitle('Отправка поставлена в очередь')
            ->failureNotificationTitle('Пользователь уже отправлен или ждёт отправки')
            ->action(static function (Action $action, CrmSync $record, CrmSyncLifecycle $lifecycle): void {
                $lifecycle->send($record->user_id) ? $action->success() : $action->failure();
            });
    }
}
