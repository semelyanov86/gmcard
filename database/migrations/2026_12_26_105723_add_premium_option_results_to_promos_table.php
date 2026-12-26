<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * What the schedule did with the options raise_on_top_hours and restart_after_finish_days: when the promo went
     * to the top last, and why the finished one was not started again.
     */
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->dateTime('raised_at')->nullable()->after('raise_on_top_hours');
            $table->string('restart_skip_reason', 30)->nullable()->after('restart_after_finish_days');
        });
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->dropColumn(['raised_at', 'restart_skip_reason']);
        });
    }
};
