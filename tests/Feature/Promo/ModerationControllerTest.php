<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;
use Override;

class ModerationControllerTest extends PromoDatabaseTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        if (! Permission::query()->where('name', 'moderate promos')->exists()) {
            Permission::create(['name' => 'moderate promos', 'guard_name' => 'web']);
        }

        if (! Role::query()->where('name', 'moderator')->exists()) {
            Role::create(['name' => 'moderator', 'guard_name' => 'web']);
        }

        $moderatorRole = Role::findByName('moderator', 'web');
        $moderatorRole->givePermissionTo('moderate promos');
    }

    public function test_only_a_waiting_promo_has_a_page_for_moderators(): void
    {
        /** @var User $moderator */
        $moderator = User::factory()->create();
        $moderator->assignRole('moderator');
        /** @var Promo $waiting */
        $waiting = Promo::factory()->pending()->create(['name' => 'Ждёт решения']);
        /** @var Promo $published */
        $published = Promo::factory()->active()->create();
        /** @var Promo $draft */
        $draft = Promo::factory()->create();

        $page = $this->actingAs($moderator)->get(route('moderation.promos.show', $waiting))->assertOk();

        $this->assertSame('Ждёт решения', $page->inertiaProps('promo.name'));
        $this->assertTrue($page->inertiaProps('isModeration'));
        $this->get(route('moderation.promos.show', $published))->assertNotFound();
        $this->get(route('moderation.promos.show', $draft))->assertNotFound();
        $this->get(route('promo.show', $waiting))->assertNotFound();
    }

    public function test_reject_form_opens_in_modal_over_profile(): void
    {
        /** @var User $moderator */
        $moderator = User::factory()->create();
        $moderator->assignRole('moderator');
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->actingAs($moderator)->get(route('moderation.promos.reject-form', $promo));

        $response->assertOk();
        $response->assertModal('Modals/RejectPromoModal', route('profile', ['tab' => 'moderation'], absolute: false));
    }

    public function test_reject_form_requires_moderation_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->actingAs($user)->get(route('moderation.promos.reject-form', $promo));

        $response->assertForbidden();
    }

    public function test_approve_requires_authentication(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->post(route('moderation.promos.approve', $promo));

        $response->assertRedirect(route('login'));
    }

    public function test_approve_requires_moderation_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->actingAs($user)->post(route('moderation.promos.approve', $promo));

        $response->assertForbidden();
    }

    public function test_approve_approves_promo(): void
    {
        /** @var User $moderator */
        $moderator = User::factory()->create();
        $moderator->assignRole('moderator');
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->actingAs($moderator)->post(route('moderation.promos.approve', $promo), [
            'revision' => 1,
            'message' => 'Looks good!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Акция одобрена');

        $promo->refresh();
        $this->assertEquals(PromoModerationStatus::APPROVED, $promo->moderation_status);
        $this->assertEquals($moderator->id, $promo->approved_by);
        $this->assertEquals('Looks good!', $promo->approving_notes);
    }

    public function test_reject_requires_authentication(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->post(route('moderation.promos.reject', $promo), [
            'rejection_reason' => 'Test rejection reason',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_reject_requires_moderation_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->actingAs($user)->post(route('moderation.promos.reject', $promo), [
            'rejection_reason' => 'Test rejection reason',
        ]);

        $response->assertForbidden();
    }

    public function test_reject_rejects_promo(): void
    {
        /** @var User $moderator */
        $moderator = User::factory()->create();
        $moderator->assignRole('moderator');
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        $response = $this->actingAs($moderator)->post(route('moderation.promos.reject', $promo), [
            'revision' => 1,
            'rejection_reason' => 'Inappropriate content',
            'message' => 'Please review guidelines',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Акция отклонена');

        $promo->refresh();
        $this->assertEquals(PromoModerationStatus::REJECTED, $promo->moderation_status);
        $this->assertEquals($moderator->id, $promo->rejected_by);
        $this->assertEquals('Inappropriate content', $promo->rejection_reason);
    }
}
