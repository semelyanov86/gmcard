<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Exceptions\TariffRequestException;
use App\Models\TariffRequest;
use App\Services\Tariff\TariffRequestLifecycle;
use App\ValueObjects\MoneyValueObject;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class TariffRequestConnectAction
{
    public static function make(string $name = 'connect'): Action
    {
        return Action::make($name)
            ->label('Подключить')
            ->icon(Heroicon::Check)
            ->color('success')
            ->authorize('process')
            ->visible(static fn (TariffRequest $record): bool => $record->isPending())
            ->requiresConfirmation()
            ->modalHeading(static fn (TariffRequest $record): string => "Подключить тариф «{$record->plan_name}»?")
            ->modalDescription(self::describe(...))
            ->successNotificationTitle('Тариф подключён')
            ->failureNotificationTitle('Тариф не подключён')
            ->action(static function (Action $action, TariffRequest $record, TariffRequestLifecycle $lifecycle): void {
                try {
                    $lifecycle->connect($record->id, (int) auth()->id());
                } catch (TariffRequestException $e) {
                    $action->failureNotificationBody($e->getMessage())->failure();

                    return;
                }

                $action->success();
            });
    }

    private static function describe(TariffRequest $record): string
    {
        $price = match (true) {
            $record->total === null => 'Цена в заявке не указана, согласуйте её с пользователем.',
            $record->total === 0 => 'Платить по заявке нечего.',
            default => 'К оплате по заявке: ' . MoneyValueObject::fromCents($record->total)->toDisplayValue() . '. Сайт оплату не проверяет, убедитесь в ней сами.',
        };

        return "Тариф пользователя сменится сразу. {$price} По окончании оплаченного срока тариф сам не изменится.";
    }
}
