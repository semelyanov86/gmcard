<?php

declare(strict_types=1);

namespace App\Http\Requests\Tariff;

use Override;

final class StoreTariffRequestRequest extends TariffQuoteRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'expected_total' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * The price that the user saw, in kopecks. Null when the plan had no price.
     */
    public function expectedTotal(): ?int
    {
        return $this->filled('expected_total') ? $this->integer('expected_total') : null;
    }
}
