<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoAddressData;
use App\Models\Address;
use App\Models\Promo;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Makes the addresses of a promo match the address blocks of its form.
 *
 * Removed addresses are only detached, because other records may use them.
 *
 * @method static void run(Promo $promo, array<int, PromoAddressData> $addresses)
 */
final readonly class SyncPromoAddressesAction
{
    use AsAction;

    /**
     * @param  array<int, PromoAddressData>  $addresses
     */
    public function handle(Promo $promo, array $addresses): void
    {
        $attached = $promo->addresses()->get()->keyBy('id');
        $attachedIds = $attached->keys()->all();
        $addressIds = [];

        foreach ($addresses as $data) {
            if ($data->isBlank()) {
                continue;
            }

            // Only addresses of this promo are matched. Any other id is ignored
            // and the block is saved as a new address.
            $address = $data->id === null ? null : $attached->pull($data->id);

            $addressIds[] = $address === null
                ? Address::create($data->toAddressAttributes())->id
                : $this->updateAddress($promo, $address, $data)->id;
        }

        // The order of the addresses is the order of the pivot rows.
        if ($addressIds !== $attachedIds) {
            $promo->addresses()->detach();
            $promo->addresses()->attach($addressIds);
        }
    }

    /**
     * Writes only what differs from the opened form. An address that something
     * else uses is left alone and the promo gets its own changed copy.
     */
    private function updateAddress(Promo $promo, Address $address, PromoAddressData $data): Address
    {
        $shown = PromoAddressData::fromAddress($address)->toAddressAttributes();
        $changes = array_filter(
            $data->toAddressAttributes(),
            static fn (mixed $value, string $attribute): bool => $value !== $shown[$attribute],
            ARRAY_FILTER_USE_BOTH,
        );

        if ($changes === []) {
            return $address;
        }

        if ($this->isUsedElsewhere($promo, $address)) {
            $address = $address->replicate();
        }

        $address->fill($changes)->save();

        return $address;
    }

    private function isUsedElsewhere(Promo $promo, Address $address): bool
    {
        return $address->promos()->whereKeyNot($promo->id)->exists()
            || $address->organisations()->exists();
    }
}
