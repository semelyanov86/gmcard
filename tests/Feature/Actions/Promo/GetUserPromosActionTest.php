<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Promo;

use App\Actions\Promo\GetUserPromosAction;
use App\Data\PromoListItemData;
use App\Enums\ProfileTab;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use Tests\PromoDatabaseTestCase;

class GetUserPromosActionTest extends PromoDatabaseTestCase
{
    public function test_groups_promos_by_status_and_shows_new_ones_first(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        Promo::factory()->active()->create();

        $expected = [
            'active' => [$this->createPromo($user, 'active'), $this->createPromo($user, 'scheduled')],
            'completed' => [$this->createPromo($user, 'completed')],
            'drafts' => [$this->createPromo($user, 'draft')],
            'pending' => [$this->createPromo($user, 'pending')],
            'rejected' => [$this->createPromo($user, 'rejected')],
        ];

        foreach ($expected as $tab => $ids) {
            $page = GetUserPromosAction::run($user, ProfileTab::from($tab));

            $this->assertSame(array_reverse($ids), array_column($page->promos, 'id'), $tab);
            $this->assertNull($page->nextCursor, $tab);
        }
    }

    public function test_returns_empty_lists_when_no_promos(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        foreach (ProfileTab::OWN_PROMOS as $tab) {
            $this->assertSame([], GetUserPromosAction::run($user, $tab)->promos, $tab->value);
        }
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

        $promos = GetUserPromosAction::run($user, ProfileTab::ACTIVE)->promos;

        $this->assertCount(1, $promos);
        $firstActivePromo = $promos[0];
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
