<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoState;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Promo;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Livewire;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;

class PromoTabsTest extends PromoDatabaseTestCase
{
    use CreatesActors;

    public function test_every_promo_is_in_the_tab_of_its_state(): void
    {
        $this->freezeSecond();
        $promos = $this->createPromosAtEveryBorder();
        $this->actingAs($this->createActor('a moderator'));

        foreach (PromoState::cases() as $state) {
            [$expected, $others] = $promos->partition(static fn (Promo $promo): bool => $promo->state() === $state);

            $this->assertNotEmpty($expected, $state->name);
            Livewire::withQueryParams(['tab' => $state->value])
                ->test(ListPromos::class)
                ->set('tableRecordsPerPage', 50)
                ->assertCanSeeTableRecords($expected)
                ->assertCanNotSeeTableRecords($others)
                ->assertCountTableRecords($expected->count());
        }
    }

    /**
     * @return Collection<int, Promo>
     */
    private function createPromosAtEveryBorder(): Collection
    {
        foreach (PromoModerationStatus::cases() as $status) {
            foreach ([null, now()->subDay(), now(), now()->addDay()] as $start) {
                foreach ([now()->subHour(), now(), now()->addDays(2)] as $end) {
                    Promo::factory()->create([
                        'moderation_status' => $status,
                        'started_at' => $start,
                        'available_till' => $end,
                    ]);
                }
            }
        }

        return Promo::query()->get();
    }
}
