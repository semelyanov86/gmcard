<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Requests of users to change their tariff plan. An administrator decides about them, nothing is charged here.
     * The names and the prices are kept as the user saw them.
     */
    public function up(): void
    {
        Schema::create('tariff_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tariff_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name');
            // Empty when the plan is free or has no price.
            $table->string('period', 10)->nullable();
            // Kopecks for the whole period, empty when the plan has no price.
            $table->bigInteger('full_total')->nullable();
            $table->bigInteger('total')->nullable();
            $table->foreignId('tariff_promo_code_id')->nullable()->constrained()->nullOnDelete();
            $table->string('promo_code', 40)->nullable();
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->string('status', 20);
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('processed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariff_requests');
    }
};
