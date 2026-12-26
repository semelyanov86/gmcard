<?php

declare(strict_types=1);

namespace App\Casts;

use App\Services\Content\RichText;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps a formatted text within the common rules. A text stored before these rules is only read by them, its row
 * changes with the next edit.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class RichTextCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return is_string($value) ? resolve(RichText::class)->normalize($value) : null;
    }

    /**
     * @param  string|null  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : resolve(RichText::class)->normalize($value);
    }
}
