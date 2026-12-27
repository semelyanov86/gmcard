<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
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

    /**
     * The demo records refer to each other by ids that start from 1. MySQL and PostgreSQL go on counting after the
     * records of the other tests are rolled back, so only new tables are the same as in a new installation.
     */
    protected function beforeRefreshingDatabase(): void
    {
        RefreshDatabaseState::$migrated = false;
    }
}
