<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Models\PlanFeature;
use App\Models\TariffPlan;
use Database\Seeders\Promo\PlanFeaturesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaidTariffFeaturesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRATION = '2026_12_27_131104_describe_what_paid_tariffs_include';

    private const array SEEDED = [
        'cashback_bonus' => 'Какой кешбэк с кешбэк акций?',
        'pro_premium_badge' => 'премиум бейдж',
        'pro_lower_withdraw_fee' => 'пониженная комиссия за вывод средств',
        'exp_base_capabilities' => 'базовый набор возможностей',
        'exp_free_promo_creation' => 'бесплатное создание акций',
        'exp_standard_cashback' => 'стандартный кэшбэк',
        'exp_editable_badge' => 'редактируемый бейдж',
        'exp_standard_withdraw_fee' => 'стандартная комиссия за вывод средств',
        'exp_more_features_below' => 'и многое другое, подробнее ниже',
    ];

    public function test_paid_tariffs_list_what_the_seeder_lists(): void
    {
        /** @var TariffPlan $expert */
        $expert = TariffPlan::factory()->create(['slug' => 'expert']);
        $this->storeFeatures(self::SEEDED);
        $expert->features()->attach(PlanFeature::query()->where('system_name', 'like', 'exp%')->pluck('id'), ['is_included' => true]);

        $this->runMigration();

        $migrated = $this->storedFeatures();
        $this->assertCount(count(self::SEEDED) - 1, $migrated);
        $this->assertSame(
            [
                'больше всего бесплатных акций одновременно',
                'самая низкая цена акции сверх лимита',
                'самая низкая цена места в баннере',
                'автоперезапуск и автоподъём акций',
                'и многое другое, подробнее ниже',
            ],
            $expert->features()->orderBy('plan_features.id')->pluck('display_name')->all(),
        );

        PlanFeature::query()->delete();
        $this->seed(PlanFeaturesSeeder::class);
        $this->assertSame([], array_diff_assoc($migrated, $this->storedFeatures()));
    }

    public function test_texts_corrected_by_an_administrator_stay(): void
    {
        $corrected = array_map(static fn (string $text): string => "{$text} (исправлено)", self::SEEDED);
        $this->storeFeatures($corrected);

        $this->runMigration();

        $this->assertSame($corrected, $this->storedFeatures());
    }

    private function runMigration(): void
    {
        DB::table('migrations')->where('migration', self::MIGRATION)->delete();
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
    }

    /**
     * @param  array<string, string>  $texts
     */
    private function storeFeatures(array $texts): void
    {
        foreach ($texts as $systemName => $text) {
            DB::table('plan_features')->insert(['system_name' => $systemName, 'display_name' => $text, 'category' => 'included']);
        }
    }

    /**
     * @return array<string, string>
     */
    private function storedFeatures(): array
    {
        return PlanFeature::query()
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (PlanFeature $feature): array => [$feature->system_name => $feature->display_name])
            ->all();
    }
}
