<?php

declare(strict_types=1);

namespace Tests\Feature\Policies;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\CreatesActors;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use CreatesActors;
    use RefreshDatabase;

    /** Accounts whose every role an admin can give. */
    private const array MANAGED_BY_ADMINS = ['a user', 'a user who may enter the panel', 'a user who may moderate', 'a user who may moderate only on the site', 'a moderator', 'a user and moderator'];

    #[DataProvider('everyActor')]
    public function test_accounts_are_managed_only_from_above(string $actor): void
    {
        $user = $this->createActor($actor);

        foreach (array_keys(self::ACTORS) as $owner) {
            $isAllowed = in_array($actor, self::SUPER_ADMINS, true)
                || (in_array($actor, self::ADMINISTRATORS, true) && in_array($owner, self::MANAGED_BY_ADMINS, true));
            $account = $this->createActor($owner);

            $this->assertSame($isAllowed, $user->can('update', $account), "{$actor} updates {$owner}");
            $this->assertSame($isAllowed, $user->can('delete', $account), "{$actor} deletes {$owner}");
        }

        $isAdministrator = in_array($actor, self::ADMINISTRATORS, true);
        $this->assertSame($isAdministrator, $user->can('viewAny', User::class));
        $this->assertSame($isAdministrator, $user->can('create', User::class));
        $this->assertSame($isAdministrator, $user->can('deleteAny', User::class));
    }

    public function test_admin_does_not_manage_an_account_with_a_role_the_admin_cannot_give(): void
    {
        $account = $this->createActor('a user')->assignRole(Role::findOrCreate('partner', 'web'));

        $this->assertFalse($this->createActor('an admin')->can('update', $account));
        $this->assertTrue($this->createActor('a super admin')->can('update', $account));
    }
}
