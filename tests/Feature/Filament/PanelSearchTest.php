<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Bonuses\BonusResource;
use App\Filament\Resources\PromoUsages\PromoUsageResource;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Models\Organisation;
use App\Models\Promo;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Livewire\GlobalSearch;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class PanelSearchTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    /**
     * @return array<string, array{string}>
     */
    public static function queries(): array
    {
        return [
            'last name' => ['Найденова'],
            'email' => ['naydenova@example.com'],
            'number of an organisation' => ['7712345678'],
            'promo' => ['Пицца в подарок'],
        ];
    }

    #[DataProvider('queries')]
    public function test_administrator_finds_people_organisations_and_promos(string $query): void
    {
        $this->createRecords();
        $this->actingAs($this->createActor('an admin'));

        Livewire::test(GlobalSearch::class)->set('search', $query)->assertSee('/edit');
    }

    public function test_moderator_does_not_find_people(): void
    {
        $this->createRecords();
        $this->actingAs($this->createActor('a moderator'));

        Livewire::test(GlobalSearch::class)
            ->set('search', 'naydenova@example.com')
            ->assertDontSee('/edit')
            ->set('search', 'Пицца в подарок')
            ->assertSee('/edit');
    }

    public function test_sections_without_data_are_only_hidden_from_the_menu(): void
    {
        $this->actingAs($this->createActor('a super admin'));
        $menu = $this->get((string) Filament::getPanel('admin')?->getUrl())->assertOk();

        foreach ([BonusResource::class, SubscriptionResource::class, PromoUsageResource::class] as $resource) {
            $menu->assertDontSee($resource::getUrl());
            $this->get($resource::getUrl())->assertOk();
        }
    }

    private function createRecords(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['name' => 'Анна', 'last_name' => 'Найденова', 'email' => 'naydenova@example.com']);
        $user->assignRole(Role::findOrCreate('user'));
        Organisation::factory()->create(['inn' => '7712345678']);
        Promo::factory()->create(['name' => 'Пицца в подарок', 'user_id' => $user->id]);
    }
}
