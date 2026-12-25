<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Subscription price of one month, in kopecks, when the plan is paid for a year.
     * NULL means that the plan has no yearly payment, so existing plans stay as they are.
     */
    public function up(): void
    {
        Schema::table('tariff_plans', function (Blueprint $table): void {
            $table->bigInteger('yearly_monthly_price')->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('tariff_plans', function (Blueprint $table): void {
            $table->dropColumn('yearly_monthly_price');
        });
    }
};
