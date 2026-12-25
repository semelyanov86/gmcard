<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Promo;
use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * The signed-in user as every page of the site sees them. What only one page shows is passed by its controller.
 */
final class CurrentUserData extends Data
{
    /**
     * @param  array{moderatePromos: bool}  $can  Decisions of the policies that the interface follows
     */
    public function __construct(
        public string $name,
        public string $email,
        public array $can,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            name: $user->name,
            email: $user->email,
            can: ['moderatePromos' => $user->can('moderate', Promo::class)],
        );
    }
}
