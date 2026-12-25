<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Data\PlacementPriceData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Promo\PlacementQuoteRequest;
use App\Models\Promo;
use App\Services\Promo\PlacementBilling;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Tells the promo form what the placement costs with the chosen days and banner. Changes nothing.
 */
class PlacementQuoteController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function __invoke(PlacementQuoteRequest $request, PlacementBilling $billing, ?Promo $promo = null): JsonResponse
    {
        $user = $request->user();
        assert($user !== null);

        $quote = $billing->quote($promo ?? new Promo(['user_id' => $user->id]), $request->order());

        return response()->json(PlacementPriceData::fromQuote($quote, $user));
    }
}
