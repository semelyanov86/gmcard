<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tariff;

use App\Actions\Menu\GetMenuItemsAction;
use App\Actions\Tariff\GetTariffComparisonRowsAction;
use App\Actions\Tariff\GetTariffPlansAction;
use App\Data\TariffViewerData;
use App\Enums\MenuType;
use App\Enums\PlanFeatureCategory;
use App\Http\Controllers\Controller;
use App\Models\PlanFeature;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InertiaUI\Modal\Modal;

class TariffPlansController extends Controller
{
    public function index(GeneralSettings $settings): Response
    {
        $user = auth()->user();

        return Inertia::render('TarifPlans', [
            'navbarMenu' => GetMenuItemsAction::run(MenuType::NAVBAR),
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'serviceStatusBlocks' => config('tariff.status_blocks'),
            'tariffPlans' => GetTariffPlansAction::run($user),
            'comparisonRows' => GetTariffComparisonRowsAction::run(),
            'viewer' => $user === null ? null : TariffViewerData::fromUser($user),
        ]);
    }

    /**
     * Explains a row of the comparison table with the text of the admin panel.
     */
    public function infoModal(Request $request): Modal
    {
        $feature = PlanFeature::query()
            ->where('category', PlanFeatureCategory::DETAILED)
            ->where('system_name', $request->string('row')->toString())
            ->first();

        return new Modal('Modals/TariffInfoModal', [
            'title' => $feature?->display_name,
            'description' => $feature?->description,
        ])->baseRoute('tarif.plans');
    }
}
