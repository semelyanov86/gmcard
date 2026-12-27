<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Enums\CrmSyncStatus;
use App\Filament\Resources\CrmSyncs\CrmSyncResource;
use App\Filament\Resources\CrmSyncs\Pages\ListCrmSyncs;
use App\Jobs\SendUserToVtigerJob;
use App\Models\CrmSync;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Override;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CrmSyncAdminTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->createOne()->assignRole('admin'));
    }

    public function test_list_shows_the_state_the_reason_and_the_step(): void
    {
        $failed = CrmSync::factory()->failed()->createOne(['contact_id' => '12x50']);

        Livewire::test(ListCrmSyncs::class)
            ->assertCanSeeTableRecords([$failed])
            ->assertSee(['Ошибка', 'HTTP_502', 'на шаге «Сделка»'])
            ->toggleAllTableColumns()
            ->assertSee('12x50');
    }

    public function test_failed_sync_is_repeated_from_the_same_step(): void
    {
        Queue::fake([SendUserToVtigerJob::class]);
        $failed = CrmSync::factory()->failed()->createOne(['contact_id' => '12x50']);

        Livewire::test(ListCrmSyncs::class)
            ->callAction(TestAction::make('repeat')->table($failed))
            ->assertNotified('Отправка поставлена в очередь');

        $this->assertSame([CrmSyncStatus::PENDING, '12x50'], [$failed->refresh()->status, $failed->contact_id]);
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 1);
    }

    public function test_sync_that_has_not_failed_cannot_be_repeated(): void
    {
        $page = Livewire::test(ListCrmSyncs::class);

        foreach ([CrmSync::factory()->createOne(), CrmSync::factory()->completed()->createOne()] as $sync) {
            $page->assertActionHidden(TestAction::make('repeat')->table($sync));
        }
    }

    /**
     * Another administrator has repeated it since the list was opened.
     */
    public function test_sync_repeated_meanwhile_gets_no_second_job(): void
    {
        Queue::fake([SendUserToVtigerJob::class]);
        $failed = CrmSync::factory()->failed()->createOne();
        $page = Livewire::test(ListCrmSyncs::class)->mountAction(TestAction::make('repeat')->table($failed));
        $failed->update(['status' => CrmSyncStatus::PENDING]);

        $page->callMountedAction();

        Queue::assertNothingPushed();
    }

    public function test_selected_failed_syncs_are_repeated_together(): void
    {
        Queue::fake([SendUserToVtigerJob::class]);
        [$first, $second, $repeated] = CrmSync::factory()->failed()->count(3)->create();
        $page = Livewire::test(ListCrmSyncs::class)->selectTableRecords([$first->id, $second->id, $repeated->id]);
        // Another administrator has repeated it since the list was opened.
        $repeated->update(['status' => CrmSyncStatus::PENDING]);

        $page->callAction(TestAction::make('repeatSelected')->table()->bulk())->assertNotified('Поставлено в очередь: 2');

        $this->assertSame([CrmSyncStatus::PENDING, CrmSyncStatus::PENDING], [$first->refresh()->status, $second->refresh()->status]);
        Queue::assertPushedTimes(SendUserToVtigerJob::class, 2);
    }

    public function test_menu_counts_the_failed_syncs(): void
    {
        CrmSync::factory()->create();
        $this->assertNull(CrmSyncResource::getNavigationBadge());

        CrmSync::factory()->failed()->create();
        $this->assertSame('1', CrmSyncResource::getNavigationBadge());
    }
}
