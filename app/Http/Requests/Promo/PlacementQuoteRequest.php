<?php

declare(strict_types=1);

namespace App\Http\Requests\Promo;

use App\Data\PlacementOrderData;
use App\Models\Promo;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class PlacementQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $promo = $this->route('promo');

        return ! $promo instanceof Promo || $promo->user_id === $this->user()?->id;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $promo = $this->route('promo');

        return CreatePromoRequest::placementRules(
            $promo instanceof Promo ? $promo->maxPlacementDaysForForm() : Promo::MAX_PLACEMENT_DAYS,
        );
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return trans('promo.validation');
    }

    public function order(): PlacementOrderData
    {
        return new PlacementOrderData(
            days: $this->integer('duration_days'),
            inBanner: $this->boolean('show_in_banner'),
            useBonuses: $this->boolean('use_bonus_balance'),
        );
    }
}
