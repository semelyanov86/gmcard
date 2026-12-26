<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * How far the registration of a user has got into the CRM. Users registered earlier get no row, because nobody
     * knows which of them have a deal there.
     */
    public function up(): void
    {
        Schema::create('crm_syncs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            // Saved in the deal, so that it can be found when the answer of the CRM is lost.
            $table->string('operation_key', 40)->unique();
            $table->string('contact_id', 50)->nullable();
            $table->dateTime('contact_requested_at')->nullable();
            $table->string('deal_id', 50)->nullable();
            $table->dateTime('deal_requested_at')->nullable();
            $table->boolean('from_previous_release')->default(false);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->dateTime('leased_until')->nullable();
            $table->string('last_error', 60)->nullable();
            $table->timestamps();

            $table->index(['status', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_syncs');
    }
};
