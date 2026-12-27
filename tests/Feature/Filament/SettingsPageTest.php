<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Pages\Settings;
use App\Settings\GeneralSettings;
use Livewire\Livewire;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class SettingsPageTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    public function test_administrator_changes_the_contacts_of_the_site(): void
    {
        $this->actingAs($this->createActor('an admin'));

        Livewire::test(Settings::class)
            ->fillForm(['email' => 'no email'])
            ->call('save')
            ->assertHasFormErrors(['email'])
            ->fillForm(['email' => 'help@example.com', 'phone' => '+7 495 000-00-00'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Сохранено');

        $this->assertEquals(['email' => 'help@example.com', 'phone' => '+7 495 000-00-00'], resolve(GeneralSettings::class)->refresh()->toArray());
    }

    public function test_moderator_cannot_open_the_settings(): void
    {
        $this->actingAs($this->createActor('a moderator'))
            ->get(Settings::getUrl())
            ->assertForbidden();
    }
}
