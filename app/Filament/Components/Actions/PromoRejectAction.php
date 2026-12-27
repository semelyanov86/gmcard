<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Actions\Promo\RejectPromoAction;
use App\Data\RejectPromoData;
use App\Models\Promo;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/**
 * The same rules as in App\Http\Requests\Promo\RejectPromoRequest.
 */
final class PromoRejectAction
{
    private const int REASON_MIN_LENGTH = 10;

    private const int REASON_MAX_LENGTH = 1000;

    private const int MESSAGE_MAX_LENGTH = 500;

    public static function make(string $name = 'reject'): Action
    {
        return PromoDecisionAction::make($name, [
            Textarea::make('rejection_reason')
                ->label('Причина отклонения')
                ->helperText('Её увидит владелец акции.')
                ->required()
                ->minLength(self::REASON_MIN_LENGTH)
                ->maxLength(self::REASON_MAX_LENGTH),
            Textarea::make('message')
                ->label('Сообщение владельцу')
                ->helperText('Необязательно.')
                ->maxLength(self::MESSAGE_MAX_LENGTH),
        ], self::reject(...))
            ->label('Отклонить')
            ->icon(Heroicon::XMark)
            ->color('danger')
            ->modalHeading('Отклонить акцию?')
            ->modalDescription('Акция не появится на сайте, а деньги и бонусы, зарезервированные за первое размещение, освободятся.')
            ->modalSubmitActionLabel('Отклонить');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function reject(Promo $promo, ?int $revision, int $moderatorId, array $data): string
    {
        RejectPromoAction::run(RejectPromoData::from([
            'promoId' => $promo->id,
            'moderatorId' => $moderatorId,
            'revision' => $revision,
            'rejectionReason' => $data['rejection_reason'],
            'message' => $data['message'] ?? null,
        ]));

        return 'Акция отклонена';
    }
}
