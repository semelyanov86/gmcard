<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Names in promos.type by the code in promo_types, in the order of the ids 1–7
     * by which the previous release told the system types apart.
     */
    private const array NAMES_BY_CODE = [
        'simple' => 'Простая акция',
        'coupon' => 'Купон',
        'gift' => 'Подарок',
        'one_plus_one' => 'Один плюс один',
        'two_plus_one' => 'Два плюс один',
        'cashback' => 'Кэшбэк',
        'konkurs' => 'Конкурс',
    ];

    /**
     * Fills what follows from the stored data and can run again. Rows whose link and name
     * disagree stay as they are, "php artisan promo:type-report" lists them.
     */
    public function up(): void
    {
        $this->restoreSystemCodes();

        foreach (self::NAMES_BY_CODE as $code => $name) {
            $typeId = DB::table('promo_types')->where('code', $code)->value('id');

            if ($typeId === null) {
                continue;
            }

            DB::table('promos')->whereNull('promo_type_id')->where('type', $name)->update(['promo_type_id' => $typeId]);
            DB::table('promos')->where('promo_type_id', $typeId)->whereNull('type')->update(['type' => $name]);
        }
    }

    /**
     * The previous release reads the filled columns too, so there is nothing to restore.
     */
    public function down(): void {}

    /**
     * The admin panel let anyone edit the codes, which nothing used. The previous release took
     * the types with the ids 1–7 for the system ones, so an edited code is restored by the id.
     */
    private function restoreSystemCodes(): void
    {
        $storedCodes = DB::table('promo_types')->pluck('code', 'id');

        foreach (array_keys(self::NAMES_BY_CODE) as $index => $code) {
            $storedCode = $storedCodes[$index + 1] ?? null;

            if ($storedCode === null || isset(self::NAMES_BY_CODE[$storedCode]) || $storedCodes->contains($code)) {
                continue;
            }

            DB::table('promo_types')->where('id', $index + 1)->update(['code' => $code]);
        }
    }
};
