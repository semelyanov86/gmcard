<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\PaymentType;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Services\Panel\DailyTotals;
use App\Services\Panel\PeriodComparison;
use Override;

class PaymentsChart extends PanelBarChart
{
    protected static ?int $sort = 50;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Платежи по дням, ₽';

    #[Override]
    public static function canView(): bool
    {
        return PaymentResource::canAccess();
    }

    #[Override]
    public function getDescription(): string
    {
        return 'Последние ' . PeriodComparison::DAYS . ' дней, без отменённых платежей';
    }

    #[Override]
    protected function getSeries(): array
    {
        return [
            'Поступления' => $this->getRoubles(PaymentType::INCOMING),
            'Списания' => $this->getRoubles(PaymentType::OUTGOING),
        ];
    }

    /**
     * @return array<array-key, float>
     */
    private function getRoubles(PaymentType $type): array
    {
        $cents = resolve(DailyTotals::class)->get(Payment::query()->standing()->where('type', $type), 'payment_date', 'amount');

        return array_map(static fn (int $total): float => $total / 100, $cents);
    }
}
