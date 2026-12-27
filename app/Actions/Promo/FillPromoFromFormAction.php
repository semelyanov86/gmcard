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
            ...$this->getTypeAttributes($promo, $form),
            'name' => $form->title,
            'description' => $form->description,
            'extra_conditions' => $form->conditions,
            'sales_order_from' => $this->keepKopecks($promo->sales_order_from, $form->minimumOrderAmount),
            'video_link' => $form->youtubeUrl,
            'smm_links' => $form->socialLinks,
            ...$this->getScheduleAttributes($promo, $form),
        ]);
    }

    /**
     * The type with everything that depends on it. The form can also send the values of hidden fields, so a value
     * is taken only when the type has it.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function getTypeAttributes(Promo $promo, CreatePromoData $form): array
    {
        $type = PromoType::query()->find($form->promoTypeId)
            ?? throw ValidationException::withMessages(['promo_type_id' => __('promo.unknown_type')]);

        $discount = PromoDiscountValueObject::fromForm(match (true) {
            $type->hasField(PromoTypeField::DISCOUNT) => $form->discount,
            $type->hasField(PromoTypeField::CASHBACK) => $form->cashback,
            default => null,
        });

        $hasDelivery = $type->hasField(PromoTypeField::FREE_DELIVERY);

        return [
            'promo_type_id' => $type->id,
            'type' => $type->systemType(),
            'code' => $type->hasField(PromoTypeField::PROMO_CODE) ? $form->promoCode : null,
            'simple_action_button_id' => $type->hasField(PromoTypeField::ACTION_BUTTON) ? $form->simpleActionButtonId : null,
            'free_delivery' => $hasDelivery && $form->freeDelivery,
            'free_delivery_from' => ($hasDelivery ? $this->keepKopecks($promo->free_delivery_from, $form->freeDeliveryFrom) : null)
                ?? MoneyValueObject::fromCents(0),
            ...($discount?->toAttributes()
                ?? ['discount' => null, 'amount' => null, 'discount_amount' => null, 'discount_currency' => null]),
        ];
    }

    /**
     * The form shows whole roubles, so an amount with kopecks from the admin panel comes back rounded. It stays as
     * it is while the owner does not change it.
     */
    private function keepKopecks(?MoneyValueObject $stored, ?MoneyValueObject $entered): ?MoneyValueObject
    {
        return $stored !== null && $entered !== null && $stored->toWholeRoubles() === $entered->toWholeRoubles() ? $stored : $entered;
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
