<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CrmSyncStatus;
use App\Models\CrmSync;
use App\Models\User;
use App\Services\CRM\CrmSyncLifecycle;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shows how many registrations are in the CRM and why the others are not. The output has no personal data.
 *
 * Sends nothing without an option. Users registered before the syncs were recorded are sent only by their ids.
 */
final class UserSyncCrm extends Command
{
    private const int SHOWN_IDS = 100;

    protected $signature = 'user:sync-crm
        {--user=* : Отправить в CRM этих пользователей (ID)}
        {--failed : Повторить все отправки, которые закончились ошибкой}
        {--stale : Продолжить отправки, которые потеряли своё задание в очереди}';

    protected $description = 'Report registrations that are not in the CRM and send them again';

    public function handle(CrmSyncLifecycle $lifecycle): int
    {
        // The scheduler may call it while a deploy has not migrated the database yet.
        if (! CrmSync::isTableReady()) {
            $this->warn('Таблицы crm_syncs ещё нет, выполните миграции.');

            return self::SUCCESS;
        }

        /** @var list<string> $named */
        $named = (array) $this->option('user');

        if ($named !== []) {
            return $this->sendNamed($lifecycle, $named);
        }

        if ($this->option('failed')) {
            $this->info('Поставлено в очередь после ошибки: ' . $this->sendFailed($lifecycle));
        }

        if ($this->option('stale')) {
            $this->info('Продолжено без задания: ' . $lifecycle->resumeStale());
        }

        if (! $this->option('failed') && ! $this->option('stale')) {
            $this->report();
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $named
     */
    private function sendNamed(CrmSyncLifecycle $lifecycle, array $named): int
    {
        /** @var list<int> $userIds */
        $userIds = User::query()->whereKey(array_filter($named, ctype_digit(...)))->pluck('id')->all();
        $unknown = array_diff($named, array_map(strval(...), $userIds));

        if ($unknown !== []) {
            $this->error('Нет таких пользователей: ' . implode(', ', $unknown));

            return self::FAILURE;
        }

        foreach ($userIds as $userId) {
            $this->line("Пользователь {$userId}: " . ($lifecycle->send($userId) ? 'поставлен в очередь' : 'уже отправлен или ждёт отправки'));
        }

        return self::SUCCESS;
    }

    private function sendFailed(CrmSyncLifecycle $lifecycle): int
    {
        $sent = 0;

        foreach (CrmSync::query()->where('status', CrmSyncStatus::FAILED)->lazyById() as $sync) {
            $sent += (int) $lifecycle->send($sync->user_id);
        }

        return $sent;
    }

    private function report(): void
    {
        $rows = [];
        $groups = CrmSync::query()
            ->toBase()
            ->select(['status', 'last_error'])
            ->selectRaw('count(*) as total')
            ->groupBy('status', 'last_error')
            ->orderBy('status')
            ->orderBy('last_error')
            ->get();

        /** @var object{status: string, last_error: string|null, total: int} $group */
        foreach ($groups as $group) {
            $syncs = CrmSync::query()->where('status', $group->status)->where('last_error', $group->last_error);
            $rows[] = [
                CrmSyncStatus::from($group->status)->label(),
                $group->last_error ?? '—',
                $group->total,
                $group->status === CrmSyncStatus::COMPLETED->value ? '—' : $this->listIds($syncs, 'user_id'),
            ];
        }

        $unrecorded = User::query()->whereDoesntHave('crmSync');

        foreach ([
            'Не учтён, контакта нет' => $unrecorded->clone()->whereNull('crmid'),
            'Не учтён, сделка неизвестна' => $unrecorded->clone()->whereNotNull('crmid'),
        ] as $title => $users) {
            $rows[] = [$title, '—', $users->count(), $this->listIds($users, 'id')];
        }

        $this->table(['Состояние', 'Причина', 'Пользователей', 'ID'], $rows);
    }

    /**
     * @param  Builder<CrmSync>|Builder<User>  $query
     */
    private function listIds(Builder $query, string $column): string
    {
        $ids = $query->orderBy($column)->limit(self::SHOWN_IDS + 1)->pluck($column);

        return $ids->isEmpty() ? '—' : $ids->take(self::SHOWN_IDS)->implode(', ') . ($ids->count() > self::SHOWN_IDS ? ', …' : '');
    }
}
