<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Existing payments keep NULL in every new column: nothing is known about their operation or author.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('operation_key', 100)->nullable()->unique();
            // Both payments belong to one user, so they are deleted together with this user.
            $table->foreignId('compensates_payment_id')->nullable()->unique()->constrained('payments')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['author_id']);
            $table->dropForeign(['compensates_payment_id']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['compensates_payment_id']);
            $table->dropUnique(['operation_key']);
            $table->dropColumn(['author_id', 'compensates_payment_id', 'operation_key']);
        });
    }
};
