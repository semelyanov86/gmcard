<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tariff;

use App\Actions\Tariff\GetTariffComparisonRowsAction;
use App\Actions\Tariff\GetTariffPlansAction;
use App\Http\Controllers\Controller;
use App\Settings\GeneralSettings;
use Inertia\Inertia;
use Inertia\Response;
use InertiaUI\Modal\Modal;

class TariffPlansController extends Controller
{
    public function index(GeneralSettings $settings): Response
    {
        return Inertia::render('TarifPlans', [
            'contact' => [
                'email' => $settings->email,
                'phone' => $settings->phone,
            ],
            'serviceStatusBlocks' => config('tariff.status_blocks'),
            'tariffPlans' => GetTariffPlansAction::run(auth()->user()),
            'comparisonRows' => GetTariffComparisonRowsAction::run(),
        ]);
    }

    public function infoModal(): Modal
    {
        return new Modal('Modals/TariffInfoModal')
            ->baseRoute('tarif.plans');
    }
}
