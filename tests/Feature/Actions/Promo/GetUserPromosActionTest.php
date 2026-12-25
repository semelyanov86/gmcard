<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Promo;

use App\Actions\Promo\GetUserPromosAction;
use App\Data\PromoListItemData;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use Tests\PromoDatabaseTestCase;

class GetUserPromosActionTest extends PromoDatabaseTestCase
{
    public function test_groups_promos_by_status(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $expected = [
            'activePromos' => [$this->createPromo($user, 'active'), $this->createPromo($user, 'scheduled')],
            'completedPromos' => [$this->createPromo($user, 'completed')],
            'draftPromos' => [$this->createPromo($user, 'draft')],
            'moderationPromos' => [$this->createPromo($user, 'pending')],
            'rejectedPromos' => [$this->createPromo($user, 'rejected')],
        ];

        $result = GetUserPromosAction::run($user);

        $this->assertEquals($expected, array_map(static fn (array $promos): array => array_column($promos, 'id'), $result));
    }

    public function test_returns_empty_arrays_when_no_promos(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $result = GetUserPromosAction::run($user);

        $this->assertEmpty($result['activePromos']);
        $this->assertEmpty($result['completedPromos']);
        $this->assertEmpty($result['draftPromos']);
        $this->assertEmpty($result['moderationPromos']);
    }

    public function test_maps_to_promo_list_item_data(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create([
            'user_id' => $user->id,
            'name' => 'Test Promo',
            'description' => 'Test description',
        ]);

        $result = GetUserPromosAction::run($user);

        $this->assertCount(1, $result['activePromos']);
        $firstActivePromo = $result['activePromos'][0];
        $this->assertInstanceOf(PromoListItemData::class, $firstActivePromo);
        $this->assertEquals($promo->id, $firstActivePromo->id);
        $this->assertEquals('Test Promo', $firstActivePromo->name);
        $this->assertEquals('Test description', $firstActivePromo->description);
    }

    /**
     * @param  'active'|'completed'|'draft'|'pending'|'rejected'|'scheduled'  $state
     */
    private function createPromo(User $user, string $state): int
    {
        $factory = match ($state) {
            'draft', 'rejected' => Promo::factory()->state(['moderation_status' => PromoModerationStatus::from($state)]),
            default => Promo::factory()->{$state}(),
        };
        /** @var Promo $promo */
        $promo = $factory->create(['user_id' => $user->id]);

        return $promo->id;
    }
}
