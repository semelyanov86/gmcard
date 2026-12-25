<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Both values are optional in the promo form, so NULL means "not specified".
     *
     * Zero amounts stored before this migration stay as they are: it is not
     * known which of them were entered and which replaced a lost value.
     */
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->bigInteger('sales_order_from')->nullable()->default(0)->change();
        });

        Schema::table('addresses', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->change();
        });
    }

    /**
     * The previous schema cannot tell "not specified" from zero or an empty phone.
     */
    public function down(): void
    {
        DB::table('promos')->whereNull('sales_order_from')->update(['sales_order_from' => 0]);
        DB::table('addresses')->whereNull('phone')->update(['phone' => '']);

        Schema::table('promos', function (Blueprint $table): void {
            $table->bigInteger('sales_order_from')->default(0)->change();
        });

        Schema::table('addresses', function (Blueprint $table): void {
            $table->string('phone', 20)->change();
        });
    }
};
