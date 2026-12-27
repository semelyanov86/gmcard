<?php

declare(strict_types=1);

namespace App\Http\Requests\Promo;

use App\Data\CreatePromoData;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\NestedRules;
use Override;

/**
 * The part of the promo form that visitors see. What is not filled in yet does not stop a preview, a wrong value is
 * refused with the same message as on saving.
 */
class PreviewPromoRequest extends UpdatePromoRequest
{
    private const array SHOWN_FIELDS = [
        'promo_type_id', 'title', 'description', 'conditions', 'minimum_order_amount', 'promo_code', 'free_delivery',
        'duration_days', 'addresses', 'schedule', 'social_links', 'simple_action_button_id',
    ];

    private const array OPTIONAL_FIELDS = ['title', 'description', 'simple_action_button_id'];

    /**
     * @return array<string, array<int, mixed>|NestedRules>
     */
    #[Override]
    public function rules(): array
    {
        $rules = array_filter(
            parent::rules(),
            static fn (string $field): bool => in_array(Str::before($field, '.'), self::SHOWN_FIELDS, true),
            ARRAY_FILTER_USE_KEY,
        );

        foreach (self::OPTIONAL_FIELDS as $field) {
            $rules[$field] = [
                'nullable',
                ...array_filter(Arr::wrap($rules[$field]), static fn (mixed $rule): bool => $rule !== 'required'),
            ];
        }

        return $rules;
    }

    public function form(): CreatePromoData
    {
        return CreatePromoData::from([
            'category_ids' => [],
            'city_ids' => [],
            ...$this->validated(),
            'title' => $this->validated('title') ?? '',
            'description' => $this->validated('description') ?? '',
            'user_id' => $this->user()?->id,
        ]);
    }
}
