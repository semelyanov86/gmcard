<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Actions\Promo\PreviewPromoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Promo\PreviewPromoRequest;
use App\Models\Promo;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Gives the promo form the page that its unsaved content makes. Changes nothing.
 */
class PromoPreviewController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function __invoke(PreviewPromoRequest $request, ?Promo $promo = null): JsonResponse
    {
        return response()->json(PreviewPromoAction::run($promo ?? new Promo(), $request->form()));
    }
}
