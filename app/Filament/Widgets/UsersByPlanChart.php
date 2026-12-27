<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Models\TariffPlan;
use App\Models\User;
use Override;

class UsersByPlanChart extends PanelBarChart
{
    protected static ?int $sort = 40;

    protected ?string $heading = 'Пользователи по тарифам';

    protected bool $isHorizontal = true;

    #[Override]
    public static function canView(): bool
    {
        return UserResource::canAccess();
    }

    #[Override]
    protected function getSeries(): array
    {
        $users = [];

        foreach (TariffPlan::query()->withCount('users')->orderBy('id')->get() as $plan) {
            $users[$plan->name] = (int) $plan->users_count;
        }

        $withoutPlan = User::query()->whereNull('tariff_plan_id')->count();

        return ['Пользователи' => $withoutPlan === 0 ? $users : [...$users, 'Не назначен' => $withoutPlan]];
    }
}
