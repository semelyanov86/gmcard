<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Terms and payment of every placement that was sent to moderation: which version of the promo, for how
     * many days, at what price of which tariff plan, and what was reserved or charged for it.
     *
     * Placements of the previous release get no rows. Their price and payment are not known for sure.
     */
    public function up(): void
    {
        Schema::create('promo_placements', function (Blueprint $table): void {
            $table->id();
            // Names the payment of the placement. The ids start again when this table is created again, and the payments stay.
            $table->ulid()->unique();
            // The history of the payer outlives the promo.
            $table->foreignId('promo_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tariff_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('moderation_revision');
            $table->string('status', 20);
            $table->string('cost_type', 20);
            $table->unsignedSmallInteger('days');
            $table->boolean('in_banner');
            $table->boolean('uses_bonuses');
            $table->bigInteger('daily_cost');
            $table->bigInteger('money_amount');
            $table->unsignedInteger('bonus_amount');
            $table->foreignId('payment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_placements');
    }
};
