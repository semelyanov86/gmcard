<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Casts\PhoneNumberCast;
use App\ValueObjects\PhoneNumberValueObject;
use Override;

/**
 * @property array<string, string>|string|null $open_hours
 * @property PhoneNumberValueObject|null $phone
 * @property PhoneNumberValueObject|null $phone_secondary
 */
class Address extends Model
{
    /** @use HasFactory<\Database\Factories\AddressFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'open_hours',
        'phone',
        'phone_secondary',
        'website',
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    /**
     * The promo form stores the hours under "schedule", the admin panel as plain text.
     *
     * @return array<string, string>|null
     */
    public function openHoursList(): ?array
    {
        return is_string($this->open_hours) ? ['schedule' => $this->open_hours] : $this->open_hours;
    }

    /**
     * @return HasMany<Organisation, $this>
     */
    public function organisations(): HasMany
    {
        return $this->hasMany(Organisation::class);
    }

    /**
     * @return BelongsToMany<Promo, $this, \Illuminate\Database\Eloquent\Relations\Pivot, 'pivot'>
     */
    public function promos(): BelongsToMany
    {
        return $this->belongsToMany(Promo::class, 'address_promo');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'open_hours' => 'array',
            'phone' => PhoneNumberCast::class,
            'phone_secondary' => PhoneNumberCast::class,
        ];
    }
}
