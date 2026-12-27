<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\VtigerCrmInterface;
use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;
use App\Enums\CrmSyncStatus;
use App\Exceptions\CrmSyncException;
use App\Exceptions\VtigerCrmException;
use App\Jobs\SendUserToVtigerJob;
use App\Models\CrmSync;
use App\Models\User;
use App\Services\CRM\CrmSyncLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Mocks\FakeVtigerCrm;
use Tests\TestCase;

/**
 * The jobs go through the real worker of the database queue, as in production.
 */
class SendUserToVtigerJobTest extends TestCase
{
    use RefreshDatabase;

    private FakeVtigerCrm $crm;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        $this->travelTo('2027-01-03 12:00:00');
        Exceptions::fake();
        $this->crm = new FakeVtigerCrm();
        $this->app->instance(VtigerCrmInterface::class, $this->crm);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function creations(): array
    {
        return ['the contact' => ['createContact'], 'the deal' => ['createPotential']];
    }

    /**
     * @return array<string, array{'contact_id'|'deal_id'}>
     */
    public static function savedIds(): array
    {
        return ['the contact' => ['contact_id'], 'the deal' => ['deal_id']];
    }

    public function test_registered_user_gets_a_contact_and_a_marked_deal(): void
    {
        $user = $this->createUser('Иван Петров Сидорович');

        $this->sendAndWork($user);

        $sync = $this->syncOf($user);
        $this->assertSame(['findContactByEmail', 'createContact', 'createPotential'], $this->crm->calls);
        $this->assertSame(['Иван', 'Петров Сидорович', $user->email], [
            $this->crm->contacts['12x1']->firstname, $this->crm->contacts['12x1']->lastname, $this->crm->contacts['12x1']->email,
        ]);
        $this->assertSame(['Регистрация: Иван Петров Сидорович', '12x1', $sync->operation_key], [
            $this->crm->deals['13x1']->potentialname, $this->crm->deals['13x1']->contact_id, $this->crm->deals['13x1']->source,
        ]);
        $this->assertMatchesRegularExpression('/^GMCARD-[0-9A-Z]{26}$/', $sync->operation_key);
        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
        $this->assertQueue(waiting: 0, failed: 0);
    }

    public function test_only_word_of_a_name_is_the_last_name_that_the_crm_demands(): void
    {
        $this->sendAndWork($this->createUser('Иван'));

        $this->assertSame(['', 'Иван'], [$this->crm->contacts['12x1']->firstname, $this->crm->contacts['12x1']->lastname]);
    }

    public function test_contact_that_the_crm_already_has_is_used_for_the_deal(): void
    {
        $user = $this->createUser();
        $this->crm->contacts['12x77'] = new VtigerContactData('Иван', 'Из CRM', $user->email);

        $this->sendAndWork($user);

        $this->assertSame(['findContactByEmail', 'createPotential'], $this->crm->calls);
        $this->assertSame('12x77', $this->crm->deals['13x1']->contact_id);
        $this->assertCompleted($user, contactId: '12x77', dealId: '13x1');
    }

    public function test_timeout_before_the_creation_is_repeated_after_a_minute(): void
    {
        $user = $this->createUser();
        $this->crm->failNext('findContactByEmail', FakeVtigerCrm::timeout());

        $this->sendAndWork($user);

        $this->assertSame([CrmSyncStatus::PENDING, 'CURL_28', null], [$this->syncOf($user)->status, $this->syncOf($user)->last_error, $user->refresh()->crmid]);
        $this->assertSame([], $this->crm->contacts);
        $this->assertDatabaseHas('jobs', ['attempts' => 1, 'available_at' => now()->addMinute()->getTimestamp()]);
        $this->assertQueue(waiting: 1, failed: 0);
        Exceptions::assertReported(static fn (VtigerCrmException $e): bool => $e->errorCode() === 'CURL_28');

        $this->travel(1)->minutes();
        $this->work();

        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
        $this->assertSame(2, $this->syncOf($user)->attempts);
        $this->assertCount(1, $this->crm->contacts);
        $this->assertCount(1, $this->crm->deals);
        $this->assertQueue(waiting: 0, failed: 0);
    }

    public function test_failed_deal_is_repeated_without_the_confirmed_contact(): void
    {
        $user = $this->createUser();
        $this->crm->failNext('createPotential', FakeVtigerCrm::badGateway());

        $this->sendAndWork($user);

        $sync = $this->syncOf($user);
        $this->assertSame([CrmSyncStatus::PENDING, '12x1', null, 'HTTP_502'], [$sync->status, $sync->contact_id, $sync->deal_id, $sync->last_error]);
        $this->assertSame('12x1', $user->refresh()->crmid);

        $this->crm->calls = [];
        $this->travel(11)->minutes();
        $this->work();

        $this->assertSame(['findPotentialBySource', 'createPotential'], $this->crm->calls);
        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
    }

    /**
     * The CRM has saved the record, but the site does not know it.
     */
    #[DataProvider('creations')]
    public function test_record_with_a_lost_answer_is_found_and_not_created_again(string $creation): void
    {
        $user = $this->createUser();
        $this->crm->failNext($creation, FakeVtigerCrm::timeout(), isSaved: true);

        $this->sendAndWork($user);
        $this->travel(1)->minutes();
        $this->work();

        $this->assertSame(1, $this->crm->countCalls($creation));
        $this->assertCount(1, $this->crm->contacts);
        $this->assertCount(1, $this->crm->deals);
        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
    }

    public function test_contact_with_a_lost_answer_is_found_after_the_person_has_changed_the_email(): void
    {
        $user = $this->createUser();
        $this->crm->failNext('createContact', FakeVtigerCrm::timeout(), isSaved: true);
        $this->sendAndWork($user);
        $user->update(['email' => 'changed@example.com']);

        $this->travel(11)->minutes();
        $this->work();

        $this->assertCount(1, $this->crm->contacts);
        $this->assertCount(1, $this->crm->deals);
        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
    }

    /**
     * An empty search soon after a timeout proves nothing: the CRM may still be working on the request.
     */
    #[DataProvider('creations')]
    public function test_record_that_is_not_found_is_created_again_only_after_ten_minutes(string $creation): void
    {
        $user = $this->createUser();
        $this->crm->failNext($creation, FakeVtigerCrm::timeout());
        $this->sendAndWork($user);

        foreach ([1, 5] as $minutes) {
            $this->travel($minutes)->minutes();
            $this->work();
            $this->assertSame(1, $this->crm->countCalls($creation));
            $this->assertSame([CrmSyncStatus::PENDING, 'AWAITING_CRM'], [$this->syncOf($user)->status, $this->syncOf($user)->last_error]);
        }

        $this->travel(15)->minutes();
        $this->work();

        $this->assertSame(2, $this->crm->countCalls($creation));
        $this->assertCount(1, $this->crm->contacts);
        $this->assertCount(1, $this->crm->deals);
        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
    }

    /**
     * @param  'contact_id'|'deal_id'  $column
     */
    #[DataProvider('savedIds')]
    public function test_record_is_not_created_again_when_its_id_was_not_saved(string $column): void
    {
        $user = $this->createUser();
        CrmSync::updating(static function (CrmSync $sync) use ($column): void {
            throw_if($sync->isDirty($column), RuntimeException::class, 'The database does not answer.');
        });
        $this->sendAndWork($user);
        $this->assertSame([null, 'RuntimeException'], [$this->syncOf($user)->getAttribute($column), $this->syncOf($user)->last_error]);

        CrmSync::flushEventListeners();
        $this->travel(1)->minutes();
        $this->work();

        $this->assertCount(1, $this->crm->contacts);
        $this->assertCount(1, $this->crm->deals);
        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
    }

    public function test_refusal_of_the_crm_ends_the_sync_at_once(): void
    {
        $user = $this->createUser();
        $this->crm->failNext('createContact', FakeVtigerCrm::refusal('MANDATORY_FIELDS_MISSING'));

        $this->sendAndWork($user);

        $this->assertSame([CrmSyncStatus::FAILED, 'MANDATORY_FIELDS_MISSING', null], [
            $this->syncOf($user)->status, $this->syncOf($user)->last_error, $this->syncOf($user)->leased_until,
        ]);
        $this->assertNull($user->refresh()->crmid);
        $this->assertQueue(waiting: 0, failed: 1);
        Exceptions::assertReported(static fn (VtigerCrmException $e): bool => $e->errorCode() === 'MANDATORY_FIELDS_MISSING');
    }

    public function test_sync_fails_after_the_last_of_eight_attempts(): void
    {
        $user = $this->createUser();
        $this->crm->failNext('findContactByEmail', FakeVtigerCrm::badGateway(), times: 9);
        dispatch(new SendUserToVtigerJob($user->id));

        foreach ([0, 60, 300, 900, 3600, 10800, 21600] as $seconds) {
            $this->travel($seconds)->seconds();
            $this->work();
            $this->assertSame(CrmSyncStatus::PENDING, $this->syncOf($user)->status);
        }

        $this->travel(21600)->seconds();
        $this->work();

        $this->assertSame([CrmSyncStatus::FAILED, 'HTTP_502', 8], [$this->syncOf($user)->status, $this->syncOf($user)->last_error, $this->syncOf($user)->attempts]);
        $this->assertSame(8, $this->crm->countCalls('findContactByEmail'));
        $this->assertQueue(waiting: 0, failed: 1);
    }

    public function test_repeated_delivery_asks_the_crm_for_nothing(): void
    {
        $user = $this->createUser();
        $this->sendAndWork($user);
        $this->crm->calls = [];

        $this->sendAndWork($user);

        $this->assertSame([], $this->crm->calls);
        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
        $this->assertQueue(waiting: 0, failed: 0);
    }

    public function test_second_job_waits_while_the_first_one_works(): void
    {
        $user = $this->createUser();
        CrmSync::factory()->create(['user_id' => $user->id, 'attempts' => 1, 'leased_until' => now()->addSeconds(85)]);

        $this->sendAndWork($user);

        $this->assertSame([], $this->crm->calls);
        $this->assertSame(1, $this->syncOf($user)->attempts);
        $this->assertQueue(waiting: 1, failed: 0);

        // The first job was killed and has never released the sync.
        $this->travel(90)->seconds();
        $this->work();

        $this->assertCompleted($user, contactId: '12x1', dealId: '13x1');
    }

    public function test_last_failure_of_a_second_job_does_not_spoil_a_completed_sync(): void
    {
        $sync = CrmSync::factory()->completed()->createOne();

        new SendUserToVtigerJob($sync->user_id)->failed(new RuntimeException());

        $this->assertSame([CrmSyncStatus::COMPLETED, null], [$sync->refresh()->status, $sync->last_error]);
    }

    public function test_job_that_has_only_waited_for_another_one_does_not_fail_its_sync(): void
    {
        $sync = CrmSync::factory()->createOne(['leased_until' => now()->addSeconds(85)]);

        new SendUserToVtigerJob($sync->user_id)->failed(CrmSyncException::busy());

        $this->assertSame(CrmSyncStatus::PENDING, $sync->refresh()->status);
        $this->assertNotNull($sync->leased_until);
    }

    public function test_user_sent_by_the_previous_release_is_not_sent_again_by_a_repeated_job(): void
    {
        $user = $this->createUser();
        $user->forceFill(['crmid' => '12x50'])->save();

        $this->sendAndWork($user);

        $this->assertSame([], $this->crm->calls);
        $this->assertDatabaseCount('crm_syncs', 0);
    }

    public function test_known_deal_of_the_previous_release_is_used_when_its_user_is_sent(): void
    {
        $user = $this->createUser();
        $user->forceFill(['crmid' => '12x50'])->save();
        $this->crm->deals['13x9'] = new VtigerPotentialData('Регистрация: Прежнее имя', 'Prospecting', contact_id: '12x50');

        resolve(CrmSyncLifecycle::class)->send($user->id);
        $this->work();

        $this->assertSame(['findPotentialOfContact'], $this->crm->calls);
        $this->assertCompleted($user, contactId: '12x50', dealId: '13x9');
    }

    public function test_missing_deal_of_the_previous_release_is_created_when_its_user_is_sent(): void
    {
        $user = $this->createUser();
        $user->forceFill(['crmid' => '12x50'])->save();

        resolve(CrmSyncLifecycle::class)->send($user->id);
        $this->work();

        $this->assertSame(['findPotentialOfContact', 'createPotential'], $this->crm->calls);
        $this->assertSame([], $this->crm->contacts);
        $this->assertCompleted($user, contactId: '12x50', dealId: '13x1');
    }

    public function test_failed_job_keeps_the_reason_without_personal_data(): void
    {
        $user = $this->createUser('МАРКЕР-ИМЯ Петров');
        $this->crm->failNext('createContact', FakeVtigerCrm::refusal('ACCESS_DENIED'));

        $this->sendAndWork($user);

        $failure = DB::table('failed_jobs')->sole();
        assert(is_string($failure->exception) && is_string($failure->payload));
        $this->assertStringContainsString('Failed to create contact in Vtiger CRM [ACCESS_DENIED]', $failure->exception);

        foreach (['МАРКЕР', $user->email] as $marker) {
            $this->assertStringNotContainsString($marker, $failure->exception . json_encode(json_decode($failure->payload), JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_job_of_a_deleted_user_does_nothing(): void
    {
        $user = $this->createUser();
        CrmSync::factory()->create(['user_id' => $user->id]);
        $user->delete();

        $this->sendAndWork($user);

        $this->assertSame([], $this->crm->calls);
        $this->assertDatabaseCount('crm_syncs', 0);
        $this->assertQueue(waiting: 0, failed: 0);
    }

    private function createUser(string $name = 'Иван Петров'): User
    {
        return User::factory()->createOne(['name' => $name]);
    }

    private function sendAndWork(User $user): void
    {
        dispatch(new SendUserToVtigerJob($user->id));
        $this->work();
    }

    private function work(): void
    {
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0]);
    }

    private function syncOf(User $user): CrmSync
    {
        return CrmSync::query()->where('user_id', $user->id)->sole();
    }

    private function assertCompleted(User $user, string $contactId, string $dealId): void
    {
        $sync = $this->syncOf($user);
        $this->assertSame([CrmSyncStatus::COMPLETED, $contactId, $dealId, null, null], [
            $sync->status, $sync->contact_id, $sync->deal_id, $sync->last_error, $sync->leased_until,
        ]);
        $this->assertSame($contactId, $user->refresh()->crmid);
    }

    private function assertQueue(int $waiting, int $failed): void
    {
        $this->assertDatabaseCount('jobs', $waiting);
        $this->assertDatabaseCount('failed_jobs', $failed);
    }
}
