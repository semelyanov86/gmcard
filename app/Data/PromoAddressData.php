<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Address;
use App\ValueObjects\PhoneNumberValueObject;
use Spatie\LaravelData\Data;

/**
 * One address block of the promo form.
 */
final class PromoAddressData extends Data
{
    public function __construct(
        public ?int $id = null,
        public ?string $address = null,
        public ?string $schedule = null,
        public ?string $phone = null,
        public ?string $phone2 = null,
    ) {}

    public static function fromAddress(Address $address): self
    {
        return new self(
            id: $address->id,
            address: $address->name,
            schedule: $address->openHoursList()['schedule'] ?? null,
            phone: $address->phone?->toE164(),
            phone2: $address->phone_secondary?->toE164(),
        );
    }

    public function isBlank(): bool
    {
        return blank($this->address) && blank($this->schedule) && blank($this->phone) && blank($this->phone2);
    }

    /**
     * @return array{name: string, open_hours: array{schedule: string}|null, phone: string|null, phone_secondary: string|null}
     */
    public function toAddressAttributes(): array
    {
        return [
            'name' => $this->address ?? '',
            'open_hours' => blank($this->schedule) ? null : ['schedule' => $this->schedule],
            'phone' => PhoneNumberValueObject::from($this->phone)?->toE164(),
            'phone_secondary' => PhoneNumberValueObject::from($this->phone2)?->toE164(),
        ];
    }

    /**
     * What the owner changed in the opened form. The rest of the address may hold more than the form can show.
     *
     * @return array<string, mixed>
     */
    public function changesFrom(Address $address): array
    {
        $shown = self::fromAddress($address)->toAddressAttributes();

        return array_filter(
            $this->toAddressAttributes(),
            static fn (mixed $value, string $attribute): bool => $value !== $shown[$attribute],
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
