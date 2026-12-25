<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

/**
 * @phpstan-type Schedule array{enabled: bool, days: list<string>, timeRange: array{enabled: bool, start: string|null, end: string|null}}
 */
class PromoScheduleTest extends PromoDatabaseTestCase
{
    private const array OFF = ['enabled' => false, 'days' => [], 'timeRange' => ['enabled' => false, 'start' => '00:00', 'end' => '23:59']];

    /**
     * @return array<string, array{0: array<string, mixed>, 1: Schedule}>
     */
    public static function schedules(): array
    {
        $hoursOff = self::OFF['timeRange'];
        $workdays = ['md', 'tu', 'wd', 'th', 'fr'];

        return [
            'days and hours' => [self::schedule($workdays, '09:30', '18:45'), self::schedule($workdays, '09:30', '18:45')],
            'only days' => [
                ['enabled' => true, 'days' => ['su', 'sn'], 'timeRange' => $hoursOff],
                ['enabled' => true, 'days' => ['su', 'sn'], 'timeRange' => $hoursOff],
            ],
            'only hours' => [self::schedule([], '09:30', '18:45'), self::schedule([], '09:30', '18:45')],
            'from midnight' => [self::schedule(['md'], '00:00', '06:15'), self::schedule(['md'], '00:00', '06:15')],
            'until midnight' => [self::schedule(['md'], '18:45', '00:00'), self::schedule(['md'], '18:45', '00:00')],
            'over midnight' => [self::schedule(['fr'], '22:00', '06:00'), self::schedule(['fr'], '22:00', '06:00')],
            'until the last minute of the day' => [self::schedule(['fr'], '10:00', '23:59'), self::schedule(['fr'], '10:00', '23:59')],
            'switched off with the default hours' => [self::OFF, self::OFF],
            'switched off with days and hours still sent' => [['enabled' => false] + self::schedule(['md'], '09:30', '18:45'), self::OFF],
            'hours switched off with their values still sent' => [
                ['enabled' => true, 'days' => ['md'], 'timeRange' => ['enabled' => false, 'start' => '09:30', 'end' => '18:45']],
                ['enabled' => true, 'days' => ['md'], 'timeRange' => $hoursOff],
            ],
            'switched on without days and hours' => [['enabled' => true, 'days' => [], 'timeRange' => $hoursOff], self::OFF],
            'flags of a multipart form' => [
                ['enabled' => '1', 'days' => ['md'], 'timeRange' => ['enabled' => '0', 'start' => '00:00', 'end' => '23:59']],
                ['enabled' => true, 'days' => ['md'], 'timeRange' => $hoursOff],
            ],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidSchedules(): array
    {
        $sameTime = 'Время начала и окончания не должно совпадать. Чтобы акция действовала весь день, отключите часы.';

        return [
            'no start' => [self::schedule(['md'], null, '18:45'), 'schedule.timeRange.start', 'Укажите время начала.'],
            'no end' => [self::schedule(['md'], '09:30', null), 'schedule.timeRange.end', 'Укажите время окончания.'],
            'incomplete start' => [self::schedule(['md'], '9:', '18:45'), 'schedule.timeRange.start', 'Время начала укажите в формате ЧЧ:ММ.'],
            'hour out of range' => [self::schedule(['md'], '09:30', '24:00'), 'schedule.timeRange.end', 'Время окончания укажите в формате ЧЧ:ММ.'],
            'same start and end' => [self::schedule(['md'], '09:30', '09:30'), 'schedule.timeRange.end', $sameTime],
            'midnight to midnight' => [self::schedule(['md'], '00:00', '00:00'), 'schedule.timeRange.end', $sameTime],
            'unknown day' => [self::schedule(['holiday'], '09:30', '18:45'), 'schedule.days.0', 'Выберите дни недели из списка.'],
        ];
    }

    /**
     * What the previous release left in the row, where the start of the hours was cut to a date.
     *
     * @return array<string, array{list<string>, string, Schedule}>
     */
    public static function schedulesOfThePreviousRelease(): array
    {
        $onlyMonday = ['enabled' => true, 'days' => ['md'], 'timeRange' => self::OFF['timeRange']];

        return [
            'end is known, start is lost' => [['md'], '18:45:00', self::schedule(['md'], null, '18:45')],
            'end is known without days' => [[], '18:45:00', self::schedule([], null, '18:45')],
            'default end of a switched off schedule' => [[], '23:59:00', self::OFF],
            'default end of a schedule with days' => [['md'], '23:59:00', $onlyMonday],
            'end of the day entered by an administrator' => [['md'], '23:59:59', $onlyMonday],
            'hours switched off after being on' => [['md'], '00:00:00', $onlyMonday],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, string|null}>
     */
    public static function publicSchedules(): array
    {
        $noHours = ['daily_start_time' => null, 'daily_end_time' => null];
        $dayHours = ['daily_start_time' => '09:30', 'daily_end_time' => '18:45'];

        return [
            'days in a row and hours' => [['days_availability' => ['md', 'tu', 'wd', 'th', 'fr'], ...$dayHours], 'пн–пт, 09:30–18:45'],
            'separate days in the order of choice' => [['days_availability' => ['sn', 'md', 'wd', 'su', 'fr'], ...$noHours], 'пн, ср, пт–вс'],
            'two days in a row' => [['days_availability' => ['su', 'sn'], ...$noHours], 'сб, вс'],
            'every day' => [['days_availability' => ['md', 'tu', 'wd', 'th', 'fr', 'su', 'sn'], ...$noHours], 'ежедневно'],
            'only hours' => [['days_availability' => null, ...$dayHours], 'ежедневно, 09:30–18:45'],
            'over midnight' => [
                ['days_availability' => ['fr'], 'daily_start_time' => '22:00', 'daily_end_time' => '06:00'],
                'пт, 22:00–06:00 следующего дня',
            ],
            'until midnight' => [['days_availability' => ['fr'], 'daily_start_time' => '18:00', 'daily_end_time' => '00:00'], 'пт, 18:00–00:00'],
            'start lost by the previous release' => [
                ['days_availability' => ['md'], ...$noHours, 'available_to' => '18:45:00'],
                'пн, до 18:45',
            ],
            'default hours of the previous release' => [['days_availability' => [], ...$noHours, 'available_to' => '23:59:00'], null],
            'not set' => [['days_availability' => null, ...$noHours], null],
        ];
    }

    /**
     * @param  list<string>  $days
     * @return Schedule
     */
    private static function schedule(array $days, ?string $start, ?string $end): array
    {
        return ['enabled' => true, 'days' => $days, 'timeRange' => ['enabled' => true, 'start' => $start, 'end' => $end]];
    }

    /**
     * @param  array<string, mixed>  $sent
     * @param  Schedule  $shown
     */
    #[DataProvider('schedules')]
    public function test_created_promo_shows_the_saved_schedule(array $sent, array $shown): void
    {
        $user = $this->createOwner();

        $promo = $this->createPromo($user, $sent);

        $this->assertSame($shown, $this->openForm($user, $promo)['schedule']);
    }

    /**
     * @param  array<string, mixed>  $sent
     * @param  Schedule  $shown
     */
    #[DataProvider('schedules')]
    public function test_updated_promo_shows_the_saved_schedule(array $sent, array $shown): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['th'], '11:00', '12:00'));

        $this->saveForm($user, $promo, ['schedule' => $sent]);

        $this->assertSame($shown, $this->openForm($user, $promo)['schedule']);
    }

    /**
     * @param  array<string, mixed>  $sent
     * @param  Schedule  $shown
     */
    #[DataProvider('schedules')]
    public function test_schedule_stays_the_same_when_only_the_title_is_changed(array $sent, array $shown): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, $sent);

        $this->saveForm($user, $promo, ['title' => 'Новый заголовок']);
        $this->saveForm($user, $promo, ['title' => 'Ещё один заголовок']);

        $this->assertSame($shown, $this->openForm($user, $promo)['schedule']);
    }

    public function test_request_without_a_schedule_keeps_the_stored_one(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['md'], '09:30', '18:45'));
        $form = $this->openForm($user, $promo);
        unset($form['schedule']);

        $this->actingAs($user)->put(route('promos.update', $promo), $form)->assertSessionHasNoErrors();

        $this->assertSame(self::schedule(['md'], '09:30', '18:45'), $this->openForm($user, $promo)['schedule']);
    }

    /**
     * @param  array<string, mixed>  $schedule
     */
    #[DataProvider('invalidSchedules')]
    public function test_invalid_schedule_returns_to_the_form_with_a_message(array $schedule, string $field, string $message): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['th'], '11:00', '12:00'));

        $this->actingAs($user)
            ->post(route('promos.store'), [...$this->validInput(), 'schedule' => $schedule])
            ->assertSessionHasErrors([$field => $message]);
        $this->actingAs($user)
            ->put(route('promos.update', $promo), [...$this->openForm($user, $promo), 'schedule' => $schedule])
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('promos', 1);
        $this->assertSame(self::schedule(['th'], '11:00', '12:00'), $this->openForm($user, $promo)['schedule']);
    }

    public function test_values_of_a_switched_off_schedule_are_not_validated(): void
    {
        $user = $this->createOwner();

        $promo = $this->createPromo($user, [
            'enabled' => false,
            'days' => ['holiday'],
            'timeRange' => ['enabled' => true, 'start' => '9:', 'end' => ''],
        ]);

        $this->assertSame(self::OFF, $this->openForm($user, $promo)['schedule']);
    }

    /**
     * @param  list<string>  $days
     * @param  Schedule  $shown
     */
    #[DataProvider('schedulesOfThePreviousRelease')]
    public function test_schedule_of_the_previous_release_shows_only_what_is_known(array $days, string $end, array $shown): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromoOfThePreviousRelease($user, $days, $end);

        $this->assertSame($shown, $this->openForm($user, $promo)['schedule']);
    }

    /**
     * @param  list<string>  $days
     * @param  Schedule  $shown
     */
    #[DataProvider('schedulesOfThePreviousRelease')]
    public function test_other_changes_do_not_rewrite_the_hours_of_the_previous_release(array $days, string $end, array $shown): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromoOfThePreviousRelease($user, $days, $end);
        $stored = $this->storedHours($promo);

        $this->saveForm($user, $promo, ['title' => 'Новый заголовок']);

        $this->assertSame($stored, $this->storedHours($promo));
        $this->assertSame($shown, $this->openForm($user, $promo)['schedule']);
    }

    public function test_days_can_be_changed_while_the_start_is_unknown(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromoOfThePreviousRelease($user, ['md'], '18:45:00');

        $this->saveForm($user, $promo, ['schedule' => self::schedule(['tu'], null, '18:45')]);

        $this->assertSame(self::schedule(['tu'], null, '18:45'), $this->openForm($user, $promo)['schedule']);
    }

    public function test_unknown_start_must_be_entered_when_the_end_is_changed(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromoOfThePreviousRelease($user, ['md'], '18:45:00');

        $this->actingAs($user)
            ->put(route('promos.update', $promo), [...$this->openForm($user, $promo), 'schedule' => self::schedule(['md'], null, '20:00')])
            ->assertSessionHasErrors(['schedule.timeRange.start' => 'Укажите время начала.']);

        $this->assertSame(self::schedule(['md'], null, '18:45'), $this->openForm($user, $promo)['schedule']);
    }

    public function test_entered_hours_replace_the_hours_of_the_previous_release(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromoOfThePreviousRelease($user, ['md'], '18:45:00');

        $this->saveForm($user, $promo, ['schedule' => self::schedule(['md'], '09:30', '18:45')]);

        $this->assertSame(self::schedule(['md'], '09:30', '18:45'), $this->openForm($user, $promo)['schedule']);
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'available_to' => null]);
    }

    public function test_hours_of_the_previous_release_can_be_switched_off(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromoOfThePreviousRelease($user, ['md'], '18:45:00');

        $this->saveForm($user, $promo, ['schedule' => self::OFF]);

        $this->assertSame(self::OFF, $this->openForm($user, $promo)['schedule']);
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'available_to' => null]);
    }

    public function test_hours_written_by_the_previous_release_after_a_rollback_win(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['md'], '09:30', '18:45'));

        DB::table('promos')->where('id', $promo->id)->update(['availabe_from' => '2026-12-26', 'available_to' => '20:00:00']);

        $this->assertSame(self::schedule(['md'], null, '20:00'), $this->openForm($user, $promo)['schedule']);
    }

    public function test_default_hours_written_by_the_previous_release_do_not_hide_known_hours(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['md'], '09:30', '18:45'));

        DB::table('promos')->where('id', $promo->id)->update(['availabe_from' => '2026-12-26', 'available_to' => '23:59:00']);

        $this->assertSame(self::schedule(['md'], '09:30', '18:45'), $this->openForm($user, $promo)['schedule']);
    }

    public function test_promo_form_does_not_write_the_calendar_date(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['md'], '09:30', '18:45'));
        $this->assertNull($promo->availabe_from);

        $promo->update(['availabe_from' => '2026-12-20']);
        $this->saveForm($user, $promo, ['schedule' => self::schedule(['md'], '10:00', '19:00')]);

        $this->assertSame('2026-12-20', $promo->refresh()->availabe_from?->toDateString());
    }

    public function test_hours_do_not_depend_on_the_application_timezone(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['md'], '09:30', '18:45'));
        $promoOfThePreviousRelease = $this->createPromoOfThePreviousRelease($user, ['md'], '18:45:00');
        $timezone = date_default_timezone_get();

        try {
            config(['app.timezone' => 'Asia/Vladivostok']);
            date_default_timezone_set('Asia/Vladivostok');

            $this->assertSame(self::schedule(['md'], '09:30', '18:45'), $this->openForm($user, $promo)['schedule']);
            $this->assertSame(self::schedule(['md'], null, '18:45'), $this->openForm($user, $promoOfThePreviousRelease)['schedule']);
        } finally {
            date_default_timezone_set($timezone);
        }
    }

    public function test_copy_of_a_promo_has_the_same_schedule(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, self::schedule(['md'], '09:30', '18:45'));

        $this->actingAs($user)->post(route('promos.duplicate', $promo))->assertSessionHasNoErrors();

        $copy = Promo::query()->whereKeyNot($promo->id)->sole();
        $this->assertSame(self::schedule(['md'], '09:30', '18:45'), $this->openForm($user, $copy)['schedule']);
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    #[DataProvider('publicSchedules')]
    public function test_public_page_shows_the_schedule(array $stored, ?string $shown): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['moderation_status' => PromoModerationStatus::APPROVED, ...$stored]);

        $schedule = $this->get(route('promo.show', $promo))->assertOk()->inertiaProps('promo.schedule');

        $this->assertSame($shown, $schedule);
    }

    /**
     * Creates a draft through the form, because drafts do not need a balance.
     *
     * @param  array<string, mixed>  $schedule
     */
    private function createPromo(User $user, array $schedule): Promo
    {
        $this->actingAs($user)
            ->post(route('promos.store'), [...$this->validInput(), 'schedule' => $schedule])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('promos.create'));

        return Promo::query()->whereBelongsTo($user)->latest('id')->firstOrFail();
    }

    /**
     * @param  list<string>  $days
     */
    private function createPromoOfThePreviousRelease(User $user, array $days, string $end): Promo
    {
        $promo = $this->createPromo($user, ['enabled' => true, 'days' => $days]);
        DB::table('promos')->where('id', $promo->id)->update(['availabe_from' => '2026-12-20', 'available_to' => $end]);

        return $promo;
    }

    /**
     * Submits the form as it was opened, with the given fields changed.
     *
     * @param  array<string, mixed>  $changes
     */
    private function saveForm(User $user, Promo $promo, array $changes): void
    {
        $this->actingAs($user)
            ->put(route('promos.update', $promo), [...$this->openForm($user, $promo), ...$changes])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile'));
    }

    /**
     * @return array{schedule: Schedule}
     */
    private function openForm(User $user, Promo $promo): array
    {
        /** @var array{schedule: Schedule} $form */
        $form = $this->actingAs($user)->get(route('promos.edit', $promo))->assertOk()->inertiaProps('promo');

        return $form;
    }

    /**
     * @return array<string, mixed>
     */
    private function storedHours(Promo $promo): array
    {
        return (array) DB::table('promos')
            ->where('id', $promo->id)
            ->first(['availabe_from', 'available_to', 'daily_start_time', 'daily_end_time']);
    }
}
