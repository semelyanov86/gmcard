<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Override;

/**
 * Bars of one or two series with the same labels.
 */
abstract class PanelBarChart extends ChartWidget
{
    /** Told apart with colour blindness as well, on the light and on the dark background. */
    private const array COLORS = ['#2a78d6', '#eb6834'];

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '260px';

    protected bool $isHorizontal = false;

    /** @var non-empty-array<string, array<array-key, int|float>>|null */
    private ?array $cachedSeries = null;

    #[Override]
    final public function isEmpty(): bool
    {
        return array_all($this->getCachedSeries(), static fn (array $values): bool => array_sum($values) <= 0);
    }

    /**
     * The same numbers in words, for those who cannot see the bars.
     */
    #[Override]
    final public function getChartAssistiveContent(): string
    {
        $texts = [];

        foreach ($this->getCachedSeries() as $name => $values) {
            $values = array_filter($values);
            $texts[] = "{$name}: " . implode(', ', array_map(
                static fn (int|string $label, int|float $value): string => "{$label} — {$value}",
                array_keys($values),
                $values,
            ));
        }

        return implode('. ', $texts);
    }

    #[Override]
    protected function getType(): string
    {
        return 'bar';
    }

    #[Override]
    protected function getData(): array
    {
        $datasets = [];

        foreach ($this->getCachedSeries() as $name => $values) {
            $color = self::COLORS[count($datasets)];
            $datasets[] = [
                'label' => $name,
                'data' => array_values($values),
                'backgroundColor' => $color,
                'hoverBackgroundColor' => $color,
                'borderWidth' => 0,
                'borderRadius' => 4,
                'maxBarThickness' => 24,
            ];
        }

        return [
            'labels' => array_map(strval(...), array_keys(array_first($this->getCachedSeries()))),
            'datasets' => $datasets,
        ];
    }

    #[Override]
    protected function getOptions(): array
    {
        $valueAxis = ['beginAtZero' => true, 'ticks' => ['precision' => 0, 'maxTicksLimit' => 6]];
        $labelAxis = ['ticks' => ['maxRotation' => 0, 'autoSkipPadding' => 12]];

        return [
            'indexAxis' => $this->isHorizontal ? 'y' : 'x',
            'interaction' => ['mode' => 'index', 'intersect' => false, 'axis' => $this->isHorizontal ? 'y' : 'x'],
            'plugins' => ['legend' => ['display' => count($this->getCachedSeries()) > 1]],
            'scales' => $this->isHorizontal
                ? ['x' => [...$valueAxis, 'grid' => ['display' => true]], 'y' => ['grid' => ['display' => false]]]
                : ['x' => $labelAxis, 'y' => $valueAxis],
        ];
    }

    /**
     * @return non-empty-array<string, array<array-key, int|float>> Values by label, by the name of the series
     */
    abstract protected function getSeries(): array;

    /**
     * @return non-empty-array<string, array<array-key, int|float>>
     */
    private function getCachedSeries(): array
    {
        return $this->cachedSeries ??= $this->getSeries();
    }
}
