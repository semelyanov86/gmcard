<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Actions\Promo\RejectPromoAction;
use App\Actions\Promo\UpdatePromoAction;
use App\Data\ApprovePromoData;
use App\Data\CreatePromoData;
use App\Data\RejectPromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\PromoModerationDecision;
use Tests\PromoDatabaseTestCase;
use Tests\RunsCompetingProcesses;

class PromoDecisionConcurrencyTest extends PromoDatabaseTestCase
{
    use RunsCompetingProcesses;

    public function test_only_one_of_two_simultaneous_decisions_is_applied(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create();
        $approval = new ApprovePromoData($promo->id, $this->createOwner()->id, revision: 1);
        $rejection = new RejectPromoData($promo->id, $this->createOwner()->id, revision: 1, rejectionReason: 'Недостоверная информация');

        $this->compete(
            static fn (): Promo => Promo::query()->lockForUpdate()->findOrFail($promo->id),
            fn (): array => [
                $this->startClosure(static fn (): Promo => ApprovePromoAction::run($approval)),
                $this->startClosure(static fn () => RejectPromoAction::run($rejection)),
            ],
        );

        $promo->refresh();
        $decision = PromoModerationDecision::query()->sole();
        $isApproved = $promo->moderation_status === PromoModerationStatus::APPROVED;
        $this->assertSame($promo->moderation_status, $decision->status);
        $this->assertSame($isApproved ? $approval->moderatorId : $rejection->moderatorId, $decision->moderator_id);
        $this->assertSame($isApproved, $promo->started_at !== null);
        $this->assertSame($isApproved, $promo->rejected_at === null);
    }

    public function test_version_sent_during_a_decision_still_waits_for_its_own_one(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create(['name' => 'Старое название']);
        $approval = new ApprovePromoData($promo->id, $this->createOwner()->id, revision: 1);
        $change = CreatePromoData::from([
            ...$this->validInput(),
            'id' => $promo->id,
            'user_id' => $promo->user_id,
            'title' => 'Новое название',
            'is_draft' => false,
        ]);

        $this->compete(
            static fn (): Promo => Promo::query()->lockForUpdate()->findOrFail($promo->id),
            fn (): array => [
                $this->startClosure(static fn (): Promo => ApprovePromoAction::run($approval)),
                $this->startClosure(static fn (): Promo => UpdatePromoAction::run($change)),
            ],
        );

        $promo->refresh();
        $this->assertSame('Новое название', $promo->name);
        $this->assertSame(PromoModerationStatus::PENDING, $promo->moderation_status);
        $this->assertSame(2, $promo->moderation_revision);
        $this->assertNull($promo->approved_at);
    }
}
