<?php

declare(strict_types=1);

namespace App\Http\Controllers\Category;

use App\Actions\Category\GetCategoriesAction;
use App\Actions\City\GetCitiesAction;
use App\Actions\Menu\GetMenuItemsAction;
use App\Actions\Percent\GetDiscountFilterOptionsAction;
use App\Actions\Promo\GetApprovedPromosByCategoryAction;
use App\Actions\Promo\GetPromoTypesAction;
use App\Data\PageMetaData;
use App\Enums\MenuType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Promo\PromoFilterRequest;
use App\Models\Category;
use App\Settings\GeneralSettings;
use Inertia\Inertia;
use Inertia\Response;

class CategoryPromosController extends Controller
{
    public function index(PromoFilterRequest $request, Category $category, GeneralSettings $settings): Response
    {
        $filters = $request->filters();

        // The next portion and a change of a filter ask only for the promos, so the rest is counted only when the
        // page needs it.
        return Inertia::render('Category/CategoryPromosPage', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'navbarMenu' => static fn (): array => GetMenuItemsAction::run(MenuType::NAVBAR),
            'categories' => GetCategoriesAction::run(...),
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
            ],
            'meta' => PageMetaData::forCategory($category),
            ...GetApprovedPromosByCategoryAction::run($category, $filters, $request->cursor())->toProps(),
            'filters' => $filters,
            'cities' => GetCitiesAction::run(...),
            'discountFilterOptions' => GetDiscountFilterOptionsAction::run(...),
            'promoTypes' => static fn (): array => GetPromoTypesAction::run(),
        ]);
    }
}
