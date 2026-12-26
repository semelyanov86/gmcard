<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TariffRequestStatus;
use App\Models\TariffRequest;
use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * What the plans page knows about the signed-in user.
 */
final class TariffViewerData extends Data
{
    /**
     * @param  bool  $has_plan  False when the terms of the free plan only apply because nobody has set a plan
     * @param  TariffRequestSummaryData|null  $request  The last request while it waits or after it was rejected
     */
    public function __construct(
        public bool $has_plan,
        public ?TariffRequestSummaryData $request,
    ) {}

    public static function fromUser(User $user): self
    {
        $request = TariffRequest::isTableReady() ? $user->tariffRequests()->latest('id')->first() : null;
        $isRelevant = in_array($request?->status, [TariffRequestStatus::PENDING, TariffRequestStatus::REJECTED], true);

        return new self(
            has_plan: $user->tariffPlan !== null,
            request: $request !== null && $isRelevant ? TariffRequestSummaryData::fromModel($request) : null,
        );
    }
}
