<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * What the request of the form contained. Empty for the requests processed before this migration and by the
     * release that runs until the switch.
     */
    public function up(): void
    {
        Schema::table('promo_submissions', function (Blueprint $table): void {
            $table->string('payload_hash', 64)->nullable()->after('submission_key');
        });
    }

    public function down(): void
    {
        Schema::table('promo_submissions', function (Blueprint $table): void {
            $table->dropColumn('payload_hash');
        });
    }
};
