<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Expert listed the same as Free, and two lines of Pro promised what the site does not have. A line is changed only
     * while it is as the seeder has made it: an administrator could have corrected the others.
     *
     * @var array<string, array{old: string, system_name: string, display_name: string}>
     */
    private const array CHANGES = [
        'pro_premium_badge' => [
            'old' => 'премиум бейдж',
            'system_name' => 'pro_lower_extra_ad_price',
            'display_name' => 'цена акции сверх лимита ниже, чем у Free',
        ],
        'pro_lower_withdraw_fee' => [
            'old' => 'пониженная комиссия за вывод средств',
            'system_name' => 'pro_auto_restart_and_bump',
            'display_name' => 'автоперезапуск и автоподъём акций',
        ],
        'exp_base_capabilities' => [
            'old' => 'базовый набор возможностей',
            'system_name' => 'exp_most_free_promos',
            'display_name' => 'больше всего бесплатных акций одновременно',
        ],
        'exp_free_promo_creation' => [
            'old' => 'бесплатное создание акций',
            'system_name' => 'exp_lowest_extra_ad_price',
            'display_name' => 'самая низкая цена акции сверх лимита',
        ],
        'exp_standard_cashback' => [
            'old' => 'стандартный кэшбэк',
            'system_name' => 'exp_lowest_banner_price',
            'display_name' => 'самая низкая цена места в баннере',
        ],
        'exp_editable_badge' => [
            'old' => 'редактируемый бейдж',
            'system_name' => 'exp_auto_restart_and_bump',
            'display_name' => 'автоперезапуск и автоподъём акций',
        ],
        'cashback_bonus' => [
            'old' => 'Какой кешбэк с кешбэк акций?',
            'system_name' => 'cashback_bonus',
            'display_name' => 'Какой кэшбэк с кэшбэк-акций?',
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::CHANGES as $systemName => ['old' => $old, 'system_name' => $newSystemName, 'display_name' => $displayName]) {
            DB::table('plan_features')
                ->where(['system_name' => $systemName, 'display_name' => $old])
                ->update(['system_name' => $newSystemName, 'display_name' => $displayName]);
        }

        // Its links to the tariffs are deleted by the foreign key.
        DB::table('plan_features')
            ->where(['system_name' => 'exp_standard_withdraw_fee', 'display_name' => 'стандартная комиссия за вывод средств'])
            ->delete();
    }

    /**
     * The texts are only shown, so the previous code works with the new ones.
     */
    public function down(): void {}
};
