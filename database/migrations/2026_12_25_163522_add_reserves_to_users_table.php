<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Parts of "balance" (kopecks) and "bonus_balance" (whole bonuses) that wait for the approval of a
     * placement. They still belong to the user, but cannot be spent on anything else.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->bigInteger('reserved_balance')->default(0)->after('balance');
            $table->integer('reserved_bonuses')->default(0)->after('bonus_balance');
        });
    }

    /**
     * Nothing was charged for a reserve, so without these columns the whole balance is free again.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['reserved_balance', 'reserved_bonuses']);
        });
    }
};
