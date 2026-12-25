<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Hours of the day when a promo is available. The previous release kept their
     * start in the DATE column "availabe_from", which cut the time off.
     *
     * Stored rows stay as they are: a lost start cannot be restored, and the known
     * end is read from "available_to" by App\Models\Promo::schedule().
     */
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->time('daily_start_time')->nullable()->after('available_to');
            $table->time('daily_end_time')->nullable()->after('daily_start_time');
        });
    }

    /**
     * The previous schema can hold only the end of the hours, the start is lost.
     */
    public function down(): void
    {
        DB::table('promos')
            ->whereNull('available_to')
            ->whereNotNull('daily_end_time')
            ->update(['available_to' => DB::raw('daily_end_time')]);

        Schema::table('promos', function (Blueprint $table): void {
            $table->dropColumn(['daily_start_time', 'daily_end_time']);
        });
    }
};
