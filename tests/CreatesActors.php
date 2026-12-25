<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Database\Seeders\Auth\PermissionsSeeder;
use Database\Seeders\Auth\RolesSeeder;

/**
 * Users with the roles and the permissions of a real installation, their combinations and permissions given directly.
 */
trait CreatesActors
{
    /** Who works with promos and dictionaries in the panel. */
    protected const array PANEL_MODERATORS = ['a user who may moderate', 'a moderator', 'a user and moderator', ...self::ADMINISTRATORS];

    /** Who approves and rejects promos on the site. */
    protected const array MODERATORS = ['a user who may moderate only on the site', ...self::PANEL_MODERATORS];

    protected const array ADMINISTRATORS = ['an admin', 'a user and admin', ...self::SUPER_ADMINS];

    protected const array SUPER_ADMINS = ['a super admin', 'a user and super admin'];

    /** @var array<string, array{list<string>, list<string>}> Roles and direct permissions */
    private const array ACTORS = [
        'a user' => [['user'], []],
        'a user without roles' => [[], []],
        'a user who may enter the panel' => [['user'], ['access admin']],
        'a user who may moderate' => [['user'], ['access admin', 'moderate promos']],
        'a user who may moderate only on the site' => [['user'], ['moderate promos']],
        'a moderator' => [['moderator'], []],
        'a user and moderator' => [['user', 'moderator'], []],
        'an admin' => [['admin'], []],
        'a user and admin' => [['user', 'admin'], []],
        'a super admin' => [['super-admin'], []],
        'a user and super admin' => [['user', 'super-admin'], []],
    ];

    /**
     * @return iterable<string, array{string}>
     */
    public static function everyActor(): iterable
    {
        foreach (array_keys(self::ACTORS) as $actor) {
            yield $actor => [$actor];
        }
    }

    private function createActor(string $actor): User
    {
        $this->seed([RolesSeeder::class, PermissionsSeeder::class]);
        [$roles, $permissions] = self::ACTORS[$actor];
        /** @var User $user */
        $user = User::factory()->create();

        return $user->assignRole($roles)->givePermissionTo($permissions);
    }
}
