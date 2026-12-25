<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Processed requests of the promo forms. A request that the browser repeats after a lost answer
     * has the same key, so it is not applied for the second time.
     */
    public function up(): void
    {
        Schema::create('promo_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('promo_id')->nullable()->constrained()->nullOnDelete();
            $table->string('submission_key', 100);
            $table->timestamps();

            $table->unique(['user_id', 'submission_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_submissions');
    }
};
