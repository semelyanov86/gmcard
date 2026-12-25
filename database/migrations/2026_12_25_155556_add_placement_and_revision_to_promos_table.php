<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * "placement_days" is the ordered number of days, "moderation_revision" is the number of the
     * version that was sent to moderation last.
     *
     * Stored promos stay as they are: App\Models\Promo::placementDays() reads the days of the previous
     * release from the dates, but only when the dates tell them for sure.
     */
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->unsignedSmallInteger('placement_days')->nullable()->after('available_till');
            $table->unsignedInteger('moderation_revision')->default(0)->after('moderation_status');
        });
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->dropColumn(['placement_days', 'moderation_revision']);
        });
    }
};
