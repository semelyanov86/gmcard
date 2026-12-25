<?php

declare(strict_types=1);

namespace Tests\Feature\Policies;

use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class PromoPolicyTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    private const array OWNER_ABILITIES = ['update', 'duplicate', 'complete', 'delete'];

    /**
     * @return array<string, array{string, bool}>
     */
    public static function publicStates(): array
    {
        return [
            'draft' => ['draft', false],
            'pending' => ['pending', false],
            'rejected' => ['rejected', false],
            'scheduled' => ['scheduled', false],
            'active' => ['active', true],
            'completed' => ['completed', true],
        ];
    }

    #[DataProvider('everyActor')]
    public function test_owner_works_with_the_own_promo_and_nobody_with_a_promo_of_another_user(string $actor): void
    {
        $user = $this->createActor($actor);
        $own = Promo::factory()->active()->createOne(['user_id' => $user->id]);
        $foreign = Promo::factory()->active()->createOne();

        foreach (self::OWNER_ABILITIES as $ability) {
            $this->assertTrue($user->can($ability, $own), "{$ability} the own promo");
            $this->assertFalse($user->can($ability, $foreign), "{$ability} a promo of another user");
        }
    }

    #[DataProvider('everyActor')]
    public function test_permission_to_moderate_opens_the_moderation_and_the_promos_of_the_panel(string $actor): void
    {
        $user = $this->createActor($actor);
        $promo = Promo::factory()->pending()->createOne();
        $isModerator = in_array($actor, self::MODERATORS, true);

        $this->assertSame($isModerator, $user->can('moderate', $promo));
        $this->assertSame($isModerator, $user->can('manage', $promo));
    }

    public function test_super_admin_moderates_without_a_row_of_the_permission_but_does_not_own_the_promos(): void
    {
        $user = $this->createActor('a super admin');
        Role::findByName('super-admin', 'web')->syncPermissions([]);
        $promo = Promo::factory()->pending()->createOne();

        $this->assertTrue($user->can('moderate', $promo));
        $this->assertFalse($user->can('update', $promo));
    }

    public function test_guest_can_do_nothing_with_a_promo_but_view_it(): void
    {
        $promo = Promo::factory()->active()->createOne();

        $this->assertTrue(Gate::allows('view', $promo));

        foreach ([...self::OWNER_ABILITIES, 'moderate', 'manage'] as $ability) {
            $this->assertFalse(Gate::allows($ability, $promo), $ability);
        }
    }

    #[DataProvider('publicStates')]
    public function test_only_a_published_promo_has_a_public_page(string $state, bool $isPublic): void
    {
        $factory = match ($state) {
            'draft', 'rejected' => Promo::factory()->state(['moderation_status' => PromoModerationStatus::from($state)]),
            default => Promo::factory()->{$state}(),
        };
        /** @var Promo $promo */
        $promo = $factory->create();
        /** @var User $owner */
        $owner = $promo->user;

        foreach ([null, $owner, $this->createActor('a super admin')] as $viewer) {
            $this->assertSame($isPublic, Gate::forUser($viewer)->allows('view', $promo));
        }

        $this->get(route('promo.show', $promo))->assertStatus($isPublic ? 200 : 404);
    }
}
