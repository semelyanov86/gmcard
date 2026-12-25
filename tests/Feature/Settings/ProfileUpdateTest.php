<?php

declare(strict_types=1);

namespace Tests\Feature\Settings;

use App\Models\City;
use App\Models\TariffPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/settings/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/settings/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_other_details_are_saved_and_shown_in_the_form_again(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['job' => null, 'country' => null, 'city' => null]);
        /** @var City $city */
        $city = City::factory()->create();
        $details = ['job' => 'Инженер', 'country' => 'Россия', 'city' => $city->id];

        $this->actingAs($user)
            ->patch('/settings/profile', ['name' => $user->name, 'email' => $user->email, ...$details])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $user->id, ...$details]);
        $this->assertSame($details, $this->get('/settings/profile')->assertOk()->inertiaProps('profile'));
    }

    public function test_system_fields_of_the_request_are_ignored(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $stored = $user->refresh()->only(['balance', 'bonus_balance', 'tariff_plan_id', 'crmid', 'email_verified_at']);

        $this->actingAs($user)
            ->patch('/settings/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'balance' => 100000,
                'bonus_balance' => 1000,
                'tariff_plan_id' => TariffPlan::factory()->createOne()->id,
                'crmid' => '12x1',
                'email_verified_at' => null,
                'roles' => ['super-admin'],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Test User', $user->refresh()->name);
        $this->assertEquals($stored, $user->only(array_keys($stored)));
        $this->assertSame([], $user->getRoleNames()->all());
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/settings/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/settings/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/settings/profile')
            ->delete('/settings/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh());
    }
}
