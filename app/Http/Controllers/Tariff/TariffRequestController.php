<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tariff;

use App\Data\Modals\TariffRequestModalData;
use App\Data\TariffPriceData;
use App\Enums\TariffPeriod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tariff\StoreTariffRequestRequest;
use App\Http\Requests\Tariff\TariffQuoteRequest;
use App\Models\TariffPlan;
use App\Models\TariffRequest;
use App\Models\User;
use App\Services\Tariff\TariffPricing;
use App\Services\Tariff\TariffRequestLifecycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InertiaUI\Modal\Modal;
use Throwable;

/**
 * Requests for a tariff plan. The site neither charges anything nor changes the plan, an administrator does it in
 * the admin panel.
 */
class TariffRequestController extends Controller
{
    public function __construct(
        private readonly TariffPricing $pricing,
        private readonly TariffRequestLifecycle $lifecycle,
    ) {}

    /**
     * @throws ValidationException
     */
    public function create(TariffPlan $tariffPlan, Request $request): Modal
    {
        // A user who has just signed in comes from the login page, and the window would be opened above it.
        if (! $request->hasHeader(Modal::HEADER_BASE_URL)) {
            $request->headers->remove('referer');
        }

        return new Modal('Modals/TariffRequestModal', TariffRequestModalData::fromPlan(
            $tariffPlan,
            $this->user($request),
            TariffPeriod::tryFrom($request->string('period')->toString()),
            $request->boolean('promo_code'),
        )->toArray())->baseRoute('tarif.plans');
    }

    /**
     * @throws ValidationException
     */
    public function quote(TariffPlan $tariffPlan, TariffQuoteRequest $request): JsonResponse
    {
        return response()->json(TariffPriceData::fromQuote(
            $this->pricing->quote($this->user($request), $tariffPlan, $request->order()),
        ));
    }

    /**
     * @throws Throwable
     */
    public function store(TariffPlan $tariffPlan, StoreTariffRequestRequest $request): RedirectResponse
    {
        $this->lifecycle->submit($this->user($request)->id, $tariffPlan->id, $request->order(), $request->expectedTotal());

        return to_route('tarif.plans')
            ->with('success', __('tariff.request.sent', ['plan' => $tariffPlan->name]))
            ->closeModal();
    }

    /**
     * @throws Throwable
     */
    public function destroy(TariffRequest $tariffRequest): RedirectResponse
    {
        $this->lifecycle->cancel($tariffRequest->id);

        return to_route('tarif.plans')->with('success', __('tariff.request.cancelled'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        assert($user !== null);

        return $user;
    }
}
