<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Actions\BonusBalance\DebitBonusBalanceAction;
use App\Actions\Payment\CreatePaymentAction;
use App\Data\CreatePromoData;
use App\Data\PaymentData;
use App\Data\PromoCostData;
use App\Data\PromoPaymentData;
use App\Enums\Promo\PromoCostType;
use App\Enums\Promo\PromoModerationStatus;
use App\Exceptions\InsufficientFundsException;
use App\Models\Promo;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * @method static CreatePromoData run(CreatePromoData $dto)
 */
final readonly class CreatePromoAction extends AbstractPromoSaveAction
{
    /**
     * @throws Throwable
     */
    public function handle(CreatePromoData $dto): CreatePromoData
    {
        return $this->saveWithPhotos($dto->photos ?? [], function (array $photoPaths) use ($dto): CreatePromoData {
            $cost = $dto->isDraft
                ? $this->calculateCostForDraft($dto)
                : $this->payForPublication($dto);

            $createData = $this->buildCreateData($dto, $cost, array_first($photoPaths));

            $promo = Promo::create($createData);

            foreach ($photoPaths as $sortOrder => $path) {
                $promo->photos()->create([
                    'path' => $path,
                    'sort_order' => (int) $sortOrder,
                ]);
            }

            $this->syncRelations($promo, $dto);

            $dto->id = $promo->id;

            return $dto;
        });
    }

    private function calculateCostForDraft(CreatePromoData $dto): PromoCostData
    {
        return new PromoCostData(
            dailyCost: 0,
            isFree: true,
            type: PromoCostType::NO_TARIFF,
            durationDays: $dto->durationDays,
            totalCost: 0,
        );
    }

    /**
     * @throws ValidationException
     */
    private function payForPublication(CreatePromoData $dto): PromoCostData
    {
        // The first query of the transaction, so everything below is read after a parallel placement has finished.
        $user = User::query()->lockForUpdate()->findOrFail($dto->userId);

        /** @var PromoCostData $cost */
        $cost = CalculateAdCostAction::run($user, $dto->durationDays, $dto->showInBanner ?? false);

        if ($cost->isFree) {
            return $cost;
        }

        $payment = $dto->useBonusBalance
            ? PromoPaymentData::withBonuses($cost->totalCost, $user->bonus_balance ?? 0)
            : PromoPaymentData::withMoney($cost->totalCost);

        if ($payment->bonuses > 0) {
            DebitBonusBalanceAction::run($user->id, $payment->bonuses);
        }

        if ($payment->money->getMoney()->isPositive()) {
            $this->createPaymentForPromo($dto, $payment->money);
        }

        return $cost;
    }

    /**
     * @throws ValidationException
     */
    private function createPaymentForPromo(CreatePromoData $dto, MoneyValueObject $amount): void
    {
        try {
            CreatePaymentAction::run(PaymentData::forPromoPlacement(
                $dto->userId,
                $amount,
                $dto->durationDays,
                $dto->title,
            ));
        } catch (InsufficientFundsException $e) {
            throw ValidationException::withMessages([
                'balance' => "Недостаточно средств. Требуется: {$e->required->toDisplayValue()}, доступно: {$e->available->toDisplayValue()}",
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCreateData(CreatePromoData $dto, PromoCostData $cost, ?string $firstPhotoPath): array
    {
        $moderationStatus = $dto->isDraft
            ? PromoModerationStatus::DRAFT
            : PromoModerationStatus::PENDING;

        return [
            'user_id' => $dto->userId,
            ...$this->getTypeChanges($dto),
            'name' => $dto->title,
            'description' => $dto->description,
            'extra_conditions' => $dto->conditions,
            'free_delivery' => $dto->freeDelivery ?? false,
            'show_on_home' => $dto->showInBanner ?? false,
            'available_till' => CarbonImmutable::now()->addDays($dto->durationDays),
            'sales_order_from' => $dto->minimumOrderAmount,
            'code' => $dto->promoCode,
            'video_link' => $dto->youtubeUrl,
            'smm_links' => $dto->socialLinks,
            ...$this->getScheduleChanges(new Promo(), $dto),
            'img' => $firstPhotoPath,
            'moderation_status' => $moderationStatus,
            'started_at' => null,
            'raise_on_top_hours' => 0,
            'restart_after_finish_days' => 0,
            'free_delivery_from' => $dto->freeDeliveryFrom ?? MoneyValueObject::fromCents(0),
            'daily_cost' => MoneyValueObject::fromCents($cost->dailyCost),
            'payment_required' => ! $cost->isFree,
            'simple_action_button_id' => $dto->simpleActionButtonId,
        ];
    }
}
