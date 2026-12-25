<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Enums\Weekday;

/**
 * Days of the week and hours of the day when a promo is available.
 *
 * - No days means every day, no hours means the whole day, neither means that the schedule is off.
 * - Hours are clock time without a timezone. An end before the start is on the next day,
 *   and the days are those on which the hours start.
 * - Hours with an end but without a start come from the release that lost the start.
 */
final readonly class PromoScheduleValueObject
{
    private const string DEFAULT_START = '00:00';

    private const string DEFAULT_END = '23:59';

    /**
     * The previous release stored these ends for hours that were switched off,
     * so they do not tell whether there were any hours.
     */
    private const array MEANINGLESS_ENDS = ['00:00', self::DEFAULT_END];

    /**
     * @param  list<string>  $days  Codes of App\Enums\Weekday in the order of the week
     */
    private function __construct(
        public array $days,
        public ?string $start,
        public ?string $end,
    ) {}

    /**
     * Reads the promo form. Values under a switched off flag are ignored.
     *
     * @param  array<string, mixed>|null  $schedule
     */
    public static function fromForm(?array $schedule): self
    {
        if (! self::isOn($schedule)) {
            return new self([], null, null);
        }

        $hours = $schedule['timeRange'] ?? null;
        $hours = is_array($hours) && self::isOn($hours) ? $hours : [];

        return new self(
            self::knownDays($schedule['days'] ?? null),
            self::toHoursAndMinutes($hours['start'] ?? null),
            self::toHoursAndMinutes($hours['end'] ?? null),
        );
    }

    /**
     * @param  string|null  $previousEnd  End of the hours written by the previous release. The current one
     *                                    clears it, so a meaningful value is newer than the other two.
     */
    public static function fromStored(mixed $days, mixed $start, mixed $end, ?string $previousEnd): self
    {
        $previousEnd = self::toHoursAndMinutes($previousEnd);

        if ($previousEnd !== null && ! in_array($previousEnd, self::MEANINGLESS_ENDS, true)) {
            return new self(self::knownDays($days), null, $previousEnd);
        }

        return new self(self::knownDays($days), self::toHoursAndMinutes($start), self::toHoursAndMinutes($end));
    }

    /**
     * @param  array<mixed>|null  $values
     */
    private static function isOn(?array $values): bool
    {
        return filter_var($values['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return list<string>
     */
    private static function knownDays(mixed $days): array
    {
        return is_array($days)
            ? array_values(array_filter(Weekday::values(), static fn (string $day): bool => in_array($day, $days, true)))
            : [];
    }

    /**
     * Databases return the time with seconds, forms send it without them.
     */
    private static function toHoursAndMinutes(mixed $time): ?string
    {
        return is_string($time) && $time !== '' ? mb_substr($time, 0, 5) : null;
    }

    public function hasUnknownStart(): bool
    {
        return $this->start === null && $this->end !== null;
    }

    /**
     * An unknown start does not block other changes, but a new end needs a start.
     */
    public function mayKeepUnknownStart(mixed $end): bool
    {
        return is_string($end) && $this->hasUnknownStart() && $this->hasSameHours(null, $end);
    }

    /**
     * Whether the given hours are the same, including the ones with an unknown start.
     */
    public function hasSameHours(?string $start, ?string $end): bool
    {
        return $this->start === self::toHoursAndMinutes($start) && $this->end === self::toHoursAndMinutes($end);
    }

    /**
     * Attributes of the promo to save.
     *
     * @return array<string, mixed>
     */
    public function changesFrom(self $stored): array
    {
        return [
            'days_availability' => $this->days === [] ? null : $this->days,
            ...$stored->hourChanges($this->start, $this->end),
        ];
    }

    /**
     * Attributes that replace the hours with the given ones. Nothing is written for the same hours,
     * so other changes do not rewrite what the previous release stored.
     *
     * @return array<string, string|null>
     */
    public function hourChanges(?string $start, ?string $end): array
    {
        return $this->hasSameHours($start, $end)
            ? []
            : ['daily_start_time' => $start, 'daily_end_time' => $end, 'available_to' => null];
    }

    /**
     * @return array{enabled: bool, days: list<string>, timeRange: array{enabled: bool, start: string|null, end: string}}
     */
    public function toForm(): array
    {
        return [
            'enabled' => $this->days !== [] || $this->end !== null,
            'days' => $this->days,
            'timeRange' => [
                'enabled' => $this->end !== null,
                'start' => $this->hasUnknownStart() ? null : $this->start ?? self::DEFAULT_START,
                'end' => $this->end ?? self::DEFAULT_END,
            ],
        ];
    }

    public function toDisplayValue(): ?string
    {
        if ($this->days === [] && $this->end === null) {
            return null;
        }

        return implode(', ', array_filter([$this->daysToDisplayValue(), $this->hoursToDisplayValue()]));
    }

    public function hoursToDisplayValue(): ?string
    {
        if ($this->end === null) {
            return null;
        }

        if ($this->start === null) {
            return __('promo.schedule.until', ['end' => $this->end]);
        }

        $endsNextDay = $this->end !== '00:00' && $this->start > $this->end;

        return "{$this->start}–{$this->end}" . ($endsNextDay ? ' ' . __('promo.schedule.next_day') : '');
    }

    /**
     * Joins three or more days in a row, for example "пн, ср, пт–вс".
     */
    private function daysToDisplayValue(): string
    {
        $labels = Weekday::options();

        if ($this->days === [] || count($this->days) === count($labels)) {
            return __('promo.schedule.every_day');
        }

        $rows = [];

        foreach (Weekday::values() as $position => $day) {
            if (in_array($day, $this->days, true)) {
                // Days in a row have the same difference between the position in the week and in the choice.
                $rows[$position - (int) array_search($day, $this->days, true)][] = $labels[$day];
            }
        }

        return implode(', ', array_map(
            static fn (array $row): string => count($row) > 2 ? array_first($row) . '–' . array_last($row) : implode(', ', $row),
            $rows,
        ));
    }
}
