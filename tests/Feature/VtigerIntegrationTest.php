<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\VtigerCrmInterface;
use App\Enums\CrmSyncStatus;
use App\Exceptions\VtigerCrmException;
use App\Jobs\SendUserToVtigerJob;
use App\Models\CrmSync;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\CRM\CrmSyncLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Tests\Mocks\FakeVtigerCrm;
use Tests\TestCase;

class VtigerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_dispatches_vtiger_job(): void
    {
        Queue::fake();

        $this->post(route('register'), $this->registrationPayload());

        Queue::assertPushed(SendUserToVtigerJob::class);
        $sync = CrmSync::query()->sole();
        $this->assertSame([CrmSyncStatus::PENDING, 'test@example.com'], [$sync->status, $sync->user()->sole()->email]);
    }

    public function test_vtiger_job_stores_crmid(): void
    {
        $response = $this->post(route('register'), $this->registrationPayload());

        $response->assertRedirect(route('register'));

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'crmid' => '12x456',
        ]);
        $this->assertDatabaseHas('crm_syncs', ['status' => 'completed', 'contact_id' => '12x456', 'deal_id' => '13x789']);
    }

    public function test_repeated_vtiger_job_does_not_create_the_contact_again(): void
    {
        $user = User::factory()->createOne();
        $crm = $this->mock(VtigerCrmInterface::class);
        $crm->shouldReceive('findContactByEmail')->once()->andReturn(null);
        $crm->shouldReceive('createContact')->once()->andReturn('12x456');
        $crm->shouldReceive('createPotential')->once()->andReturn('13x789');

        dispatch(new SendUserToVtigerJob($user->id));
        dispatch(new SendUserToVtigerJob($user->id));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'crmid' => '12x456']);
    }

    /**
     * The sync queue runs the job inside the request, so this is the worst case for the registration.
     */
    public function test_unavailable_crm_does_not_change_the_registration_and_is_repeated_without_it(): void
    {
        Notification::fake();
        Exceptions::fake();
        config(['bonus.registration_bonus' => 100]);
        $crm = new FakeVtigerCrm()->failNext('findContactByEmail', FakeVtigerCrm::timeout());
        $this->app->instance(VtigerCrmInterface::class, $crm);

        $this->post(route('register'), $this->registrationPayload())->assertRedirect(route('register'));

        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(CrmSyncStatus::FAILED, CrmSync::query()->sole()->status);
        Exceptions::assertReported(VtigerCrmException::class);

        $this->assertTrue(resolve(CrmSyncLifecycle::class)->send($user->id));

        $this->assertSame(CrmSyncStatus::COMPLETED, CrmSync::query()->sole()->status);
        $this->assertCount(1, $crm->deals);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(100, $user->refresh()->bonus_balance);
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
    }

    public function test_unavailable_queue_does_not_lose_the_registration(): void
    {
        Notification::fake();
        Exceptions::fake();
        config(['queue.default' => 'unavailable', 'queue.connections.unavailable' => ['driver' => 'unavailable']]);

        $this->post(route('register'), $this->registrationPayload())->assertRedirect(route('register'));

        $user = User::query()->sole();
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
        $this->assertDatabaseHas('crm_syncs', ['user_id' => $user->id, 'status' => 'pending', 'attempts' => 0]);
        Exceptions::assertReported(InvalidArgumentException::class);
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
