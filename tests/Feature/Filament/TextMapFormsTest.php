<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\AdvCampaigns\Pages\EditAdvCampaign;
use App\Filament\Resources\Organisations\Pages\EditOrganisation;
use App\Models\AdvCampaign;
use App\Models\Organisation;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

/**
 * The hours of an organisation and the details of a campaign are JSON columns, which the forms edit row by row.
 */
class TextMapFormsTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->createActor('an admin'));
    }

    /**
     * @return array<string, array{mixed, array<string, string>|null}>
     */
    public static function storedHours(): array
    {
        return [
            'days and hours' => [['сб' => '11:00-18:00', 'пн-пт' => '10:00-20:00'], ['пн-пт' => '10:00-20:00', 'сб' => '11:00-18:00']],
            'nothing' => [null, null],
            'a line of the previous release' => ['пн-пт 10-20', ['часы работы' => 'пн-пт 10-20']],
            'JSON in a line' => ['{"вс": "выходной"}', ['вс' => 'выходной']],
        ];
    }

    /**
     * @param  array<string, string>|null  $expected
     */
    #[DataProvider('storedHours')]
    public function test_form_saved_without_changes_keeps_the_hours(mixed $stored, ?array $expected): void
    {
        /** @var Organisation $organisation */
        $organisation = Organisation::factory()->create(['opening_hours' => $stored]);

        Livewire::test(EditOrganisation::class, ['record' => $organisation->id])
            ->assertDontSee('[object Object]')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals($expected, $organisation->refresh()->opening_hours);
    }

    public function test_new_hours_replace_the_old_ones(): void
    {
        /** @var Organisation $organisation */
        $organisation = Organisation::factory()->create(['opening_hours' => ['пн-пт' => '10:00-20:00']]);

        Livewire::test(EditOrganisation::class, ['record' => $organisation->id])
            ->fillForm(['opening_hours' => ['пн-вс' => '09:00-21:00', 'обед' => ' ']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['пн-вс' => '09:00-21:00'], $organisation->refresh()->opening_hours);
    }

    public function test_details_of_a_campaign_are_saved_as_rows(): void
    {
        /** @var AdvCampaign $campaign */
        $campaign = AdvCampaign::factory()->create(['action_details' => ['условия' => 'Покупка от 1000 ₽']]);

        Livewire::test(EditAdvCampaign::class, ['record' => $campaign->id])
            ->fillForm(['name' => 'Новая кампания'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['условия' => 'Покупка от 1000 ₽'], $campaign->refresh()->action_details);
    }
}
