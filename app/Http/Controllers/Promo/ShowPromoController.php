<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\Menu\GetMenuItemsAction;
use App\Data\PromoShowData;
use App\Enums\MenuType;
use App\Enums\Promo\PromoState;
use App\Http\Controllers\Controller;
use App\Models\Promo;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ShowPromoController extends Controller
{
    /**
     * A completed promo stays available by its link as an archive, but not for search engines.
     */
    public function index(Promo $promo, Request $request, GeneralSettings $settings): Response
    {
        $state = $promo->state();
        abort_unless(in_array($state, [PromoState::ACTIVE, PromoState::COMPLETED], true), 404);

        $response = Inertia::render('Promo/ShowPromo', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'navbarMenu' => GetMenuItemsAction::run(MenuType::NAVBAR),
            'categories' => GetCategoriesAction::run(),
            'promo' => PromoShowData::fromPromo($promo),
        ])->toResponse($request);

        if ($state === PromoState::COMPLETED) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }
}
