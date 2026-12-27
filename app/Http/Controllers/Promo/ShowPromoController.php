<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\Menu\GetMenuItemsAction;
use App\Data\PageMetaData;
use App\Data\PromoShowData;
use App\Enums\MenuType;
use App\Enums\Promo\PromoState;
use App\Http\Controllers\Controller;
use App\Models\Promo;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class ShowPromoController extends Controller
{
    /**
     * A completed promo stays available by its link as an archive, but not for search engines.
     */
    public function index(Promo $promo, Request $request, GeneralSettings $settings): Response
    {
        $response = $this->page($promo, $settings)->toResponse($request);

        if ($promo->state() === PromoState::COMPLETED) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }

    /**
     * The same page for a moderator, who has to see the promo before the decision. Nobody else can open it by now.
     */
    public function pending(Promo $promo, GeneralSettings $settings): InertiaResponse
    {
        abort_unless($promo->state() === PromoState::MODERATION, Response::HTTP_NOT_FOUND);

        return $this->page($promo, $settings, isModeration: true);
    }

    private function page(Promo $promo, GeneralSettings $settings, bool $isModeration = false): InertiaResponse
    {
        return Inertia::render('Promo/ShowPromo', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'navbarMenu' => GetMenuItemsAction::run(MenuType::NAVBAR),
            'categories' => GetCategoriesAction::run(),
            'promo' => PromoShowData::fromPromo($promo),
            'isModeration' => $isModeration,
            'meta' => PageMetaData::forPromo($promo),
        ]);
    }
}
