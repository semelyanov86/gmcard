<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Promo;

use App\Actions\Promo\RejectPromoAction;
use App\Data\RejectPromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Models\User;
use Tests\PromoDatabaseTestCase;

class RejectPromoActionTest extends PromoDatabaseTestCase
{
    public function test_rejects_promo(): void
    {
        $this->travelTo('2027-01-03 12:00:00');
        /** @var User $moderator */
        $moderator = User::factory()->create();
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();

        RejectPromoAction::run(new RejectPromoData(
            promoId: $promo->id,
            moderatorId: $moderator->id,
            revision: 1,
            rejectionReason: 'Inappropriate content',
            message: 'Please review guidelines',
        ));

        $promo->refresh();
        $this->assertSame(PromoModerationStatus::REJECTED, $promo->moderation_status);
        $this->assertSame('2027-01-03 12:00:00', $promo->rejected_at?->toDateTimeString());
        $this->assertSame($moderator->id, $promo->rejected_by);
        $this->assertSame('Inappropriate content', $promo->rejection_reason);
        $this->assertSame('Please review guidelines', $promo->rejection_message);
        $this->assertNull($promo->started_at);
    }

    public function test_late_rejection_does_not_take_a_published_promo_off_the_site(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create(['approved_by' => User::factory(), 'approving_notes' => 'Looks good!']);

        $this->assertThrows(
            static fn () => RejectPromoAction::run(new RejectPromoData($promo->id, $promo->user_id, revision: 1, rejectionReason: 'Content violation')),
            PromoTransitionException::class,
        );

        $promo->refresh();
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->moderation_status);
        $this->assertSame('Looks good!', $promo->approving_notes);
        $this->assertNull($promo->rejection_reason);
        $this->assertDatabaseCount('promo_moderation_decisions', 0);
    }

    /**
     * Until the owner changes the promo, its last saving is the only source of the days.
     */
    public function test_rejection_keeps_the_term_of_the_previous_release(): void
    {
        $this->travelTo('2027-01-03 12:00:00');
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create([
            'placement_days' => null,
            'created_at' => '2026-12-31 08:30:00',
            'updated_at' => '2027-01-01 12:00:00',
            'available_till' => '2027-01-08 12:00:00',
        ]);

        RejectPromoAction::run(new RejectPromoData($promo->id, $promo->user_id, revision: 1, rejectionReason: 'Content violation'));

        $this->assertSame(7, $promo->refresh()->placementDays());
    }
}
