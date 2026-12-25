<?php

declare(strict_types=1);

namespace App\Casts;

use App\Enums\PromoType;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads promos.type, where a type is stored by its name. An unknown name is read as no type.
 *
 * @implements CastsAttributes<PromoType|null, PromoType|null>
 */
final class PromoTypeLabelCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?PromoType
    {
        return is_string($value) ? PromoType::tryFromLabel($value) : null;
    }

    /**
     * @param  PromoType|null  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value?->label();
    }
}
