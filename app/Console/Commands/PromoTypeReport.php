<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PromoType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Compares the link to the type (promos.promo_type_id) with its name in promos.type.
 *
 * Changes nothing without --fill. The option repeats what the migration filled once, for promos
 * saved by the previous release later: before the workers are reloaded or after a rollback.
 */
final class PromoTypeReport extends Command
{
    protected $signature = 'promo:type-report {--fill : Fill the link or the name where the other one is known}';

    protected $description = 'List promos whose type is missing or contradictory';

    public function handle(): int
    {
        $typeIds = $this->systemTypeIds();

        if ($this->option('fill')) {
            $this->info('Заполнено акций: ' . $this->fill($typeIds));
        }

        $missing = array_filter(PromoType::cases(), static fn (PromoType $type): bool => ! isset($typeIds[$type->value]));

        if ($missing !== []) {
            $this->warn('Нет в справочнике: ' . implode(', ', array_column($missing, 'value')));
        }

        $rows = [];

        foreach ($this->findProblems($typeIds) as $problem => $ids) {
            $rows[] = [$problem, count($ids), implode(', ', $ids)];
        }

        $this->table(['Состояние', 'Акций', 'ID'], $rows);

        return self::SUCCESS;
    }

    /**
     * @return array<string, int>
     */
    private function systemTypeIds(): array
    {
        /** @var array<string, int> $ids */
        $ids = DB::table('promo_types')->whereIn('code', PromoType::cases())->pluck('id', 'code')->all();

        return $ids;
    }

    /**
     * @param  array<string, int>  $typeIds
     */
    private function fill(array $typeIds): int
    {
        $filled = 0;

        foreach ($typeIds as $code => $id) {
            $name = PromoType::from($code)->label();

            $filled += DB::table('promos')->whereNull('promo_type_id')->where('type', $name)->update(['promo_type_id' => $id]);
            $filled += DB::table('promos')->where('promo_type_id', $id)->whereNull('type')->update(['type' => $name]);
        }

        return $filled;
    }

    /**
     * @param  array<string, int>  $typeIds
     * @return array<string, list<int>>
     */
    private function findProblems(array $typeIds): array
    {
        $problems = [];

        $promos = DB::table('promos')
            ->leftJoin('promo_types', 'promo_types.id', '=', 'promos.promo_type_id')
            ->select(['promos.id', 'promos.type', 'promo_types.code'])
            ->lazyById(column: 'promos.id', alias: 'id');

        /** @var object{id: int, type: string|null, code: string|null} $promo */
        foreach ($promos as $promo) {
            $problem = $promo->code === null
                ? $this->describeUnlinked($promo->type, $typeIds)
                : $this->describeLinked($promo->type, $promo->code);

            if ($problem !== null) {
                $problems[$problem][] = $promo->id;
            }
        }

        ksort($problems);

        return $problems;
    }

    /**
     * @param  array<string, int>  $typeIds
     */
    private function describeUnlinked(?string $name, array $typeIds): string
    {
        if ($name === null) {
            return 'Тип неизвестен: нет ни связи, ни названия';
        }

        $type = PromoType::tryFromLabel($name);

        return match (true) {
            $type === null => "Нет связи, название «{$name}» неизвестно",
            isset($typeIds[$type->value]) => "Нет связи, по названию это {$type->value} (заполнит --fill)",
            default => "Нет связи, типа {$type->value} нет в справочнике",
        };
    }

    private function describeLinked(?string $name, string $code): ?string
    {
        $expectedName = PromoType::tryFrom($code)?->label();

        return match (true) {
            $name === $expectedName => null,
            $name === null => "Нет названия, по связи это {$code} (заполнит --fill)",
            default => "Противоречие: связь {$code}, название «{$name}»",
        };
    }
}
