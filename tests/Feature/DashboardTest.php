<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('login'));
    }

    public function test_the_old_address_leads_to_the_personal_account_and_keeps_the_message(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['success' => 'Готово', '_flash' => ['new' => ['success'], 'old' => []]])
            ->get(route('dashboard'))
            ->assertRedirect(route('profile'));

        $this->assertSame('Готово', $this->get(route('profile'))->assertOk()->inertiaProps('flash.success'));
        $this->assertNull($this->get(route('profile'))->inertiaProps('flash.success'));
    }
}
