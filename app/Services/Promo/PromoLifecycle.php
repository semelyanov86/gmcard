<?php

declare(strict_types=1);

namespace App\Services\Promo;

use App\Data\PlacementOrderData;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoRestartSkipReason;
use App\Enums\Promo\PromoState;
use App\Exceptions\PromoTransitionException;
use App\Models\Promo;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * The only place that changes the moderation status of a promo, moves the dates of its placement by the rules
 * and reserves, charges or releases the price. Besides it, an administrator can set the dates by hand in the
 * admin panel.
 *
 * Every method saves the promo together with the changes already made to it. Call it inside of
 * App\Services\Promo\PromoTransaction, otherwise a parallel change would be overwritten.
 */
final readonly class PromoLifecycle
{
    public function __construct(private PlacementBilling $billing) {}

    /**
     * A new draft, or a promo that its owner takes back from the site or from moderation. The price of a promo
     * that was not published yet is free again.
     *
     * @throws ValidationException
     */
    public function saveAsDraft(Promo $promo, PlacementOrderData $order): void
    {
        $this->orderPlacement($promo, $order);
        $this->forgetDecision($promo);
        $this->billing->release($promo);

        $promo->moderation_status = PromoModerationStatus::DRAFT;
        $promo->save();
    }

    /**
     * A copy is a new promo: nothing is paid for it and it has never been published.
     *
     * @throws ValidationException
     */
    public function saveCopy(Promo $copy, int $days): void
    {
        $copy->moderation_revision = 0;
        $this->forgetPlacement($copy);

        $this->saveAsDraft($copy, new PlacementOrderData($days, $copy->show_on_home));
    }

    /**
     * Sends the current version to moderation and reserves its price, unless the placement is already paid.
     * A decision about any earlier version is not accepted any more.
     *
     * @throws ValidationException
     */
    public function submit(Promo $promo, PlacementOrderData $order): void
    {
        $this->orderPlacement($promo, $order);
        $this->forgetDecision($promo);

        $promo->moderation_status = PromoModerationStatus::PENDING;
        $promo->moderation_revision = $promo->moderationRevision() + 1;
        $promo->save();

        $this->billing->reserve($promo, $order);
    }

    /**
     * The content is changed in the admin panel. A moderator who opened the promo before that has to look at it again.
     */
    public function requireNewDecision(Promo $promo): void
    {
        // The page was opened before the lock, so its copy of the promo may be older than the stored one.
        $current = Promo::query()->lockForUpdate()->findOrFail($promo->id);

        if ($current->moderation_status === PromoModerationStatus::PENDING) {
            $promo->moderation_revision = $current->moderationRevision() + 1;
        }
    }

    /**
     * The first approval charges the reserved price and starts the whole ordered term. Later ones neither
     * charge anything nor move the dates.
     *
     * @param  int|null  $revision  The version that the moderator saw, null when the request does not tell it
     *
     * @throws PromoTransitionException
     */
    public function approve(Promo $promo, ?int $revision, int $moderatorId, ?string $notes): void
    {
        $this->ensureModeratorSawCurrentVersion($promo, $revision);

        $now = CarbonImmutable::now();

        if ($promo->started_at === null) {
            $this->startTerm($promo, $promo->placementDays() ?? throw PromoTransitionException::placementDaysAreUnknown(), $now);
        }

        $promo->moderation_status = PromoModerationStatus::APPROVED;
        $promo->approved_at = $now;
        $promo->approved_by = $moderatorId;
        $promo->approving_notes = $notes;
        $promo->save();

        $this->billing->settle($promo);
        $this->recordDecision($promo, $moderatorId, null, $notes);
    }

    /**
     * The price of a promo that was not published yet is free again.
     *
     * @param  int|null  $revision  The version that the moderator saw, null when the request does not tell it
     *
     * @throws PromoTransitionException
     */
    public function reject(Promo $promo, ?int $revision, int $moderatorId, string $reason, ?string $message): void
    {
        $this->ensureModeratorSawCurrentVersion($promo, $revision);

        // Saving moves "updated_at", which may be the only source of the days in a promo of the previous release.
        $promo->placement_days = $promo->placementDays();
        $this->billing->release($promo);
        $promo->moderation_status = PromoModerationStatus::REJECTED;
        $promo->rejected_at = CarbonImmutable::now();
        $promo->rejected_by = $moderatorId;
        $promo->rejection_reason = $reason;
        $promo->rejection_message = $message;
        $promo->save();

        $this->recordDecision($promo, $moderatorId, $reason, $message);
    }

    /**
     * @throws PromoTransitionException
     */
    public function complete(Promo $promo): void
    {
        if ($promo->state() !== PromoState::ACTIVE) {
            throw PromoTransitionException::isNotActive();
        }

        $promo->available_till = CarbonImmutable::now();
        $promo->forbidRestartAfterManualEnd();
        $promo->save();
    }

    /**
     * Starts a new term of a completed promo by itself. Its content was approved and has not changed since then, so
     * it does not go to moderation again.
     *
     * Nobody confirms a price here, so only a free placement is made. Otherwise the promo stays completed, keeps the
     * reason and is not tried again. A promo that a parallel run has already restarted is left alone.
     *
     * @return bool Whether the promo is shown again
     *
     * @throws ValidationException
     * @throws PromoTransitionException
     */
    public function restart(Promo $promo): bool
    {
        if (! $promo->isAwaitingRestart()) {
            return false;
        }

        $order = new PlacementOrderData($promo->restart_after_finish_days, $promo->show_on_home);
        $promo->restart_skip_reason = $this->findRestartObstacle($promo, $order);

        if ($promo->restart_skip_reason !== null) {
            $promo->save();

            return false;
        }

        $this->orderPlacement($promo, $order);
        $this->billing->reserve($promo, $order);
        $this->startTerm($promo, $order->days, CarbonImmutable::now());
        $promo->save();
        $this->billing->settle($promo);

        return true;
    }

    private function findRestartObstacle(Promo $promo, PlacementOrderData $order): ?PromoRestartSkipReason
    {
        if (! User::query()->findOrFail($promo->user_id)->effectiveTariffPlan()?->auto_restart_enabled) {
            return PromoRestartSkipReason::NOT_IN_PLAN;
        }

        try {
            return $this->billing->quote($promo, $order)->cost?->isFree ? null : PromoRestartSkipReason::NO_FREE_PLACE;
        } catch (ValidationException) {
            // The places of the plan in the banner are taken, or the plan has no price for a place above the limit.
            return PromoRestartSkipReason::NO_FREE_PLACE;
        }
    }

    private function startTerm(Promo $promo, int $days, CarbonImmutable $now): void
    {
        $promo->placement_days = $days;
        $promo->started_at = $now;
        $promo->available_till = $now->addDays($days);
    }

    /**
     * @throws ValidationException
     */
    private function orderPlacement(Promo $promo, PlacementOrderData $order): void
    {
        if ($promo->isPlacementOver()) {
            $this->billing->release($promo);
            $this->forgetPlacement($promo);
        }

        if ($promo->hasFixedPlacement()) {
            $promo->placement_days = $this->getFixedDays($promo, $order->days);
            $this->ensureBannerIsKept($promo, $order);
        } else {
            $promo->placement_days = $order->days;
            $promo->show_on_home = $order->inBanner;
        }

        if ($promo->started_at === null) {
            // Means nothing before the first approval, but the column is required and the previous release reads it.
            $promo->available_till = CarbonImmutable::now()->addDays($order->days);
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensureBannerIsKept(Promo $promo, PlacementOrderData $order): void
    {
        if ($promo->show_on_home !== $order->inBanner) {
            throw ValidationException::withMessages([
                'show_in_banner' => __($promo->show_on_home ? 'promo.placement.stays_in_banner' : 'promo.placement.stays_out_of_banner'),
            ]);
        }
    }

    /**
     * @return int|null Null when the dates of the promo were set without a number of days
     *
     * @throws ValidationException
     */
    private function getFixedDays(Promo $promo, int $days): ?int
    {
        $fixedDays = $promo->placementDays();

        if ($fixedDays === null && $promo->started_at === null) {
            throw ValidationException::withMessages(['duration_days' => __('promo.placement_days.unknown')]);
        }

        if ($fixedDays !== null && $fixedDays !== $days) {
            throw ValidationException::withMessages(['duration_days' => __('promo.placement_days.fixed', ['days' => $fixedDays])]);
        }

        return $fixedDays;
    }

    private function forgetPlacement(Promo $promo): void
    {
        $promo->placement()->dissociate();
        $promo->started_at = null;
        $promo->placement_days = null;
        $promo->daily_cost = MoneyValueObject::fromCents(0);
        $promo->payment_required = false;
        $promo->setRestartSkipReason(null);
    }

    private function forgetDecision(Promo $promo): void
    {
        $promo->approved_at = null;
        $promo->approved_by = null;
        $promo->approving_notes = null;
        $promo->rejected_at = null;
        $promo->rejected_by = null;
        $promo->rejection_reason = null;
        $promo->rejection_message = null;
    }

    /**
     * The status alone is not enough: a promo can be taken back and sent again with other content.
     *
     * @throws PromoTransitionException
     */
    private function ensureModeratorSawCurrentVersion(Promo $promo, ?int $revision): void
    {
        if ($promo->moderation_status !== PromoModerationStatus::PENDING || $revision !== $promo->moderationRevision()) {
            throw PromoTransitionException::decisionIsOutdated();
        }
    }

    private function recordDecision(Promo $promo, int $moderatorId, ?string $reason, ?string $message): void
    {
        $promo->moderationDecisions()->create([
            'moderation_revision' => $promo->moderationRevision(),
            'moderator_id' => $moderatorId,
            'status' => $promo->moderation_status,
            'reason' => $reason,
            'message' => $message,
        ]);
    }
}
