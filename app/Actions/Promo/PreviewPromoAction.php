<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Data\PromoAddressData;
use App\Data\PromoShowData;
use App\Models\Address;
use App\Models\Promo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Shows an unsaved form as the page that visitors would see after its approval. Nothing is saved, so there is neither
 * a placement nor a record in the CRM. The photos stay in the browser of the owner, the form shows them itself.
 *
 * @method static PromoShowData run(Promo $promo, CreatePromoData $form)
 */
final readonly class PreviewPromoAction
{
    use AsAction;

    /**
     * @throws ValidationException
     */
    public function handle(Promo $promo, CreatePromoData $form): PromoShowData
    {
        $addresses = $this->getAddresses($promo, $form->addresses);

        FillPromoFromFormAction::run($promo, $form);

        // A running term stays, any other one starts with the publication.
        if ($promo->started_at === null || $promo->isPlacementOver()) {
            $promo->forceFill(['started_at' => null, 'placement_days' => $form->durationDays]);
        }

        $promo->forceFill(['img' => null])
            ->unsetRelations()
            ->setRelation('photos', new Collection())
            ->setRelation('addresses', $addresses);

        return PromoShowData::fromPromo($promo);
    }

    /**
     * The same as SyncPromoAddressesAction saves: without blank blocks, and with everything of a stored address that the
     * owner did not change.
     *
     * @param  array<int, PromoAddressData>|null  $blocks
     * @return Collection<int, Address>
     */
    private function getAddresses(Promo $promo, ?array $blocks): Collection
    {
        if ($blocks === null) {
            return $promo->addresses;
        }

        $stored = $promo->addresses->keyBy('id');
        $addresses = new Collection();

        foreach ($blocks as $block) {
            if (! $block->isBlank()) {
                $address = $block->id === null ? null : $stored->pull($block->id);
                $addresses->push($address === null
                    ? new Address($block->toAddressAttributes())
                    : $address->fill($block->changesFrom($address)));
            }
        }

        return $addresses;
    }
}
