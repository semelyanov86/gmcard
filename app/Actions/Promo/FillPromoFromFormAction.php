<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Enums\PromoTypeField;
use App\Models\Promo;
use App\Models\PromoType;
use App\ValueObjects\MoneyValueObject;
use App\ValueObjects\PromoDiscountValueObject;
use App\ValueObjects\PromoScheduleValueObject;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Puts the content of a form into a promo and saves nothing, so a preview shows what the saved promo would.
 *
 * @method static void run(Promo $promo, CreatePromoData $form)
 */
final readonly class FillPromoFromFormAction
{
    use AsAction;

    /**
     * @throws ValidationException
     */
    public function handle(Promo $promo, CreatePromoData $form): void
    {
        $promo->fill([
            ...$this->getTypeAttributes($form),
            'name' => $form->title,
            'description' => $form->description,
            'extra_conditions' => $form->conditions,
            'free_delivery' => $form->freeDelivery ?? false,
            'free_delivery_from' => $form->freeDeliveryFrom ?? MoneyValueObject::fromCents(0),
            'sales_order_from' => $form->minimumOrderAmount,
            'code' => $form->promoCode,
            'video_link' => $form->youtubeUrl,
            'smm_links' => $form->socialLinks,
            'simple_action_button_id' => $form->simpleActionButtonId,
            ...$this->getScheduleAttributes($promo, $form),
        ]);
    }

    /**
     * The type with everything that depends on it. The form also sends the values of hidden
     * fields, so the discount or the cashback is taken only when the type has it.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function getTypeAttributes(CreatePromoData $form): array
    {
        $type = PromoType::query()->find($form->promoTypeId)
            ?? throw ValidationException::withMessages(['promo_type_id' => __('promo.unknown_type')]);

        $discount = PromoDiscountValueObject::fromForm(match (true) {
            $type->hasField(PromoTypeField::DISCOUNT) => $form->discount,
            $type->hasField(PromoTypeField::CASHBACK) => $form->cashback,
            default => null,
        });

        return [
            'promo_type_id' => $type->id,
            'type' => $type->systemType(),
            ...($discount?->toAttributes()
                ?? ['discount' => null, 'amount' => null, 'discount_amount' => null, 'discount_currency' => null]),
        ];
    }

    /**
     * A request without a schedule does not change the stored one.
     *
     * @return array<string, mixed>
     */
    private function getScheduleAttributes(Promo $promo, CreatePromoData $form): array
    {
        return $form->schedule === null
            ? []
            : PromoScheduleValueObject::fromForm($form->schedule)->changesFrom($promo->schedule());
    }
}
