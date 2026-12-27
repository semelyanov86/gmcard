<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Actions\Promo\ApprovePromoAction;
use App\Data\ApprovePromoData;
use App\Enums\Promo\PromoState;
use App\Models\Promo;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/**
 * The same rules as in App\Http\Requests\Promo\ApprovePromoRequest.
 */
final class PromoApproveAction
{
    private const int MESSAGE_MAX_LENGTH = 500;

    public static function make(string $name = 'approve'): Action
    {
        return PromoDecisionAction::make($name, [
            Textarea::make('message')
                ->label('Заметка об одобрении')
                ->helperText('Необязательно. Её видят только сотрудники.')
                ->maxLength(self::MESSAGE_MAX_LENGTH),
        ], self::approve(...))
            ->label('Одобрить')
            ->icon(Heroicon::Check)
            ->color('success')
            ->modalHeading('Одобрить акцию?')
            ->modalDescription('Акция появится на сайте, а зарезервированные за неё деньги и бонусы спишутся.')
            ->modalSubmitActionLabel('Одобрить');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function approve(Promo $promo, ?int $revision, int $moderatorId, array $data): string
    {
        $approved = ApprovePromoAction::run(ApprovePromoData::from([
            'promoId' => $promo->id,
            'moderatorId' => $moderatorId,
            'revision' => $revision,
            'message' => $data['message'] ?? null,
        ]));

        return $approved->state() === PromoState::COMPLETED
            ? 'Акция одобрена, но срок её размещения уже закончился'
            : 'Акция одобрена';
    }
}
