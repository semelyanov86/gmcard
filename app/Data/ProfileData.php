<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Spatie\LaravelData\Data;

/**
 * What the owner sees in the personal account besides the name and the email.
 */
final class ProfileData extends Data
{
    /**
     * @param  MoneyValueObject  $reservedBalance  A part of the balance that waits for the moderation of promos
     */
    public function __construct(
        public ?int $age,
        public ?string $job,
        public ?string $country,
        public ?int $city,
        public ?MoneyValueObject $balance,
        public MoneyValueObject $reservedBalance,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            // Zero stands for an age that nobody entered.
            age: $user->birth_date->age ?? ($user->age ?: null),
            job: $user->job,
            country: $user->country,
            city: $user->city,
            balance: $user->balance,
            reservedBalance: $user->reservedBalance(),
        );
    }
}
