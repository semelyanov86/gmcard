<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Data\PlacementOrderData;
use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Writes a form into a new or a locked promo and sends it to moderation, unless its owner keeps it as a draft.
 * The photos are saved apart, see SyncPromoGalleryAction.
 *
 * @method static void run(Promo $promo, CreatePromoData $form)
 */
final readonly class SavePromoFormAction
{
    use AsAction;

    public function __construct(private PromoLifecycle $lifecycle) {}

    /**
     * @throws ValidationException
     */
    public function handle(Promo $promo, CreatePromoData $form): void
    {
        FillPromoFromFormAction::run($promo, $form);

        if ($form->premiumOptions !== null) {
            $promo->forceFill($form->premiumOptions->toAttributes());
        }

        $order = PlacementOrderData::fromForm($form);
        $form->isDraft ? $this->lifecycle->saveAsDraft($promo, $order) : $this->lifecycle->submit($promo, $order);

        $promo->categories()->sync($form->categoryIds);
        $promo->cities()->sync($form->cityIds);

        if ($form->addresses !== null) {
            SyncPromoAddressesAction::run($promo, $form->addresses);
        }
    }
}
