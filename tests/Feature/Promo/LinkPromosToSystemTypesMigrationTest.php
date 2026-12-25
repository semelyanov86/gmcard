<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Promo;
use App\Models\PromoType;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

class LinkPromosToSystemTypesMigrationTest extends PromoDatabaseTestCase
{
    private const string MIGRATION = '2026_12_25_130712_link_promos_to_system_types';

    #[DataProvider('everySystemType')]
    public function test_fills_the_link_by_the_name_and_the_name_by_the_link(PromoTypeEnum $type): void
    {
        $named = $this->createPromo(null, $type->label());
        $linked = $this->createPromo($this->type($type)->id, null);

        $this->migrate();
        $this->migrate();

        foreach ([$named, $linked] as $promo) {
            $this->assertDatabaseHas('promos', [
                'id' => $promo->id,
                'promo_type_id' => $this->type($type)->id,
                'type' => $type->label(),
                'updated_at' => '2026-01-01 00:00:00',
            ]);
        }
    }

    public function test_leaves_promos_whose_type_is_not_clear(): void
    {
        $this->createPromo($this->type(PromoTypeEnum::CASHBACK)->id, 'Купон');
        $this->createPromo(null, 'Распродажа');
        $this->createPromo(null, null);
        $this->createPromo(PromoType::factory()->createOne()->id, null);
        $before = DB::table('promos')->orderBy('id')->get()->all();

        $this->migrate();

        $this->assertEquals($before, DB::table('promos')->orderBy('id')->get()->all());
    }

    public function test_restores_the_codes_that_were_edited_in_the_admin_panel(): void
    {
        $this->replaceTypes([
            1 => 'simple',
            2 => 'kupon',
            3 => 'cashback',
            6 => 'gift',
            7 => 'contest',
            8 => 'konkurs',
            9 => 'raffle',
        ]);
        $promo = $this->createPromo(null, 'Купон');

        $this->migrate();

        $this->assertSame(
            [1 => 'simple', 2 => 'coupon', 3 => 'cashback', 6 => 'gift', 7 => 'contest', 8 => 'konkurs', 9 => 'raffle'],
            DB::table('promo_types')->orderBy('id')->pluck('code', 'id')->all(),
        );
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => 2]);
    }

    public function test_runs_on_an_empty_reference(): void
    {
        DB::table('promo_types')->delete();
        $promo = $this->createPromo(null, 'Купон');

        $this->migrate();

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => null, 'type' => 'Купон']);
    }

    /**
     * @param  array<int, string>  $codes
     */
    private function replaceTypes(array $codes): void
    {
        DB::table('promo_types')->delete();

        foreach ($codes as $id => $code) {
            DB::table('promo_types')->insert(['id' => $id, 'code' => $code, 'name' => $code]);
        }
    }

    private function createPromo(?int $typeId, ?string $name): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['promo_type_id' => $typeId]);
        DB::table('promos')->where('id', $promo->id)->update(['type' => $name, 'updated_at' => '2026-01-01 00:00:00']);

        return $promo;
    }

    private function migrate(): void
    {
        DB::table('migrations')->where('migration', self::MIGRATION)->delete();
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
    }
}
