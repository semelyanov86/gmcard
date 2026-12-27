<?php

declare(strict_types=1);

namespace App\Http\Requests\Promo;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Validator;

/**
 * A request for a portion of a list of promos, see App\Actions\Promo\PaginatePromosAction.
 *
 * @mixin FormRequest
 */
trait HasPromoCursor
{
    /**
     * Where the asked portion starts, null for the first one.
     */
    public function cursor(): ?string
    {
        return $this->filled('cursor') ? $this->string('cursor')->toString() : null;
    }

    /**
     * The values of a cursor go to the database as they are, so only a cursor that the site could make is accepted.
     *
     * @return list<string|Closure>
     */
    private function cursorRules(): array
    {
        return ['nullable', 'string', 'max:255', static function (string $attribute, mixed $value, Closure $fail): void {
            $position = Cursor::fromEncoded(is_string($value) ? $value : null)?->toArray() ?? [];
            $rules = [
                'listed_at' => ['required', 'date_format:Y-m-d H:i:s'],
                'id' => ['required', 'integer:strict'],
                '_pointsToNextItems' => ['accepted'],
            ];

            if (Validator::make($position, $rules)->fails()) {
                $fail('promo.unknown_cursor')->translate();
            }
        }];
    }
}
