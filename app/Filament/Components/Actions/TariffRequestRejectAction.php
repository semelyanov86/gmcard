<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Exceptions\TariffRequestException;
use App\Models\TariffRequest;
use App\Services\Tariff\TariffRequestLifecycle;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

final class TariffRequestRejectAction
{
    private const int REASON_MAX_LENGTH = 500;

    public static function make(string $name = 'reject'): Action
    {
        return Action::make($name)
            ->label('Отклонить')
            ->icon(Heroicon::XMark)
            ->color('danger')
            ->authorize('process')
            ->visible(static fn (TariffRequest $record): bool => $record->isPending())
            ->requiresConfirmation()
            ->modalHeading(static fn (TariffRequest $record): string => "Отклонить заявку №{$record->id}?")
            ->modalDescription('Тариф пользователя не изменится, а промокод из заявки снова можно будет применить.')
            ->schema([
                Textarea::make('reason')
                    ->label('Причина')
                    ->helperText('Её увидит пользователь на странице тарифов.')
                    ->required()
                    ->maxLength(self::REASON_MAX_LENGTH),
            ])
            ->successNotificationTitle('Заявка отклонена')
            ->failureNotificationTitle('Заявка не отклонена')
            ->action(static function (Action $action, TariffRequest $record, array $data, TariffRequestLifecycle $lifecycle): void {
                $reason = $data['reason'] ?? null;
                assert(is_string($reason));

                try {
                    $lifecycle->reject($record->id, (int) auth()->id(), $reason);
                } catch (TariffRequestException $e) {
                    $action->failureNotificationBody($e->getMessage())->failure();

                    return;
                }

                $action->success();
            });
    }
}
