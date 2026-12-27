<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\PaymentType;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoState;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\User;
use App\Services\Panel\PeriodComparison;
use App\ValueObjects\MoneyValueObject;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Override;

class MetricsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 20;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Показатели за ' . PeriodComparison::DAYS . ' дней';

    protected ?string $pollingInterval = null;

    #[Override]
    public static function canView(): bool
    {
        return PromoResource::canAccess() || UserResource::canAccess() || PaymentResource::canAccess();
    }

    #[Override]
    protected function getStats(): array
    {
        $days = PeriodComparison::DAYS;
        $stats = [];

        if (PromoResource::canAccess()) {
            $stats[] = Stat::make('Действующие акции', Promo::query()->active()->count())
                ->description("{$days} дней назад: {$this->countPromosActiveBefore($days)}")
                ->color('gray')
                ->url(PromoResource::getUrl('index', ['tab' => PromoState::ACTIVE->value]));
        }

        if (UserResource::canAccess()) {
            $users = PeriodComparison::measure(static fn (CarbonImmutable $from, CarbonImmutable $to): int => User::query()
                ->where('created_at', '>', $from)
                ->where('created_at', '<=', $to)
                ->count());
            $stats[] = $this->createStat('Новые пользователи', (string) $users->current, $users)
                ->color($users->isGrowth() ? 'success' : 'gray')
                ->url(UserResource::getUrl());
        }

        if (PaymentResource::canAccess()) {
            $income = $this->comparePayments(PaymentType::INCOMING);
            $charges = $this->comparePayments(PaymentType::OUTGOING);
            $stats[] = $this->createStat('Поступления', $this->toRoubles($income->current), $income)
                ->color($income->isGrowth() ? 'success' : 'gray')
                ->url(PaymentResource::getUrl());
            // More charges are neither good nor bad, so they have no colour.
            $stats[] = $this->createStat('Списания', $this->toRoubles($charges->current), $charges)
                ->color('gray')
                ->url(PaymentResource::getUrl());
        }

        return $stats;
    }

    private function createStat(string $label, string $value, PeriodComparison $comparison): Stat
    {
        return Stat::make($label, $value)->description($comparison->toDisplayValue());
    }

    /**
     * The database keeps only the last term of a promo, so a promo that has been restarted since then is not counted.
     */
    private function countPromosActiveBefore(int $days): int
    {
        $moment = now()->subDays($days);

        return Promo::query()
            ->where('moderation_status', PromoModerationStatus::APPROVED)
            ->where('started_at', '<=', $moment)
            ->where('available_till', '>', $moment)
            ->count();
    }

    private function comparePayments(PaymentType $type): PeriodComparison
    {
        return PeriodComparison::measure(static fn (CarbonImmutable $from, CarbonImmutable $to): int => (int) Payment::query()
            ->standing()
            ->where('type', $type)
            ->where('payment_date', '>', $from)
            ->where('payment_date', '<=', $to)
            ->sum('amount'));
    }

    private function toRoubles(int $cents): string
    {
        return MoneyValueObject::fromCents($cents)->toDisplayValue();
    }
}
