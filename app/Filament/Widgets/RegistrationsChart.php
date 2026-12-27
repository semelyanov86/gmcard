<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\Panel\DailyTotals;
use App\Services\Panel\PeriodComparison;
use Override;

class RegistrationsChart extends PanelBarChart
{
    protected static ?int $sort = 30;

    protected ?string $heading = 'Регистрации по дням';

    #[Override]
    public static function canView(): bool
    {
        return UserResource::canAccess();
    }

    #[Override]
    public function getDescription(): string
    {
        return 'Последние ' . PeriodComparison::DAYS . ' дней, по московскому времени';
    }

    #[Override]
    protected function getSeries(): array
    {
        return ['Регистрации' => resolve(DailyTotals::class)->get(User::query(), 'created_at')];
    }
}
