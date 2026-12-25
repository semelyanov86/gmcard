<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\Promo;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The previous release did not store the ordered number of days.
 */
class PromoPlacementDaysTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, int|null}>
     */
    public static function promosOfThePreviousRelease(): array
    {
        $saved = ['created_at' => '2027-01-01 12:00:00', 'updated_at' => '2027-01-01 12:00:00'];

        return [
            'waits since its creation' => [[...$saved, 'available_till' => '2027-01-08 12:00:00'], 7],
            'end counted a second before the saving' => [[...$saved, 'available_till' => '2027-01-08 11:59:59'], 7],
            'changed before the publication' => [
                ['created_at' => '2026-12-20 08:15:00', 'updated_at' => '2027-01-01 12:00:00', 'available_till' => '2027-01-31 12:00:00'],
                30,
            ],
            'published' => [
                [...$saved, 'started_at' => '2027-01-03 09:00:00', 'available_till' => '2027-01-08 09:00:00'],
                5,
            ],
            'published late, so the end was counted from the creation' => [
                [...$saved, 'started_at' => '2027-01-03 09:00:00', 'available_till' => '2027-01-08 12:00:00'],
                null,
            ],
            'withdrawn after the publication' => [
                [...$saved, 'approved_at' => '2027-01-01 12:30:00', 'available_till' => '2027-01-08 12:00:00'],
                null,
            ],
            'end set by an administrator' => [[...$saved, 'available_till' => '2027-01-08 23:59:59'], null],
            'longer than the form allowed' => [[...$saved, 'available_till' => '2027-03-01 12:00:00'], null],
            'end before the saving' => [[...$saved, 'available_till' => '2026-12-31 12:00:00'], null],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('promosOfThePreviousRelease')]
    public function test_days_are_read_from_the_dates_only_when_they_are_exact(array $attributes, ?int $days): void
    {
        $promo = new Promo()->forceFill(['started_at' => null, 'approved_at' => null, ...$attributes]);

        $this->assertSame($days, $promo->placementDays());
    }

    public function test_stored_days_win_over_the_dates(): void
    {
        $promo = new Promo()->forceFill([
            'started_at' => '2027-01-01 12:00:00',
            'available_till' => '2027-01-03 12:00:00',
            'placement_days' => 7,
        ]);

        $this->assertSame(7, $promo->placementDays());
    }
}
