<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Promo;
use App\Models\PromoType;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use Tests\PromoDatabaseTestCase;

class PromoTypeReportCommandTest extends PromoDatabaseTestCase
{
    public function test_groups_promos_by_what_is_wrong_and_changes_nothing(): void
    {
        $contradictory = $this->createPromo($this->type(PromoTypeEnum::CASHBACK)->id, 'Купон');
        $unlinked = $this->createPromo(null, 'Купон');
        $anotherUnlinked = $this->createPromo(null, 'Купон');
        $unnamed = $this->createPromo($this->type(PromoTypeEnum::COUPON)->id, null);
        $unknown = $this->createPromo(null, 'Распродажа');
        $empty = $this->createPromo(null, null);
        $withoutReference = $this->createPromo(null, 'Подарок');
        $this->createPromo($this->type(PromoTypeEnum::COUPON)->id, 'Купон');
        $this->createPromo(PromoType::factory()->createOne()->id, null);
        DB::table('promo_types')->where('code', 'gift')->delete();
        $before = DB::table('promos')->orderBy('id')->get()->all();

        $this->report()
            ->expectsOutputToContain('Нет в справочнике: gift')
            ->expectsTable(['Состояние', 'Акций', 'ID'], [
                ['Нет названия, по связи это coupon (заполнит --fill)', 1, (string) $unnamed->id],
                ['Нет связи, название «Распродажа» неизвестно', 1, (string) $unknown->id],
                ['Нет связи, по названию это coupon (заполнит --fill)', 2, "{$unlinked->id}, {$anotherUnlinked->id}"],
                ['Нет связи, типа gift нет в справочнике', 1, (string) $withoutReference->id],
                ['Противоречие: связь cashback, название «Купон»', 1, (string) $contradictory->id],
                ['Тип неизвестен: нет ни связи, ни названия', 1, (string) $empty->id],
            ])
            ->assertSuccessful()
            ->run();

        $this->assertEquals($before, DB::table('promos')->orderBy('id')->get()->all());
    }

    public function test_fills_only_what_is_known(): void
    {
        $coupon = $this->type(PromoTypeEnum::COUPON);
        $contradictory = $this->createPromo($this->type(PromoTypeEnum::CASHBACK)->id, 'Купон');
        $unlinked = $this->createPromo(null, 'Купон');
        $unnamed = $this->createPromo($coupon->id, null);

        $this->report(['--fill' => true])
            ->expectsOutputToContain('Заполнено акций: 2')
            ->expectsTable(['Состояние', 'Акций', 'ID'], [
                ['Противоречие: связь cashback, название «Купон»', 1, (string) $contradictory->id],
            ])
            ->assertSuccessful()
            ->run();

        foreach ([$unlinked, $unnamed] as $promo) {
            $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => $coupon->id, 'type' => 'Купон']);
        }
    }

    /**
     * @param  array<string, bool>  $options
     */
    private function report(array $options = []): PendingCommand
    {
        $command = $this->artisan('promo:type-report', $options);
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }

    private function createPromo(?int $typeId, ?string $name): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['promo_type_id' => $typeId]);
        DB::table('promos')->where('id', $promo->id)->update(['type' => $name]);

        return $promo;
    }
}
