<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Writes the user form of the admin panel. The form saves the roles itself, and the bonuses are changed by
 * the actions in App\Actions\BonusBalance.
 *
 * @method static User run(User $user, array<string, mixed> $form)
 */
final readonly class SaveUserInPanelAction
{
    use AsAction;

    /** What a user cannot change in the own profile. */
    private const array ADMINISTRATOR_FIELDS = [
        'email_verified_at',
        'password',
        'tariff_plan_id',
    ];

    /**
     * @param  array<string, mixed>  $form  Only the fields to change
     */
    public function handle(User $user, array $form): User
    {
        $user->fill(Arr::except($form, self::ADMINISTRATOR_FIELDS))
            ->forceFill(Arr::only($form, self::ADMINISTRATOR_FIELDS))
            ->save();

        return $user;
    }
}
