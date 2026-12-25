<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Actions\Payment\CompensatePaymentAction;
use App\Exceptions\PaymentException;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

final class PaymentCompensateAction
{
    public static function make(string $name = 'compensate'): Action
    {
        return Action::make($name)
            ->label('Компенсировать')
            ->icon(Heroicon::ArrowUturnLeft)
            ->color('danger')
            ->authorize(static fn (): bool => PaymentResource::canCompensate())
            ->visible(static fn (Payment $record): bool => $record->compensates_payment_id === null && $record->compensation === null)
            ->requiresConfirmation()
            ->modalHeading(static fn (Payment $record): string => "Компенсировать платёж №{$record->id}?")
            ->modalDescription(self::describe(...))
            ->schema([
                Textarea::make('reason')
                    ->label('Причина')
                    ->required()
                    ->maxLength(CompensatePaymentAction::REASON_MAX_LENGTH),
            ])
            ->successNotificationTitle('Платёж компенсирован')
            ->failureNotificationTitle('Платёж не компенсирован')
            ->action(static function (Action $action, Payment $record, array $data): void {
                $reason = $data['reason'] ?? null;
                assert(is_string($reason));

                try {
                    CompensatePaymentAction::run($record, $reason, (int) auth()->id());
                } catch (PaymentException $e) {
                    $action->failureNotificationBody($e->getMessage())->failure();

                    return;
                }

                $action->success();
            });
    }

    private static function describe(Payment $record): string
    {
        $description = "Будет проведён обратный платёж: {$record->type->opposite()->value}, {$record->amount->toDisplayValue()}. Исходный платёж останется в истории.";
        $bonuses = $record->placement->bonus_amount ?? 0;

        return $bonuses === 0
            ? $description
            : "{$description} Вместе с деньгами вернутся бонусы, потраченные на это размещение: {$bonuses}.";
    }
}
