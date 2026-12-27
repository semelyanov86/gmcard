<?php

declare(strict_types=1);

namespace App\Http\Requests\Promo;

use App\Actions\Promo\LoadPromoTypesAction;
use App\Data\PremiumOptionsData;
use App\Models\Address;
use App\Models\Promo;
use App\Models\PromoPhoto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Override;

class UpdatePromoRequest extends CreatePromoRequest
{
    #[Override]
    public function authorize(): bool
    {
        return Auth::check();
    }

    #[Override]
    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        $rules = parent::rules();

        // Kept and removed photos are listed together, so the list can be longer than the gallery.
        $rules['gallery'] = ['nullable', 'array', 'max:' . PromoPhoto::MAX_PER_PROMO * 2];
        $rules['gallery.*.id'] = ['nullable', 'integer', 'min:0'];
        $rules['gallery.*.file'] = $rules['photos.*'];
        $rules['gallery.*.remove'] = ['boolean'];
        $rules['addresses.*.id'] = ['nullable', 'integer'];

        $promo = $this->route('promo');

        if ($promo instanceof Promo) {
            $rules = [...$rules, ...self::placementRules($promo->maxPlacementDaysForForm())];
        }

        return $rules;
    }

    #[Override]
    protected function currentPromoTypeId(): ?int
    {
        $promo = $this->route('promo');

        if (! $promo instanceof Promo) {
            return null;
        }

        LoadPromoTypesAction::run(new Collection([$promo]));

        return $promo->promoType?->id;
    }

    #[Override]
    protected function currentActionButtonId(): ?int
    {
        $promo = $this->route('promo');

        return $promo instanceof Promo ? $promo->simple_action_button_id : null;
    }

    #[Override]
    protected function storedPhones(): array
    {
        $promo = $this->route('promo');

        if (! $promo instanceof Promo) {
            return [];
        }

        return $promo->addresses
            ->flatMap(static fn (Address $address): array => [
                $address->phone?->toE164(),
                $address->phone_secondary?->toE164(),
            ])
            ->filter()
            ->values()
            ->all();
    }

    #[Override]
    protected function storedPremiumOptions(): ?PremiumOptionsData
    {
        $promo = $this->route('promo');

        return $promo instanceof Promo ? PremiumOptionsData::fromPromo($promo) : null;
    }

    #[Override]
    protected function keepsUnknownStart(): bool
    {
        $promo = $this->route('promo');

        return $promo instanceof Promo
            && $promo->schedule()->mayKeepUnknownStart($this->input('schedule.timeRange.end'));
    }
}
