<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Data\ApprovePromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

class ApprovePromoActionTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{PromoModerationStatus}>
     */
    public static function statusesWithoutAnOpenRequest(): array
    {
        return [
            'draft' => [PromoModerationStatus::DRAFT],
            'approved' => [PromoModerationStatus::APPROVED],
            'rejected' => [PromoModerationStatus::REJECTED],
        ];
    }

    public function test_first_approval_starts_the_whole_ordered_term(): void
    {
        $this->travelTo('2027-01-03 12:00:00');
        /** @var User $moderator */
        $moderator = User::factory()->create();
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create(['placement_days' => 1, 'available_till' => '2027-01-02 12:00:00']);

        ApprovePromoAction::run(new ApprovePromoData($promo->id, $moderator->id, revision: 1, message: 'Looks good!'));

        $promo->refresh();
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->moderation_status);
        $this->assertSame('2027-01-03 12:00:00', $promo->started_at?->toDateTimeString());
        $this->assertSame('2027-01-04 12:00:00', $promo->available_till?->toDateTimeString());
        $this->assertSame('2027-01-03 12:00:00', $promo->approved_at?->toDateTimeString());
        $this->assertSame($moderator->id, $promo->approved_by);
        $this->assertSame('Looks good!', $promo->approving_notes);
    }

    public function test_start_set_by_an_administrator_stays(): void
    {
        $this->travelTo('2027-01-03 12:00:00');
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create([
            'started_at' => '2027-01-10 09:00:00',
            'available_till' => '2027-01-12 09:00:00',
        ]);

        ApprovePromoAction::run(new ApprovePromoData($promo->id, $promo->user_id, revision: 1));

        $promo->refresh();
        $this->assertSame('2027-01-10 09:00:00', $promo->started_at?->toDateTimeString());
        $this->assertSame('2027-01-12 09:00:00', $promo->available_till?->toDateTimeString());
    }

    #[DataProvider('statusesWithoutAnOpenRequest')]
    public function test_refuses_a_promo_that_is_not_on_moderation(PromoModerationStatus $status): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['moderation_status' => $status, 'moderation_revision' => 1]);

        $this->assertThrows(
            static fn (): Promo => ApprovePromoAction::run(new ApprovePromoData($promo->id, $promo->user_id, revision: 1)),
            PromoTransitionException::class,
        );

        $this->assertSame($status, $promo->refresh()->moderation_status);
        $this->assertNull($promo->started_at);
        $this->assertDatabaseCount('promo_moderation_decisions', 0);
    }

    public function test_refuses_a_promo_without_a_known_term(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create(['placement_days' => null, 'available_till' => now()->addHours(30)]);

        $this->assertThrows(
            static fn (): Promo => ApprovePromoAction::run(new ApprovePromoData($promo->id, $promo->user_id, revision: 1)),
            PromoTransitionException::class,
            'Акция не одобрена: у неё не сохранился срок размещения.',
        );

        $this->assertSame(PromoModerationStatus::PENDING, $promo->refresh()->moderation_status);
    }
}
