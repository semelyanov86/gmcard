<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CrmSyncStatus;
use App\Jobs\SendUserToVtigerJob;
use App\Models\CrmSync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

class UserSyncCrmCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_the_states_without_personal_data_and_sends_nothing(): void
    {
        Queue::fake();
        CrmSync::factory()->completed()->create();
        $waiting = CrmSync::factory()->createOne(['last_error' => 'CURL_28']);
        $failed = CrmSync::factory()->failed()->createOne();
        $withoutContact = User::factory()->createOne();
        $withContact = User::factory()->createOne();
        $withContact->forceFill(['crmid' => '12x50'])->save();

        $command = $this->artisan('user:sync-crm');
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command
            ->expectsTable(['Состояние', 'Причина', 'Пользователей', 'ID'], [
                ['Отправлено', '—', 1, '—'],
                ['Ошибка', 'HTTP_502', 1, (string) $failed->user_id],
                ['Ожидает отправки', 'CURL_28', 1, (string) $waiting->user_id],
                ['Не учтён, контакта нет', '—', 1, (string) $withoutContact->id],
                ['Не учтён, сделка неизвестна', '—', 1, (string) $withContact->id],
            ])
            ->assertSuccessful()
            ->run();

        Queue::assertNothingPushed();
    }

    public function test_failed_option_sends_only_the_failed_syncs_again(): void
    {
        Queue::fake();
        $failed = CrmSync::factory()->failed()->createOne();
        CrmSync::factory()->completed()->create();
        CrmSync::factory()->create();

        $this->assertSame(0, Artisan::call('user:sync-crm', ['--failed' => true]));

        $this->assertStringContainsString('Поставлено в очередь после ошибки: 1', Artisan::output());
        $this->assertSame([CrmSyncStatus::PENDING, null], [$failed->refresh()->status, $failed->last_error]);
        $this->assertPushedOnlyFor($failed->user_id);
    }

    public function test_stale_option_resumes_only_the_syncs_without_a_job_and_not_twice_in_a_row(): void
    {
        Queue::fake();
        $this->freezeTime();
        $stale = CrmSync::factory()->createOne(['updated_at' => now()->subHours(7)]);
        // The longest interval between two attempts is six hours, so this one still has its job.
        CrmSync::factory()->create(['updated_at' => now()->subHours(6)]);
        CrmSync::factory()->failed()->create(['updated_at' => now()->subDay()]);

        Artisan::call('user:sync-crm', ['--stale' => true]);
        $this->travel(1)->hours();
        Artisan::call('user:sync-crm', ['--stale' => true]);

        // The second one is of the other sync, which has waited for seven hours by now.
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 2);
        $this->assertCount(1, Queue::pushed(SendUserToVtigerJob::class, fn (SendUserToVtigerJob $job): bool => $this->isFor($job, $stale->user_id)));
    }

    public function test_named_users_are_sent_unless_they_wait_or_are_sent_already(): void
    {
        Queue::fake();
        $old = User::factory()->createOne();
        $waiting = CrmSync::factory()->createOne()->user_id;
        $completed = CrmSync::factory()->completed()->createOne()->user_id;

        $this->assertSame(0, Artisan::call('user:sync-crm', ['--user' => array_map(strval(...), [$old->id, $waiting, $completed])]));

        $output = Artisan::output();
        $this->assertStringContainsString("Пользователь {$old->id}: поставлен в очередь", $output);
        $this->assertStringContainsString("Пользователь {$waiting}: уже отправлен или ждёт отправки", $output);
        $this->assertStringContainsString("Пользователь {$completed}: уже отправлен или ждёт отправки", $output);
        $this->assertDatabaseHas('crm_syncs', ['user_id' => $old->id, 'status' => 'pending']);
        $this->assertPushedOnlyFor($old->id);
    }

    public function test_unknown_id_stops_the_command_before_anything_is_sent(): void
    {
        Queue::fake();
        $user = User::factory()->createOne();

        $this->assertSame(1, Artisan::call('user:sync-crm', ['--user' => [(string) $user->id, '999999', 'abc']]));

        $this->assertStringContainsString('Нет таких пользователей: 999999, abc', Artisan::output());
        $this->assertDatabaseCount('crm_syncs', 0);
        Queue::assertNothingPushed();
    }

    private function assertPushedOnlyFor(int $userId): void
    {
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 1);
        Queue::assertPushed(SendUserToVtigerJob::class, fn (SendUserToVtigerJob $job): bool => $this->isFor($job, $userId));
    }

    private function isFor(SendUserToVtigerJob $job, int $userId): bool
    {
        return (fn (): bool => $this->userId === $userId)->call($job);
    }
}
