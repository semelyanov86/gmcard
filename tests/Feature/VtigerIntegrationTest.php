<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\VtigerCrmInterface;
use App\Jobs\SendUserToVtigerJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class VtigerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_dispatches_vtiger_job(): void
    {
        Queue::fake();

        $this->post(route('register'), $this->registrationPayload());

        Queue::assertPushed(SendUserToVtigerJob::class);
    }

    public function test_vtiger_job_stores_crmid(): void
    {
        $response = $this->post(route('register'), $this->registrationPayload());

        $response->assertRedirect(route('register'));

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'crmid' => '12x456',
        ]);
    }

    public function test_repeated_vtiger_job_does_not_create_the_contact_again(): void
    {
        $user = User::factory()->createOne();
        $crm = $this->mock(VtigerCrmInterface::class);
        $crm->shouldReceive('createContact')->once()->andReturn([]);
        $crm->shouldReceive('findContactByEmail')->once()->andReturn('12x456');
        $crm->shouldReceive('createPotential')->once()->andReturn([]);

        dispatch(new SendUserToVtigerJob($user->id));
        dispatch(new SendUserToVtigerJob($user->id));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'crmid' => '12x456']);
    }

    /**
     * @return array<string, string>
     */
    private function registrationPayload(?string $name = null): array
    {
        return [
            'name' => $name ?? 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'code' => '',
        ];
    }
}
