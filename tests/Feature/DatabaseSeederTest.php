<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_installation_is_seeded_to_the_end(): void
    {
        $this->seed();

        $this->assertDatabaseCount('promo_action_buttons', 3);
        $this->assertDatabaseCount('promos', 10);
        // The last seeder of the list.
        $this->assertDatabaseHas('help_posts', ['slug' => 'about-gm1lp']);
    }
}
