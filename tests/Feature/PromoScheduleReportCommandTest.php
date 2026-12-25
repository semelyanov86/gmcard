<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Promo;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use Tests\PromoDatabaseTestCase;

class PromoScheduleReportCommandTest extends PromoDatabaseTestCase
{
    public function test_groups_promos_by_what_is_known_and_changes_nothing(): void
    {
        $lostStart = $this->createPromo(['md'], '18:45:00');
        $daysOnly = $this->createPromo(['md'], '23:59:00');
        $anotherDaysOnly = $this->createPromo(['md'], '00:00:00');
        $nothingKnown = $this->createPromo([], '23:59:00');
        $this->createPromo(['md'], null);
        $this->createPromo(['md'], '23:59:00', ['daily_start_time' => '09:30', 'daily_end_time' => '18:45']);
        $before = DB::table('promos')->orderBy('id')->get()->all();

        $command = $this->artisan('promo:schedule-report');
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command->expectsTable(['Состояние', 'Акций', 'ID'], [
            ['Известно только окончание, начало потеряно', 1, (string) $lostStart->id],
            ['Дни выбраны, были ли указаны часы, неизвестно', 2, "{$daysOnly->id}, {$anotherDaysOnly->id}"],
            ['Неизвестно, было ли расписание включено', 1, (string) $nothingKnown->id],
        ])
            ->assertSuccessful()
            ->run();

        $this->assertEquals($before, DB::table('promos')->orderBy('id')->get()->all());
    }

    /**
     * @param  list<string>  $days
     * @param  array<string, string>  $hours
     */
    private function createPromo(array $days, ?string $previousEnd, array $hours = []): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create([
            'days_availability' => $days,
            'daily_start_time' => null,
            'daily_end_time' => null,
            ...$hours,
        ]);
        DB::table('promos')->where('id', $promo->id)->update(['available_to' => $previousEnd]);

        return $promo;
    }
}
