<?php

declare(strict_types=1);

namespace App\Http\Requests\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\PromoType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * @phpstan-type PromoFilters array{city?: int|null, min_discount?: int|null, promo_type?: int|null, search?: string|null}
 */
class PromoFilterRequest extends FormRequest
{
    use HasPromoCursor;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string|Closure>>
     */
    public function rules(): array
    {
        return [
            'city' => ['nullable', 'integer', 'exists:cities,id'],
            'min_discount' => ['nullable', 'integer', 'min:1', 'max:100'],
            'promo_type' => ['nullable', 'integer', 'exists:promo_types,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'cursor' => $this->cursorRules(),
        ];
    }

    /**
     * Without them the home page shows its own selection.
     */
    public function hasFilters(): bool
    {
        return array_filter($this->filters(), static fn (mixed $value): bool => $value !== null) !== [];
    }

    /**
     * @return array{city: int|null, min_discount: int|null, promo_type: int|null, search: string|null}
     */
    public function filters(): array
    {
        $searchRaw = $this->input('search');
        $search = is_string($searchRaw) ? mb_trim($searchRaw) : '';

        return [
            'city' => $this->integer('city') ?: null,
            'min_discount' => $this->integer('min_discount') ?: null,
            'promo_type' => $this->integer('promo_type') ?: null,
            'search' => $search !== '' ? $search : null,
        ];
    }

    /**
     * A link of the site menu names a system type by its code, because its id is another one in every database.
     */
    #[Override]
    protected function prepareForValidation(): void
    {
        $type = $this->input('promo_type');
        $code = is_string($type) ? PromoTypeEnum::tryFrom($type) : null;

        if ($code !== null) {
            $this->merge(['promo_type' => PromoType::query()->where('code', $code->value)->value('id')]);
        }
    }
}
