<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * The promo itself keeps only the decision about its current version.
     */
    public function up(): void
    {
        Schema::create('promo_moderation_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promo_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('moderation_revision');
            $table->foreignId('moderator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status');
            $table->text('reason')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_moderation_decisions');
    }
};
