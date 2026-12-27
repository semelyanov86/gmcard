<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\PromoType as PromoTypeEnum;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

class PromoAdminScheduleTest extends PromoDatabaseTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function hours(): array
    {
        return [
            'day' => ['09:30', '18:45'],
            'over midnight' => ['22:00', '06:00'],
            'from midnight' => ['00:00', '06:15'],
            'until midnight' => ['18:45', '00:00'],
            'not set' => [null, null],
        ];
    }

    /**
     * @return array<string, array{string|null, string|null, string, string}>
     */
    public static function invalidHours(): array
    {
        return [
            'no start' => [null, '18:45', 'daily_start_time', 'Укажите время начала.'],
            'no end' => ['09:30', null, 'daily_end_time', 'Укажите время окончания.'],
            'same start and end' => [
                '09:30',
                '09:30',
                'daily_end_time',
                'Время начала и окончания не должно совпадать. Чтобы акция действовала весь день, очистите оба поля.',
            ],
        ];
    }

    #[DataProvider('hours')]
    public function test_edited_promo_shows_the_saved_hours(?string $start, ?string $end): void
    {
        $promo = $this->createPromo(['daily_start_time' => '11:00', 'daily_end_time' => '12:00']);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->assertFormSet(['daily_start_time' => '11:00', 'daily_end_time' => '12:00'])
            ->fillForm(['daily_start_time' => $start, 'daily_end_time' => $end])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->assertFormSet(['daily_start_time' => $start, 'daily_end_time' => $end]);
        $this->assertTrue($promo->refresh()->schedule()->hasSameHours($start, $end));
    }

    public function test_created_promo_has_the_entered_schedule(): void
    {
        /** @var User $owner */
        $owner = User::factory()->create();

        Livewire::test(CreatePromo::class)
            ->fillForm([
                'name' => 'Ночная скидка',
                'user_id' => $owner->id,
                'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
                'description' => 'Описание',
                'extra_conditions' => 'Условия',
                'available_till' => '2027-01-31 12:00:00',
                'days_availability' => ['fr'],
                'daily_start_time' => '22:00',
                'daily_end_time' => '06:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('пт, 22:00–06:00 следующего дня', Promo::query()->sole()->schedule()->toDisplayValue());
    }

    #[DataProvider('invalidHours')]
    public function test_invalid_hours_are_rejected(?string $start, ?string $end, string $field, string $message): void
    {
        $promo = $this->createPromo(['daily_start_time' => '11:00', 'daily_end_time' => '12:00']);

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['daily_start_time' => $start, 'daily_end_time' => $end])
            ->call('save')
            ->assertHasFormErrors([$field => $message]);

        $this->assertTrue($promo->refresh()->schedule()->hasSameHours('11:00', '12:00'));
    }

    public function test_other_changes_keep_the_hours_of_the_previous_release(): void
    {
        $promo = $this->createPromoOfThePreviousRelease('18:45:00');

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->assertFormSet(['daily_start_time' => null, 'daily_end_time' => '18:45', 'availabe_from' => '2026-12-20'])
            ->assertSee('Время начала не сохранилось, известно только окончание.')
            ->fillForm(['name' => 'Новое название'])
            ->call('save')
            ->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertSame('Новое название', $promo->name);
        $this->assertSame('18:45', $promo->available_to?->format('H:i'));
        $this->assertSame('2026-12-20', $promo->availabe_from?->toDateString());
        $this->assertNull($promo->daily_end_time);
    }

    public function test_entered_hours_replace_the_hours_of_the_previous_release(): void
    {
        $promo = $this->createPromoOfThePreviousRelease('18:45:00');

        Livewire::test(EditPromo::class, ['record' => $promo->getKey()])
            ->fillForm(['daily_start_time' => '09:30'])
            ->call('save')
            ->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertNull($promo->available_to);
        $this->assertTrue($promo->schedule()->hasSameHours('09:30', '18:45'));
    }

    public function test_table_shows_the_hours(): void
    {
        $overnight = $this->createPromo(['daily_start_time' => '22:00', 'daily_end_time' => '06:00']);
        $previous = $this->createPromoOfThePreviousRelease('18:45:00');

        Livewire::test(ListPromos::class)
            ->assertTableColumnStateSet('daily_start_time', '22:00–06:00 следующего дня', $overnight)
            ->assertTableColumnStateSet('daily_start_time', 'до 18:45', $previous);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPromo(array $attributes): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create([
            'smm_links' => null,
            'amount' => 100,
            'sales_order_from' => 0,
            'free_delivery_from' => 0,
            ...$attributes,
        ]);

        return $promo;
    }

    private function createPromoOfThePreviousRelease(string $end): Promo
    {
        $promo = $this->createPromo(['daily_start_time' => null, 'daily_end_time' => null]);
        DB::table('promos')->where('id', $promo->id)->update(['availabe_from' => '2026-12-20', 'available_to' => $end]);

        return $promo;
    }
}
