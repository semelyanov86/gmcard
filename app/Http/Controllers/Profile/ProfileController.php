<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\City\GetCitiesAction;
use App\Actions\Menu\GetMenuItemsAction;
use App\Actions\Promo\GetPendingPromosAction;
use App\Actions\Promo\GetUserPromosAction;
use App\Data\ProfileData;
use App\Enums\MenuType;
use App\Http\Controllers\Controller;
use App\Models\Promo;
use App\Settings\GeneralSettings;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(GeneralSettings $settings): Response
    {
        $user = auth()->user();
        assert($user !== null);

        return Inertia::render('Profile/Profile', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'categories' => GetCategoriesAction::run(),
            'navbarMenu' => GetMenuItemsAction::run(MenuType::NAVBAR),
            'profile' => ProfileData::fromModel($user),
            ...GetUserPromosAction::run($user),
            'moderationPromos' => $user->can('moderate', Promo::class) ? GetPendingPromosAction::run() : [],
            'cities' => GetCitiesAction::run(),
        ]);
    }
}
