<?php

declare(strict_types=1);

namespace Tests\Feature\Policies;

use App\Models\CrmSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesActors;
use Tests\TestCase;

class CrmSyncPolicyTest extends TestCase
{
    use CreatesActors;
    use RefreshDatabase;

    #[DataProvider('everyActor')]
    public function test_only_administrators_see_and_repeat_the_syncs_and_nobody_changes_them(string $actor): void
    {
        $user = $this->createActor($actor);
        $sync = CrmSync::factory()->failed()->createOne(['user_id' => $user->id]);
        $isAdministrator = in_array($actor, self::ADMINISTRATORS, true);

        foreach (['viewAny', 'repeat'] as $ability) {
            $this->assertSame($isAdministrator, $user->can($ability, $sync), $ability);
        }

        foreach (['create', 'update', 'delete', 'deleteAny'] as $ability) {
            $this->assertFalse($user->can($ability, $sync), $ability);
        }
    }
}
