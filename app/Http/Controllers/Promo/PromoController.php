<?php

declare(strict_types=1);

namespace App\Http\Controllers\Promo;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\City\GetCitiesAction;
use App\Actions\Menu\GetMenuItemsAction;
use App\Actions\Promo\CompletePromoAction;
use App\Actions\Promo\DeletePromoAction;
use App\Actions\Promo\DuplicatePromoAction;
use App\Actions\Promo\GetPromoTypesAction;
use App\Actions\Promo\UpdatePromoAction;
use App\Actions\PromoButton\GetPromoActionButtonsAction;
use App\Data\CreatePromoData;
use App\Data\PremiumOptionsAccessData;
use App\Data\PromoFormData;
use App\Enums\MenuType;
use App\Enums\ProfileTab;
use App\Http\Controllers\Controller;
use App\Http\Requests\Promo\UpdatePromoRequest;
use App\Models\Promo;
use App\Settings\GeneralSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PromoController extends Controller
{
    public function edit(Promo $promo, GeneralSettings $settings): Response
    {
        $user = auth()->user();
        assert($user !== null);

        $form = PromoFormData::fromPromo($promo);

        return Inertia::render('Promo/EditPromo', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'categories' => GetCategoriesAction::run(),
            'cities' => GetCitiesAction::run(),
            'promoTypes' => GetPromoTypesAction::run($form->promoTypeId),
            'weekdays' => config('promo.weekdays'),
            'socialNetworks' => config('promo.social_networks'),
            'navbarMenu' => GetMenuItemsAction::run(MenuType::NAVBAR),
            'sidebarMenu' => GetMenuItemsAction::run(MenuType::PROMO_SIDEBAR),
            'promo' => $form,
            'simpleActionButtons' => GetPromoActionButtonsAction::run($form->simpleActionButtonId),
            'premiumOptionsAccess' => PremiumOptionsAccessData::fromUser($user),
        ]);
    }

    public function update(UpdatePromoRequest $request, Promo $promo): RedirectResponse
    {
        $user = auth()->user();
        assert($user !== null);

        $dto = CreatePromoData::from([
            ...$request->validated(),
            'user_id' => $user->id,
            'id' => $promo->id,
        ]);

        UpdatePromoAction::run($dto);

        return to_route('profile')
            ->with('success', $dto->isDraft ? 'Черновик обновлён' : 'Акция обновлена');
    }

    public function destroy(Promo $promo): RedirectResponse
    {
        DeletePromoAction::run($promo);

        return back()
            ->with('success', 'Акция удалена');
    }

    public function duplicate(Promo $promo): RedirectResponse
    {
        $user = auth()->user();
        assert($user !== null);

        $userId = (int) $user->id;
        abort_if($userId <= 0, 403);

        $newPromo = DuplicatePromoAction::run($promo, $userId);

        return to_route('promos.edit', $newPromo->id)
            ->with('success', 'Копия акции создана в черновиках');
    }

    public function complete(Promo $promo): RedirectResponse
    {
        CompletePromoAction::run($promo);

        return to_route('profile', ['tab' => ProfileTab::ACTIVE])
            ->with('success', 'Акция завершена');
    }
}
