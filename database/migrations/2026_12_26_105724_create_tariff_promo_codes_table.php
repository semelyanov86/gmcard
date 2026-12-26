<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Discounts for tariff plans. They have nothing to do with the promo codes that promos carry.
     */
    public function up(): void
    {
        Schema::create('tariff_promo_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedTinyInteger('discount_percent');
            $table->boolean('is_active')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            // Empty means no limit.
            $table->unsignedInteger('max_uses')->nullable();
            $table->boolean('once_per_user')->default(true);
            // Empty means any period.
            $table->string('period', 10)->nullable();
            $table->timestamps();
        });

        // A code works only for the plans listed here, so a deleted plan never makes it valid for the others.
        Schema::create('tariff_plan_tariff_promo_code', function (Blueprint $table): void {
            $table->foreignId('tariff_promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tariff_plan_id')->constrained()->cascadeOnDelete();
            $table->primary(['tariff_promo_code_id', 'tariff_plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariff_plan_tariff_promo_code');
        Schema::dropIfExists('tariff_promo_codes');
    }
};
