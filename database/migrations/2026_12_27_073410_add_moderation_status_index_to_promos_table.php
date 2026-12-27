<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Most promos are finished, so the site and the queue of the moderators need only a small part of the table.
     */
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->index(['moderation_status', 'available_till']);
        });
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->dropIndex(['moderation_status', 'available_till']);
        });
    }
};
