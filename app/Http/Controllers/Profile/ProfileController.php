<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\Menu\GetMenuItemsAction;
use App\Actions\Promo\CountProfilePromosAction;
use App\Actions\Promo\GetPendingPromosAction;
use App\Actions\Promo\GetUserPromosAction;
use App\Data\PageMetaData;
use App\Data\ProfileData;
use App\Data\PromoPageData;
use App\Enums\MenuType;
use App\Enums\ProfileTab;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ProfileRequest;
use App\Models\City;
use App\Settings\GeneralSettings;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(ProfileRequest $request, GeneralSettings $settings): Response
    {
        $user = auth()->user();
        assert($user !== null);

        $tab = $request->tab();
        $page = match ($tab) {
            ProfileTab::PROFILE => new PromoPageData(),
            ProfileTab::MODERATION => GetPendingPromosAction::run($request->cursor()),
            default => GetUserPromosAction::run($user, $tab, $request->cursor()),
        };

        // Another tab asks only for its promos and the counters, so the rest is counted only when the page needs it.
        return Inertia::render('Profile/Profile', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'categories' => GetCategoriesAction::run(...),
            'navbarMenu' => static fn (): array => GetMenuItemsAction::run(MenuType::NAVBAR),
            'profile' => static fn (): ProfileData => ProfileData::fromModel($user),
            'cityName' => static fn (): ?string => City::query()->find($user->city, ['name'])?->name,
            'tab' => $tab,
            'meta' => PageMetaData::forProfile($tab),
            'tabCounts' => static fn (): array => CountProfilePromosAction::run($user),
            ...$page->toProps(),
        ]);
    }
}
