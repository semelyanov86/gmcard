<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\City\GetCitiesAction;
use App\Actions\Menu\GetMenuItemsAction;
use App\Actions\Promo\CreatePromoAction;
use App\Actions\Promo\GetPromoTypesAction;
use App\Actions\PromoButton\GetPromoActionButtonsAction;
use App\Data\CreatePromoData;
use App\Data\PremiumOptionsAccessData;
use App\Enums\MenuType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Promo\CreatePromoRequest;
use App\Settings\GeneralSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use InertiaUI\Modal\Modal;

class CreatePromoController extends Controller
{
    public function index(GeneralSettings $settings): Response
    {
        $user = auth()->user();
        assert($user !== null);

        return Inertia::render('Promo/CreatePromo', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'categories' => GetCategoriesAction::run(),
            'cities' => GetCitiesAction::run(),
            'promoTypes' => GetPromoTypesAction::run(),
            'defaultDescription' => config('promo.default_description'),
            'weekdays' => config('promo.weekdays'),
            'socialNetworks' => config('promo.social_networks'),
            'navbarMenu' => GetMenuItemsAction::run(MenuType::NAVBAR),
            'sidebarMenu' => GetMenuItemsAction::run(MenuType::PROMO_SIDEBAR),
            'simpleActionButtons' => GetPromoActionButtonsAction::run(),
            'premiumOptionsAccess' => PremiumOptionsAccessData::fromUser($user),
        ]);
    }

    public function store(CreatePromoRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $userId = auth()->id();

        $dto = CreatePromoData::from([
            ...$validated,
            'user_id' => $userId,
        ]);

        CreatePromoAction::run($dto);

        $message = $validated['is_draft'] ?? false
            ? 'Акция сохранена как черновик'
            : 'Акция успешно создана и отправлена на модерацию';

        return to_route('promos.create')
            ->with('success', $message);
    }

    public function photoHelp(): Modal
    {
        return new Modal('Modals/PhotoHelpModal')
            ->baseRoute('promos.create');
    }
}
