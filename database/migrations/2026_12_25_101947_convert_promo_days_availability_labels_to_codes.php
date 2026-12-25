<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    private const array CODES_BY_LABEL = [
        'пн' => 'md',
        'вт' => 'tu',
        'ср' => 'wd',
        'чт' => 'th',
        'пт' => 'fr',
        'сб' => 'su',
        'вс' => 'sn',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('promos')
            ->select(['id', 'days_availability'])
            ->whereNotNull('days_availability')
            ->lazyById()
            ->each(function (stdClass $promo): void {
                $days = json_decode((string) $promo->days_availability, true);

                if (! is_array($days)) {
                    return;
                }

                $codes = array_map(
                    fn (mixed $day): mixed => is_string($day) ? (self::CODES_BY_LABEL[$day] ?? $day) : $day,
                    $days,
                );

                if ($codes === $days) {
                    return;
                }

                DB::table('promos')
                    ->where('id', $promo->id)
                    ->update(['days_availability' => json_encode($codes, JSON_THROW_ON_ERROR)]);
            });
    }

    /**
     * The codes are what the application expects, so there is nothing to restore.
     */
    public function down(): void {}
};
