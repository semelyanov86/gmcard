<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\Menu\GetSiteLayoutPropsAction;
use App\Data\PageMetaData;
use App\Data\PromoShowData;
use App\Enums\Promo\PromoState;
use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class ShowPromoController extends Controller
{
    /**
     * A completed promo stays available by its link as an archive, but not for search engines.
     */
    public function index(Promo $promo, Request $request): Response
    {
        $response = $this->page($promo)->toResponse($request);

        if ($promo->state() === PromoState::COMPLETED) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }

    /**
     * The same page for a moderator, who has to see the promo before the decision. Nobody else can open it by now.
     */
    public function pending(Promo $promo): InertiaResponse
    {
        abort_unless($promo->state() === PromoState::MODERATION, Response::HTTP_NOT_FOUND);

        return $this->page($promo, isModeration: true);
    }

    private function page(Promo $promo, bool $isModeration = false): InertiaResponse
    {
        return Inertia::render('Promo/ShowPromo', [
            ...GetSiteLayoutPropsAction::run(),
            'categories' => GetCategoriesAction::run(),
            'promo' => PromoShowData::fromPromo($promo),
            'isModeration' => $isModeration,
            'meta' => PageMetaData::forPromo($promo),
        ]);
    }
}
