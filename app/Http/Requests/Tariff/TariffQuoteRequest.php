<?php

declare(strict_types=1);

namespace App\Http\Requests\Tariff;

use App\Data\TariffOrderData;
use App\Enums\TariffPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class TariffQuoteRequest extends FormRequest
{
    private const int MAX_CODE_LENGTH = 40;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::enum(TariffPeriod::class)],
            'promo_code' => ['nullable', 'string', 'max:' . self::MAX_CODE_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'period.*' => __('tariff.validation.period'),
            'promo_code.*' => __('tariff.validation.promo_code', ['max' => self::MAX_CODE_LENGTH]),
            'expected_total.*' => __('tariff.validation.expected_total'),
        ];
    }

    public function order(): TariffOrderData
    {
        $code = mb_strtoupper(mb_trim($this->string('promo_code')->toString()));

        return new TariffOrderData(
            period: $this->enum('period', TariffPeriod::class),
            promoCode: $code === '' ? null : $code,
        );
    }
}
