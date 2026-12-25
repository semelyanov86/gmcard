<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * The current placement of the promo. A paid promo without it was charged by the previous release.
     */
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->foreignId('placement_id')->nullable()->after('placement_days')
                ->constrained('promo_placements')->nullOnDelete();
        });
    }

    /**
     * The previous release takes "payment_required" for a finished payment, and a reserve is not one.
     */
    public function down(): void
    {
        DB::table('promos')
            ->whereIn('placement_id', DB::table('promo_placements')->where('status', 'reserved')->select('id'))
            ->update(['daily_cost' => 0, 'payment_required' => false]);

        Schema::table('promos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('placement_id');
        });
    }
};
