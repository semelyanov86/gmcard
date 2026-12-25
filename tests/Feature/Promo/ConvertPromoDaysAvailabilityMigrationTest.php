<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\Promo;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

class ConvertPromoDaysAvailabilityMigrationTest extends PromoDatabaseTestCase
{
    private const string MIGRATION = '2026_12_25_101947_convert_promo_days_availability_labels_to_codes';

    /**
     * @return array<string, array{list<string>|null, list<string>|null}>
     */
    public static function storedDays(): array
    {
        return [
            'all labels' => [
                ['пн', 'вт', 'ср', 'чт', 'пт', 'сб', 'вс'],
                ['md', 'tu', 'wd', 'th', 'fr', 'su', 'sn'],
            ],
            'codes stay unchanged' => [['md', 'sn'], ['md', 'sn']],
            'mixed values' => [['пн', 'tu', 'holiday'], ['md', 'tu', 'holiday']],
            'empty list' => [[], []],
            'not set' => [null, null],
        ];
    }

    /**
     * @param  list<string>|null  $storedDays
     * @param  list<string>|null  $expectedDays
     */
    #[DataProvider('storedDays')]
    public function test_labels_are_converted_to_codes(?array $storedDays, ?array $expectedDays): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['days_availability' => $storedDays]);
        DB::table('promos')->where('id', $promo->id)->update(['updated_at' => '2026-01-01 00:00:00']);

        DB::table('migrations')->where('migration', self::MIGRATION)->delete();
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        $promo->refresh();
        $this->assertSame($expectedDays, $promo->days_availability);
        $this->assertSame('2026-01-01 00:00:00', $promo->updated_at?->toDateTimeString());
    }
}
