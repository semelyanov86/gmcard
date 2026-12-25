<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Address;
use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static Promo run(Promo $sourcePromo, positive-int $userId)
 */
final readonly class DuplicatePromoAction
{
    use AsAction;

    public function __construct(private PromoLifecycle $lifecycle) {}

    /**
     * @param  positive-int  $userId
     */
    public function handle(Promo $sourcePromo, int $userId): Promo
    {
        return DB::transaction(function () use ($sourcePromo, $userId): Promo {
            // The copy shares the photo files. The lock keeps them from being deleted meanwhile.
            $sourcePromo = Promo::query()
                ->with(['categories', 'cities', 'addresses', 'photos'])
                ->lockForUpdate()
                ->findOrFail($sourcePromo->id);

            LoadPromoTypesAction::run(new Collection([$sourcePromo]));

            $newPromo = $sourcePromo->replicate();

            if ($sourcePromo->promoType !== null) {
                $newPromo->promo_type_id = $sourcePromo->promoType->id;
                $newPromo->type = $sourcePromo->systemType();
            }

            $newPromo->user_id = $userId;
            $newPromo->raise_on_top_hours = 0;
            $newPromo->restart_after_finish_days = 0;

            $this->lifecycle->saveCopy($newPromo, min($sourcePromo->placementDaysForForm(), Promo::MAX_PLACEMENT_DAYS));

            $newPromo->categories()->sync($sourcePromo->categories->pluck('id')->all());
            $newPromo->cities()->sync($sourcePromo->cities->pluck('id')->all());

            $newAddressIds = [];

            foreach ($sourcePromo->addresses as $address) {
                $newAddress = Address::create([
                    'name' => $address->name,
                    'open_hours' => $address->open_hours,
                    'phone' => $address->phone,
                    'phone_secondary' => $address->phone_secondary,
                    'website' => $address->website,
                ]);
                $newAddressIds[] = $newAddress->id;
            }

            if (! empty($newAddressIds)) {
                $newPromo->addresses()->sync($newAddressIds);
            }

            foreach ($sourcePromo->photos as $photo) {
                $newPromo->photos()->create([
                    'path' => $photo->path,
                    'sort_order' => $photo->sort_order,
                ]);
            }

            return $newPromo;
        });
    }
}
